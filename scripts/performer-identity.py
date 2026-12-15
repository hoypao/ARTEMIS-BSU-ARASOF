"""Compare one reference photo with a tracked foreground performer, on the local worker."""
import json
import sys
from pathlib import Path

import cv2
import mediapipe as mp
import numpy as np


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
        if cv2.Laplacian(cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var() < 24:
            return None
        return self.recognizer.feature(crop).copy()

    def performer(self, frame, marks):
        height, width = frame.shape[:2]
        nose_x, nose_y = marks[0].x * width, marks[0].y * height
        eligible = [
            face for face in self.detect(frame)
            if face[0] + 0.12 * face[2] <= nose_x <= face[0] + 0.88 * face[2]
            and face[1] + 0.12 * face[3] <= nose_y <= face[1] + 0.88 * face[3]
        ]
        if len(eligible) != 1:
            return None
        return self.vector(frame, eligible[0])


def process(video, photo, runtime, start):
    models = FaceModels(runtime)
    reference = cv2.imdecode(np.fromfile(photo, dtype=np.uint8), cv2.IMREAD_COLOR)
    if reference is None:
        return result("unable", "reference_unclear")
    reference = resize(reference)
    faces = models.detect(reference)
    if len(faces) != 1 or (reference_vector := models.vector(reference, faces[0])) is None:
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
        similarities = []
        with mp.tasks.vision.PoseLandmarker.create_from_options(options) as poses:
            for center_time in np.linspace(start + 0.25, duration - 0.3, 13):
                primary = []
                for seconds in (center_time - 0.18, center_time, center_time + 0.18):
                    capture.set(cv2.CAP_PROP_POS_MSEC, seconds * 1000)
                    ok, frame = capture.read()
                    if not ok:
                        break
                    frame = resize(frame)
                    rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
                    selected = primary_pose(poses.detect(mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb)).pose_landmarks)
                    if selected is None:
                        break
                    primary.append((frame, *selected))
                if len(primary) != 3:
                    continue
                if any(np.linalg.norm(row[2] - primary[1][2]) > 0.20 for row in primary):
                    continue
                motion = max(
                    np.hypot(primary[0][3][i].x - primary[2][3][i].x, primary[0][3][i].y - primary[2][3][i].y)
                    for i in (11, 12, 15, 16, 23, 24, 27, 28)
                )
                if motion < 0.018:
                    continue
                frame, _, _, marks = primary[1]
                vector = models.performer(frame, marks)
                if vector is not None:
                    similarity = float(models.recognizer.match(reference_vector, vector, cv2.FaceRecognizerSF_FR_COSINE))
                    if np.isfinite(similarity):
                        similarities.append(similarity)
        return summarize(similarities)
    finally:
        capture.release()


if __name__ == "__main__":
    if len(sys.argv) != 5:
        raise SystemExit("Usage: performer-identity.py VIDEO PHOTO RUNTIME START_SECONDS")
    video, photo, runtime = map(Path, sys.argv[1:4])
    print(json.dumps(process(video, photo, runtime, float(sys.argv[4]))))
