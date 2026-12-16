"""Compare one reference photo with a tracked foreground performer, on the local worker."""
import json
import os
import sys
from pathlib import Path

# This runs on the same laptop as Ollama. Keep math-library threads bounded
# before NumPy and OpenCV load so a small comparison cannot starve the worker.
os.environ["OPENBLAS_NUM_THREADS"] = "1"
os.environ["OMP_NUM_THREADS"] = "1"

import cv2
import mediapipe as mp
import numpy as np

cv2.setNumThreads(1)


def result(status, reason, samples=0):
    return {"status": status, "reason": reason, "samples": samples}


def summarize(similarities):
    if len(similarities) < 5:
        return result("unable", "insufficient_frames", len(similarities))
    # Leave a wide uncertain band around the reference model's benchmark threshold.
    if sum(score >= 0.48 for score in similarities) * 5 >= len(similarities) * 4:
        return result("likely_match", "consistent", len(similarities))
    if sum(score <= 0.22 for score in similarities) * 5 >= len(similarities) * 4:
        return result("possible_mismatch", "different", len(similarities))
    return result("unable", "mixed_evidence", len(similarities))


def sample_times(start, duration):
    first, last = start + 0.25, duration - 0.30
    count = min(64, int((last - first) / 0.29) + 1)
    return np.linspace(first, last, count)


def select_windows(candidates):
    # Choose on clarity alone, keeping distinct moments from the performance.
    chosen = []
    for candidate in sorted(candidates, key=lambda window: window[1], reverse=True):
        if all(abs(candidate[0] - window[0]) >= 0.90 for window in chosen):
            chosen.append(candidate)
        if len(chosen) == 13:
            break
    return chosen


def compare_orientations(models, references, candidates):
    vectors = [window[2] for window in select_windows(candidates)]
    reviews = [
        summarize([
            float(models.recognizer.match(reference, vector, cv2.FaceRecognizerSF_FR_COSINE))
            for vector in vectors
        ])
        for reference in references
    ]
    # A mirror photo may match consistently in one orientation. Conflicting
    # outcomes remain inconclusive. A mismatch must hold in both orientations.
    statuses = {review["status"] for review in reviews}
    if len(statuses) == 1:
        if len(reviews) == 1 and reviews[0]["status"] == "possible_mismatch":
            return result("unable", "mixed_evidence", len(vectors))
        return reviews[0]
    if "likely_match" in statuses and "possible_mismatch" not in statuses:
        return result("likely_match", "consistent", len(vectors))
    return result("unable", "mixed_evidence", len(vectors))


def face_quality(face, clarity):
    # Nose displacement along the eye line estimates how frontal the face is.
    # Keep frame selection independent of its similarity to the profile photo.
    eye_a, eye_b, nose = np.asarray(face[4:10], dtype=float).reshape(3, 2)
    axis = eye_b - eye_a
    axis_length_squared = float(axis @ axis)
    if not np.isfinite(axis_length_squared) or axis_length_squared < 1:
        return 0.0
    displacement = abs(float((nose - (eye_a + eye_b) / 2) @ axis) / axis_length_squared)
    frontal = max(0.0, 1.0 - 2.0 * displacement)
    return frontal * float(min(face[2:4])) * min(clarity, 96.0) / 96.0


def resize(frame):
    scale = min(1., 960 / max(frame.shape[:2]))
    return cv2.resize(frame, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA) if scale < 1 else frame


def primary_pose(poses):
    candidates = []
    for marks in poses:
        visible = [p for p in marks if p.visibility >= 0.55]
        if len(visible) < 19 or min(marks[i].visibility for i in (0, 11, 12, 23, 24)) < 0.55:
            continue
        height = max(p.y for p in visible) - min(p.y for p in visible)
        center = np.array([(marks[23].x + marks[24].x) / 2, (marks[23].y + marks[24].y) / 2])
        if height >= 0.35 and 0.13 <= center[0] <= 0.87:
            candidates.append((height, center, marks))
    candidates.sort(key=lambda p: p[0], reverse=True)
    if not candidates or (len(candidates) > 1 and candidates[0][0] < candidates[1][0] * 1.30):
        return None
    return candidates[0]


