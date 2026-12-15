"""Extract synchronized soundtrack beats and body motion from a local audition video."""

import argparse
import json
import os
import subprocess

os.environ.setdefault("TF_CPP_MIN_LOG_LEVEL", "3")

import librosa
import mediapipe as mp
import numpy as np

FPS = 20
AUDIO_RATE = 22050
AUDIO_HOP = 256
FRAME_SIZE = 320
BODY_JOINTS = [11, 12, 13, 14, 15, 16, 23, 24, 25, 26, 27, 28]
JOINTS = BODY_JOINTS + [17, 19, 21, 18, 20, 22, 29, 31, 30, 32]
TORSO = [0, 1, 6, 7]
# Wrist/ankle with the visible hand or shoe points attached to it.
EXTREMITIES = [(4, slice(12, 15)), (5, slice(15, 18)),
               (10, slice(18, 20)), (11, slice(20, 22))]


def refine_attacks(audio, anchors):
    """Locate an audible attack within one video tick of a supported spectral beat.

    The onset envelope uses overlapping FFT windows. A peak in it can occur
    after the actual attack. Only adjust a beat on a distinct energy rise,
    independently of the dancer's position. Preserve the original strength.
    """
    if not anchors:
        return []
    width = round(.010 * AUDIO_RATE)
    radius = round(AUDIO_RATE / FPS)
    power = np.r_[0., np.cumsum(np.square(audio, dtype=np.float64))]
    adjusted = []
    for tick, strength in anchors:
        center = round(tick * AUDIO_RATE / FPS)
        samples = np.arange(max(width, center - radius),
                            min(audio.size - width, center + radius) + 1, max(1, AUDIO_RATE // 1000))
        if samples.size:
            before = power[samples] - power[samples - width]
            after = power[samples + width] - power[samples]
            rise = after - before
            peak = int(np.argmax(rise))
            # Weak or ambiguous fluctuations provide no timing correction.
            if (after[peak] >= 2 * before[peak] and rise[peak] > 3 * np.median(abs(rise))
                    and after[peak] > width * .005 ** 2):
                tick = float(samples[peak]) * FPS / AUDIO_RATE
        adjusted.append([round(tick, 3), strength])
    return adjusted


def soundtrack_beats(ffmpeg, video, start, end, filters=""):
    decoded = subprocess.run(
        [ffmpeg, "-nostdin", "-v", "error", "-i", video, "-t", str(end / FPS),
         "-map", "0:a:0", "-af", "aresample=22050:first_pts=0" + filters,
         "-ac", "1", "-f", "f32le", "pipe:1"],
        capture_output=True, check=True, timeout=35,
    )
    audio = np.frombuffer(decoded.stdout, dtype="<f4")[round(start * AUDIO_RATE / FPS):]
    if audio.size < 5 * AUDIO_RATE or np.max(np.abs(audio)) < 0.005:
        return np.array([]), np.array([]), np.array([]), audio

    onsets = librosa.onset.onset_strength(y=audio, sr=AUDIO_RATE, hop_length=AUDIO_HOP)
    _, frames = librosa.beat.beat_track(onset_envelope=onsets, sr=AUDIO_RATE, hop_length=AUDIO_HOP)
    times = frames * AUDIO_HOP * FPS / AUDIO_RATE
    # Use the energy of actual nearby transients for accent evidence.
    peaks = [float(np.max(onsets[max(0, frame - 2):frame + 3])) for frame in frames]
    return times, np.array(peaks), onsets, audio


def verified_beats(ffmpeg, video, start, end):
    try:
        times, strengths, onsets, audio = soundtrack_beats(ffmpeg, video, start, end)
        bass, _, _, _ = soundtrack_beats(ffmpeg, video, start, end, ",highpass=f=35,lowpass=f=240")
    except subprocess.CalledProcessError:
        return [], []

    if min(len(times), len(bass)) < 8:
        return [], []

    # A full-band beat should agree with the low-frequency track within one
    # frame. Preserve the actual beat times, including changes in tempo.
    agreement = np.min(np.abs(times[:, None] - bass), axis=1) <= 1
    bass_agreement = np.min(np.abs(bass[:, None] - times), axis=1) <= 1
    if min(agreement.mean(), bass_agreement.mean()) < 0.75:
        return [], []

    supported = (strengths > 0) & agreement
    main_beats = times[supported]
    main_strengths = strengths[supported]
    beats = [[round(float(tick), 3), round(float(strength), 5)]
             for tick, strength in zip(main_beats, main_strengths)]
    subdivisions = verified_subdivisions(main_beats, main_strengths, onsets)
    return refine_attacks(audio, beats), refine_attacks(audio, subdivisions)


def verified_subdivisions(beats, strengths, onsets):
    if len(beats) < 8:
        return []
    transient_frames = librosa.onset.onset_detect(
        onset_envelope=onsets, sr=AUDIO_RATE, hop_length=AUDIO_HOP,
    )
    if len(transient_frames) == 0:
        return []
    ticks = transient_frames * AUDIO_HOP * FPS / AUDIO_RATE
    typical_period = np.median(np.diff(beats))
    minimum_strength = np.quantile(strengths, 0.25)
    supported = []
    eligible = 0
    for left, right in zip(beats, beats[1:]):
        if not 0.75 * typical_period <= right - left <= 1.25 * typical_period:
            continue
        eligible += 1
        midpoint = (left + right) / 2
        nearest = np.argmin(np.abs(ticks - midpoint))
        tick = ticks[nearest]
        strength = onsets[transient_frames[nearest]]
        if abs(tick - midpoint) <= 1 and strength >= minimum_strength:
            supported.append([round(float(tick), 3), round(float(strength), 5)])
    # Credit the subdivision only when transients recur on the soundtrack grid.
    return supported if len(supported) >= max(4, eligible / 3) else []


def body_pose(landmarker, pixels, frame_number):
    image = mp.Image(
        image_format=mp.ImageFormat.SRGB,
        data=np.frombuffer(pixels, dtype=np.uint8).reshape(FRAME_SIZE, FRAME_SIZE, 3),
    )
    detected = landmarker.detect_for_video(image, round(frame_number * 1000 / FPS))
    if not detected.pose_landmarks:
        return None

    landmarks = [detected.pose_landmarks[0][joint] for joint in JOINTS]
    visible = np.array([point.visibility >= 0.55 for point in landmarks])
    if not visible[TORSO].all() or visible[:len(BODY_JOINTS)].sum() < 8:
        return None

    points = np.array([(point.x, point.y) for point in landmarks])
    hips = points[[6, 7]].mean(axis=0)
    torso = np.linalg.norm(points[:2].mean(axis=0) - hips)
    if torso < 0.04:
        return None
    # Measure joint displacement relative to the dancer, in torso lengths.
    return (points - hips) / torso, visible


def pose_motion(ffmpeg, video, start, end, model):
    video_filter = (
        f"fps={FPS}:start_time=0,trim=start_frame={start}:end_frame={end},setpts=PTS-STARTPTS,"
        f"scale={FRAME_SIZE}:{FRAME_SIZE}:force_original_aspect_ratio=decrease,"
        f"pad={FRAME_SIZE}:{FRAME_SIZE}:(ow-iw)/2:(oh-ih)/2"
    )
    command = [ffmpeg, "-nostdin", "-v", "error", "-i", video, "-map", "0:v:0",
               "-an", "-vf", video_filter, "-frames:v", str(end - start),
               "-fps_mode", "passthrough", "-threads", "1", "-pix_fmt", "rgb24",
               "-f", "rawvideo", "pipe:1"]
    options = mp.tasks.vision.PoseLandmarkerOptions(
        base_options=mp.tasks.BaseOptions(model_asset_path=model),
        running_mode=mp.tasks.vision.RunningMode.VIDEO,
    )
    motion = []
    details = []
    previous = None
    frame_bytes = FRAME_SIZE * FRAME_SIZE * 3
    with mp.tasks.vision.PoseLandmarker.create_from_options(options) as landmarker:
        with subprocess.Popen(command, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL) as decoder:
            try:
                for frame_number in range(start, end):
                    pixels = decoder.stdout.read(frame_bytes)
                    if len(pixels) != frame_bytes:
                        break
                    pose = body_pose(landmarker, pixels, frame_number)
                    body_change, detail_change = joint_displacement(previous, pose)
                    motion.append(body_change)
                    details.append(detail_change)
                    previous = pose
            finally:
                decoder.stdout.close()
                if decoder.wait(timeout=10) != 0:
                    raise RuntimeError("Video frames could not be decoded")

    covered = sum(value is not None for value in motion) / (end - start)
    # A gap has no reliable pose change. Suppress isolated tracking spikes.
    return smooth_motion(motion), smooth_motion(details), covered


def smooth_motion(values):
    return [round(float(np.median(values[index - 1:index + 2])), 5)
            if 0 < index < len(values) - 1 and None not in values[index - 1:index + 2]
            else 0.0 for index in range(len(values))]


def joint_displacement(previous, current):
    if previous is None or current is None:
        return None, None
    old_points, old_visible = previous
    points, visible = current
    shared = old_visible & visible
    body = np.flatnonzero(shared[:len(BODY_JOINTS)])
    if len(body) < 8:
        return None, None
    distances = np.linalg.norm(points[body] - old_points[body], axis=1)
    # Local hand and foot rotation survives when the whole body stays still.
    detail = []
    for joint, region in EXTREMITIES:
        visible = shared[region]
        if not shared[joint] or visible.sum() < 2:
            continue
        current_shape = points[region][visible] - points[joint]
        previous_shape = old_points[region][visible] - old_points[joint]
        spread = np.linalg.norm(current_shape - previous_shape, axis=1)
        detail.append(float(np.median(spread)))
    # Multiple points from the same hand or foot must move visibly. Clamp
    # subpixel changes and extreme landmark displacements from tracking noise.
    fine = min(0.075, max(0.0, max(detail, default=0.0) - 0.012))
    return float(np.mean(np.minimum(distances, 0.25))), fine


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("ffmpeg")
    parser.add_argument("video")
    parser.add_argument("start", type=int)
    parser.add_argument("end", type=int)
    parser.add_argument("model")
    args = parser.parse_args()
    beats, subdivisions = verified_beats(args.ffmpeg, args.video, args.start, args.end)
    motion, details, coverage = (
        pose_motion(args.ffmpeg, args.video, args.start, args.end, args.model)
        if len(beats) >= 8 else ([], [], 0.0)
    )
    print(json.dumps({"beats": beats, "subdivisions": subdivisions, "motion": motion,
                      "details": details, "poseCoverage": round(coverage, 3)}, allow_nan=False))


if __name__ == "__main__":
    main()
