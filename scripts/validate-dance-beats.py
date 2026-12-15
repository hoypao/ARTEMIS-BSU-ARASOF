"""Local metronome check for the beat detector. No student files or network."""
from pathlib import Path
import runpy

import librosa
import numpy as np

detector = runpy.run_path(str(Path(__file__).with_name("dance-rhythm-evidence.py")))
RATE, HOP, FPS = (detector[key] for key in ("AUDIO_RATE", "AUDIO_HOP", "FPS"))


def benchmark(tempos, frequency, start):
    errors = []
    total = 0
    for bpm in tempos:
        expected = np.arange(start, 14.9, 60 / bpm)
        total += len(expected)
        audio = librosa.clicks(times=expected, sr=RATE, click_freq=frequency,
                               click_duration=.04, length=RATE * 15)
        onset = librosa.onset.onset_strength(y=audio, sr=RATE, hop_length=HOP)
        _, frames = librosa.beat.beat_track(onset_envelope=onset, sr=RATE, hop_length=HOP)
        raw = frames * HOP / RATE
        adjusted = detector["refine_attacks"](audio, [[t * FPS, 1] for t in raw])
        assert len(raw) == len(adjusted)
        # Keep the same nearest reference for both measurements. A missing
        # or repeated beat must not be counted as another successful match.
        matched = set()
        for original, (tick, _) in zip(raw, adjusted):
            index = int(np.argmin(abs(expected - original)))
            assert index not in matched, "Duplicate beat in the metronome test"
            matched.add(index)
            errors.append([abs(t - expected[index]) * 1000 for t in (original, tick / FPS)])
    ms = np.array(errors)
    print(f"{frequency} Hz | {len(errors)} detected / {total} generated")
    for name, column in zip(("raw", "refined"), ms.T):
        print(f"  {name}: MAE {column.mean():.2f} ms, worst {column.max():.2f} ms, "
              f"{sum(column <= 50)} within 50 ms")
    assert ms[:, 1].mean() < ms[:, 0].mean()
    assert sum(ms[:, 1] <= 50) >= sum(ms[:, 0] <= 50)


if __name__ == "__main__":
    benchmark(range(80, 161, 10), 130, .25)
    benchmark(range(85, 160, 10), 880, .376)
    # A silent signal cannot shift an anchor or create a new beat.
    anchors = [[3., 1.], [6., .4]]
    assert detector["refine_attacks"](np.zeros(RATE), anchors) == anchors
    assert detector["refine_attacks"](np.zeros(RATE), []) == []