class FaceModels:
    def __init__(self, runtime):
        self.detector = cv2.FaceDetectorYN.create(
            str(runtime / "face_detection_yunet_2023mar.onnx"), "", (320, 320), 0.85, 0.3, 100
        )
        self.recognizer = cv2.FaceRecognizerSF.create(
            str(runtime / "face_recognition_sface_2021dec.onnx"), ""
        )

    def detect(self, frame):
        self.detector.setInputSize((frame.shape[1], frame.shape[0]))
        _, faces = self.detector.detect(frame)
        return [] if faces is None else list(faces)

    def vector(self, frame, face):
        if min(face[2:4]) < 42:
            return None
        crop = self.recognizer.alignCrop(frame, face)
        clarity = float(cv2.Laplacian(cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var())
        if clarity < 24:
            return None
        vector = self.recognizer.feature(crop).copy()
        return (clarity, vector) if np.isfinite(vector).all() else None

    def performer(self, frame, marks):
        height, width = frame.shape[:2]
        nose_x, nose_y = marks[0].x * width, marks[0].y * height
        face = self.face_at_nose(frame, nose_x, nose_y)
        if face is None:
            return None
        quality = self.vector(frame, face)
        if quality is None:
            return None
        clarity, vector = quality
        rank = face_quality(face, clarity)
        return (rank, vector) if rank > 0 else None

    def face_at_nose(self, frame, nose_x, nose_y):
        def located(faces):
            return [
                face for face in faces
                if face[0] + 0.12 * face[2] <= nose_x <= face[0] + 0.88 * face[2]
                and face[1] + 0.12 * face[3] <= nose_y <= face[1] + 0.88 * face[3]
            ]

        eligible = located(self.detect(frame))
        if eligible:
            return eligible[0] if len(eligible) == 1 else None

        # Run detection again on a crop around the tracked pose, using the
        # original pixels and the same confidence and minimum-size rules.
        height, width = frame.shape[:2]
        pad = max(96, int(min(height, width) * 0.19))
        left, top = max(0, int(nose_x) - pad), max(0, int(nose_y) - pad)
        right, bottom = min(width, int(nose_x) + pad), min(height, int(nose_y) + pad)
        if min(right - left, bottom - top) < 64:
            return None
        faces = self.detect(frame[top:bottom, left:right])
        for face in faces:
            face[0] += left
            face[1] += top
            face[4:14:2] += left
            face[5:14:2] += top
        eligible = located(faces)
        return eligible[0] if len(eligible) == 1 else None


def process(video, photo, runtime, start):
    models = FaceModels(runtime)
    reference = cv2.imdecode(np.fromfile(photo, dtype=np.uint8), cv2.IMREAD_COLOR)
    if reference is None:
        return result("unable", "reference_unclear")
    reference = resize(reference)
    reference_vectors = []
    for orientation in (reference, cv2.flip(reference, 1)):
        faces = models.detect(orientation)
        quality = models.vector(orientation, faces[0]) if len(faces) == 1 else None
        if quality is not None:
            reference_vectors.append(quality[1])
    if not reference_vectors:
        return result("unable", "reference_unclear")

    capture = cv2.VideoCapture(str(video))
    try:
        fps, count = capture.get(cv2.CAP_PROP_FPS), capture.get(cv2.CAP_PROP_FRAME_COUNT)
        duration = count / fps if fps > 0 else 0
        if not np.isfinite(duration) or duration < 2.5:
            return result("unable", "insufficient_frames")
        start = start if 0 <= start < duration - 2.5 else min(1.5, duration * 0.09)
        options = mp.tasks.vision.PoseLandmarkerOptions(
            base_options=mp.tasks.BaseOptions(model_asset_path=str(runtime / "pose_landmarker_full.task")),
            running_mode=mp.tasks.vision.RunningMode.IMAGE,
            num_poses=3,
            min_pose_detection_confidence=0.55,
        )
        candidates = []
        with mp.tasks.vision.PoseLandmarker.create_from_options(options) as poses:
            for center_time in sample_times(start, duration):
                primary = []
                window = []
                for offset in (-0.18, 0, 0.18):
                    timestamp = center_time + offset
                    capture.set(cv2.CAP_PROP_POS_MSEC, timestamp * 1000)
                    ok, frame = capture.read()
                    if not ok:
                        break
                    pose_frame = resize(frame)
                    rgb = cv2.cvtColor(pose_frame, cv2.COLOR_BGR2RGB)
                    selected = primary_pose(poses.detect(mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb)).pose_landmarks)
                    if selected is None:
                        break
                    primary.append(selected)
                    # Retain source detail for small faces without keeping 4K frames in memory.
                    scale = min(1., 1440 / max(frame.shape[:2]))
                    if scale < 1:
                        frame = cv2.resize(frame, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA)
                    window.append((timestamp, frame, selected[2]))
                if len(primary) != 3 or any(np.linalg.norm(row[1] - primary[1][1]) > 0.20 for row in primary):
                    continue
                moving_joints = (
                    np.hypot(primary[0][2][i].x - primary[2][2][i].x, primary[0][2][i].y - primary[2][2][i].y)
                    for i in (11, 12, 15, 16, 23, 24, 27, 28)
                    if all(row[2][i].visibility >= 0.55 for row in primary)
                )
                motion = max(moving_joints, default=0.0)
                if motion < 0.018:
                    continue
                # A turn or blur at the center can hide a clear view of the same
                # dancer a fraction of a second away. Keep one sample from the
                # three-frame window, selected without comparing to the reference.
                views = []
                for timestamp, frame, marks in window:
                    quality = models.performer(frame, marks)
                    if quality is not None:
                        views.append((timestamp, *quality))
                if views:
                    candidates.append(max(views, key=lambda view: view[1]))
        return compare_orientations(models, reference_vectors, candidates)
    finally:
        capture.release()


if __name__ == "__main__":
    if len(sys.argv) != 5:
        raise SystemExit("Usage: performer-identity.py VIDEO PHOTO RUNTIME START_SECONDS")
    video, photo, runtime = map(Path, sys.argv[1:4])
    print(json.dumps(process(video, photo, runtime, float(sys.argv[4]))))
