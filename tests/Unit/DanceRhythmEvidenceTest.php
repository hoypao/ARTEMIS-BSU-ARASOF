<?php

namespace Tests\Unit;

use App\Services\DanceRhythmEvidence;
use PHPUnit\Framework\TestCase;

class DanceRhythmEvidenceTest extends TestCase
{
    public function test_on_beat_movement_and_accent_response_have_independent_scores(): void
    {
        $onsets = $aligned = $late = $quietOnly = $earlier = $later = array_fill(0, 240, 0.0);
        for ($beat = 5, $index = 0; $beat < 235; $beat += 12, $index++) {
            $strong = $index % 2 === 0;
            $onsets[$beat] = $strong ? .9 : .35;
            $aligned[$beat] = $earlier[$beat - 1] = $later[$beat + 1] = $late[$beat + 5] = $strong ? 3.0 : 6.0;
            if (!$strong) $quietOnly[$beat] = 6.0;
        }

        $analyzer = new DanceRhythmEvidence;
        $correct = $analyzer->scoreSignals($onsets, $aligned, 3.0);
        $offBeat = $analyzer->scoreSignals($onsets, $late, 3.0);
        $missedAccents = $analyzer->scoreSignals($onsets, $quietOnly, 3.0);
        $early = $analyzer->scoreSignals($onsets, $earlier, 3.0);
        $delayed = $analyzer->scoreSignals($onsets, $later, 3.0);

        $this->assertSame(['timing' => 20.0, 'musicality' => 20.0], $correct['scores']);
        $this->assertLessThan(10, $offBeat['scores']['timing']);
        $this->assertSame(20.0, $missedAccents['scores']['timing']);
        $this->assertLessThan(10, $missedAccents['scores']['musicality']);
        $this->assertEqualsWithDelta($correct['scores']['musicality'], $early['scores']['musicality'], 1.0);
        $this->assertEqualsWithDelta($correct['scores']['musicality'], $delayed['scores']['musicality'], 1.0);
        $this->assertCount(4, $correct['observations']);
    }

    public function test_accent_measurement_withholds_an_unstable_suggestion(): void
    {
        $onsets = $motion = array_fill(0, 240, 0.0);
        for ($beat = 5; $beat < 235; $beat += 12) {
            $onsets[$beat] = .9;
            $motion[$beat + 3] = 6.0;
        }

        $analysis = (new DanceRhythmEvidence)->scoreSignals($onsets, $motion, 0);
        $this->assertArrayHasKey('timing', $analysis['scores']);
        $this->assertArrayNotHasKey('musicality', $analysis['scores']);
        $this->assertFalse($analysis['accentAlignment']['stable']);
    }

    public function test_tracked_accent_windows_are_stable_and_distinguish_accented_from_quiet_beats(): void
    {
        $accented = $quiet = $throughout = array_fill(0, 260, 0.0);
        $beats = [];
        for ($beat = 9.75, $index = 0; $beat < 250; $beat += 10, $index++) {
            $strong = $index % 2 === 0;
            $beats[] = [$beat, $strong ? 1 : .2];
            $center = (int) ceil($beat);
            foreach ([-4 => .16, -2 => .10, 0 => .14, 2 => .11, 4 => .15] as $offset => $speed) {
                $throughout[$center + $offset] = $speed;
            }
            if ($strong) {
                $accented[$center - 1] = $accented[$center + 1] = .13;
                $accented[$center] = .16;
            } else {
                $quiet[$center - 1] = $quiet[$center + 1] = .13;
                $quiet[$center] = .16;
            }
        }

        $analyzer = new DanceRhythmEvidence;
        $response = $analyzer->scoreTrackedSignals($beats, $accented, 0);
        $otherBeats = $analyzer->scoreTrackedSignals($beats, $quiet, 0);
        $throughoutResponse = $analyzer->scoreTrackedSignals($beats, $throughout, 0);
        $delayed = $analyzer->scoreTrackedSignals($beats, [0.0, 0.0, ...array_slice($accented, 0, -2)], 0);

        $this->assertTrue($response['accentAlignment']['stable']);
        $this->assertSame(50, $response['accentAlignment']['offsetWindowMs']);
        $this->assertGreaterThan(12, $response['scores']['musicality']);
        $this->assertLessThan(2, $otherBeats['scores']['musicality']);
        $this->assertTrue($throughoutResponse['accentAlignment']['stable']);
        $this->assertLessThan($response['scores']['musicality'] / 3, $throughoutResponse['scores']['musicality']);
        $this->assertSame(20.0, $response['scores']['timing']);
        $this->assertSame(20.0, $otherBeats['scores']['timing']);
        $this->assertCount(4, $response['observations']);
        $this->assertFalse($delayed['accentAlignment']['stable']);
        $this->assertArrayNotHasKey('musicality', $delayed['scores']);
    }

