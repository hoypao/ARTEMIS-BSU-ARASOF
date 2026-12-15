<?php

namespace Tests\Unit;

use App\Services\AuditionIntelligenceService as AI;
use App\Services\AuditionScore;
use App\Services\DanceRhythmEvidence;
use App\Services\TrainingAttendance;
use Tests\TestCase;

final class PanelRecommendationsTest extends TestCase
{
    private function findings(): array
    {
        $scores = ['technique' => 15.55, 'coordination' => 17, 'stage_presence' => 16, 'timing' => 14, 'musicality' => 12];
        $observations = [];
        foreach (array_keys($scores) as $key) {
            foreach ([1, 3] as $second) {
                $observations[] = ['criterion' => $key, 'timestampSeconds' => $second, 'evidence' => "Movement at $second"];
            }
        }
        return [
            'discipline' => 'Dance', 'engine' => AI::SAMPLED_DANCE_ENGINE, 'provider' => 'ollama',
            'audioEvidence' => ['status' => 'Audio available'], 'rubricScores' => $scores,
            'observations' => $observations, 'videoDocumentId' => 17, 'videoRevision' => 2,
            'submittedSha256' => str_repeat('a', 64), 'aiScore' => 100,
            'danceRhythm' => ['method' => DanceRhythmEvidence::TRACKED_METHOD,
                'scores' => ['timing' => 14, 'musicality' => 12]],
        ];
    }

    public function test_total_is_rebuilt_and_only_the_matching_video_completes_evaluation(): void
    {
        $f = AuditionScore::finish($this->findings(), 4);
        $this->assertSame(74.55, $f['aiScore']);
        $this->assertStringContainsString('Movement at 1', $f['summary']);
        $this->assertSame(74.55, AuditionScore::automaticRating($f, 4, 2, 17));
        $this->assertNull(AuditionScore::automaticRating($f, 4, 3, 17));
        $this->assertNull(AuditionScore::automaticRating($f, 4, 2, 31));
        foreach (['videoRevision' => null, 'aiScore' => 99, 'submittedSha256' => null,
            'engine' => 'unknown', 'discipline' => 'Choir'] as $key => $value) {
            $this->assertNull(AuditionScore::automaticRating([$key => $value] + $f, 4, 2, 17));
        }
        $panel = audition_evaluation_panel_state(['audition_call_id' => 8, 'automatic_score' => $f['aiScore']]);
        $this->assertTrue($panel['complete']);
        $this->assertSame(0, $panel['requiredCount']);
        $this->assertSame(0, $panel['completedCount']);
        $this->assertArrayNotHasKey('decision', $panel);
        $this->assertFalse(audition_evaluation_panel_state(['audition_call_id' => 8])['complete']);
    }

    public function test_visual_evidence_does_not_fill_in_missing_soundtrack_or_beat_measurements(): void
    {
        foreach (['audioEvidence' => ['status' => 'Near-silent recording'], 'danceRhythm' => null] as $key => $bad) {
            $result = AuditionScore::finish([$key => $bad] + $this->findings(), 4);
            $this->assertNull($result['aiScore']);
            $this->assertArrayNotHasKey('timing', $result['rubricScores']);
            $this->assertArrayNotHasKey('musicality', $result['rubricScores']);
            $this->assertNotEmpty($result['processingError']);
        }
    }

    public function test_bad_range_repeated_frame_and_invalid_timestamps_do_not_generate_totals(): void
    {
        $f = $this->findings();
        foreach ([-1, 20.1, 'bad', null, INF, NAN] as $value) {
            $f['rubricScores']['technique'] = $value;
            $this->assertNull(AuditionScore::finish($f, 4)['aiScore']);
        }
        $f['rubricScores']['technique'] = 0;
        $this->assertSame(59.0, AuditionScore::finish($f, 4)['aiScore']);
        $f['rubricScores']['technique'] = 20;
        $this->assertSame(79.0, AuditionScore::finish($f, 4)['aiScore']);
        $this->assertNull(AuditionScore::finish($f, 2)['aiScore']);
        $f['observations'] = array_map(fn ($o) => ['timestampSeconds' => 1] + $o, $f['observations']);
        $this->assertSame([], AuditionScore::finish($f, 4)['rubricScores']);
        $this->assertNull(AuditionScore::finish(['observations' => 'broken'], 4)['aiScore']);
    }

    public function test_cancelled_roster_is_excluded_even_with_scans(): void
    {
        $session = (object) ['starts_at' => '10:00', 'ends_at' => '12:00', 'break_minutes' => 0,
            'closed_at' => '2026-12-14 12:00:01', 'cancelled_at' => '2026-12-14 11:30:00'];
        $row = (object) array_fill_keys(['corrected_in', 'corrected_out', 'scan_in', 'scan_out',
            'verified_at', 'corrected_at', 'excused_at', 'returned_at'], null);
        $this->assertSame('Cancelled', TrainingAttendance::describe(clone $row, $session)->label);
        $row->scan_in = '2026-12-14 10:12:00';
        $row->scan_out = '2026-12-14 11:35:00';
        $cancelled = TrainingAttendance::describe(clone $row, $session);
        $this->assertSame('Cancelled', $cancelled->label);
        $this->assertSame(0, $cancelled->minutes);
        $this->assertSame($row->scan_in, $cancelled->scan_in);
    }

    public function test_incoming_review_rejects_contradictory_pose_and_accent_evidence(): void
    {
        $input = $this->findings();
        $input['danceRhythm']['poseCoverage'] = .96;
        $input['danceRhythm']['accentAlignment'] = ['stable' => true, 'scoreRange' => [11, 13], 'offsetWindowMs' => 50];
        $this->assertSame(74.55, AuditionScore::finishWorkerReview($input, 4)['aiScore']);
        $input['danceRhythm']['accentAlignment']['scoreRange'] = [8, 10];
        $partial = AuditionScore::finishWorkerReview($input, 4);
        $this->assertNull($partial['aiScore']);
        $this->assertArrayNotHasKey('musicality', $partial['rubricScores']);
        $this->assertArrayHasKey('timing', $partial['rubricScores']);
        $input['danceRhythm']['poseCoverage'] = .4;
        $this->assertArrayNotHasKey('timing', AuditionScore::finishWorkerReview($input, 4)['rubricScores']);
    }
}