    public function test_detected_subdivisions_support_steps_between_main_beats(): void
    {
        $motion = array_fill(0, 260, 0.0);
        $beats = $subdivisions = [];
        for ($beat = 9.75; $beat < 242; $beat += 12) {
            $beats[] = [$beat, .9];
            $subdivision = $beat + 6;
            $subdivisions[] = [$subdivision, .9];
            $motion[(int) round($subdivision + .5)] = .16;
        }

        $analyzer = new DanceRhythmEvidence;
        $mainOnly = $analyzer->scoreTrackedSignals($beats, $motion, 0);
        $supported = $analyzer->scoreTrackedSignals($beats, $motion, 0, $subdivisions);

        $this->assertSame(2, $supported['subdivisions']);
        $this->assertSame(count($beats), $supported['beatCount']);
        $this->assertGreaterThan(18, $supported['scores']['timing']);
        $this->assertGreaterThan($mainOnly['scores']['timing'] + 10, $supported['scores']['timing']);
    }

    public function test_flat_motion_peaks_retain_the_midpoint_and_audio_offset(): void
    {
        $motion = array_fill(0, 230, 0.0);
        $beats = [];
        for ($tick = 10; $tick <= 210; $tick += 10) {
            $motion[$tick] = $motion[$tick + 1] = .2;
            $beats[] = [$tick, 1.0];
        }
        $result = (new DanceRhythmEvidence)->scoreTrackedSignals($beats, $motion, 1.25);
        $this->assertSame(21, $result['motionEventCount']);
        $this->assertSame(21, $result['alignedMotionCount']);
        $this->assertSame(20.0, $result['scores']['timing']);
        foreach (array_slice($result['observations'], 0, 2) as $sample) {
            $this->assertStringContainsString('about 0 ms', $sample['evidence']);
            $this->assertEqualsWithDelta(0, fmod($sample['timestampSeconds'] - 1.25, .5), .001);
        }
    }

    public function test_tracked_accents_hold_across_one_tick_at_several_tempos(): void
    {
        foreach ([9, 11, 13, 15] as $period) {
            $beats = [];
            for ($i = 1; $i <= 20; $i++) $beats[] = [$period * $i - .5, $i % 2 ? 1 : .1];
            $values = [];
            foreach ([-1, 0, 1] as $delta) {
                $motion = array_fill(0, 22 * $period, 0.0);
                for ($i = 1; $i <= 20; $i += 2) $motion[$period * $i + $delta] = .18;
                $r = (new DanceRhythmEvidence)->scoreTrackedSignals($beats, $motion, 0);
                $this->assertTrue($r['accentAlignment']['stable']);
                $this->assertGreaterThan(12, $r['scores']['musicality']);
                $values[] = $r['scores']['musicality'];
            }
            $this->assertLessThanOrEqual(2, max($values) - min($values));
        }
    }

    public function test_silent_recording_cannot_receive_audio_based_scores(): void
    {
        $analysis = (new DanceRhythmEvidence)->scoreSignals(
            array_fill(0, 240, 0.0), array_fill(0, 240, 2.0), 0.0
        );

        $this->assertSame([], $analysis['scores']);
        $this->assertSame([], $analysis['observations']);
    }

    public function test_syncopated_soundtrack_supports_subdivisions_without_rewarding_late_motion(): void
    {
        $audio = $aligned = $late = array_fill(0, 360, 0.0);
        $subdivision = 4.55;
        for ($bar = 0; $bar < 4; $bar++) {
            foreach ([0, 3, 6, 9, 12, 13] as $slot) {
                $tick = (int) round(7 + ($bar * 16 + $slot) * $subdivision);
                $audio[$tick] = $slot % 3 === 0 ? .9 : .55;
                $aligned[$tick] = $late[$tick + 2] = 6.0;
            }
        }

        $analyzer = new DanceRhythmEvidence;
        $onTime = $analyzer->scoreSignals($audio, $aligned, 0.0);
        $offTime = $analyzer->scoreSignals($audio, $late, 0.0);

        $this->assertSame(2, $onTime['subdivisions']);
        $this->assertEqualsWithDelta(132, $onTime['tempoBpm'], 2);
        $this->assertSame($onTime['tempoBpm'], $offTime['tempoBpm']);
        $this->assertGreaterThan(17, $onTime['scores']['timing']);
        $this->assertGreaterThan($offTime['scores']['timing'] + 5, $onTime['scores']['timing']);
    }
}
