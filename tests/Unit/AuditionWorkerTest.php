<?php

namespace Tests\Unit;

use App\Services\AuditionIntelligenceService;
use App\Services\DanceRhythmEvidence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class AuditionWorkerTest extends TestCase
{
    private const API = '/admin/audition-worker/';
    private const LEASE = '1234567890abcdef1234567890abcdef';

    public function test_empty_preview_cannot_accidentally_start_the_live_queue(): void
    {
        $this->app['env'] = 'local';
        Http::fake();
        foreach (['artemis:hostinger-worker --preview', 'artemis:hostinger-worker --preview='] as $command) {
            $this->artisan($command)
                ->expectsOutput('Enter an application code for a read-only preview.')
                ->assertFailed();
        }
        Http::assertNothingSent();
    }

    public function test_anonymous_and_non_oca_requests_cannot_claim_jobs(): void
    {
        $this->postJson(self::API.'claim')->assertRedirect(route('login'));
        $this->withSession(['user' => ['user_id' => 5, 'role' => 'trainer']])
            ->postJson(self::API.'claim')->assertRedirect(route(dashboard_route_for_role('trainer')));
    }

    public function test_an_inactive_oca_session_cannot_access_a_private_video(): void
    {
        $this->sessionWithLease(false);
        $this->postJson(self::API.'preview', ['application' => 'APP-2026-000'])->assertForbidden();
    }

    public function test_a_different_session_cannot_submit_the_result(): void
    {
        $this->sessionWithLease();
        $this->postJson(self::API.'complete', ['lease' => str_repeat('b', 32), 'retry' => true])
            ->assertStatus(409);
    }

    public function test_preview_recalculates_total_from_five_supported_criteria(): void
    {
        $this->preview($this->evidence())->assertOk()->assertJson([
            'status' => 'Scored', 'score' => 70, 'criteria' => ['timing' => 13, 'musicality' => 15],
        ])->assertJsonCount(5, 'criteria');
    }

    public function test_older_rhythm_evidence_cannot_fill_a_gap_in_the_new_run(): void
    {
        $result = $this->evidence();
        unset($result['danceRhythm']);
        $this->preview($result)->assertOk()->assertJson(['status' => 'Partial', 'score' => null])
            ->assertJsonCount(3, 'criteria')->assertJsonMissingPath('criteria.timing')
            ->assertJsonMissingPath('criteria.musicality');
    }

    public function test_an_unverified_engine_cannot_produce_a_dance_score(): void
    {
        $result = $this->evidence();
        $result['engine'] = 'unknown';
        $this->preview($result)->assertStatus(422);
    }

    private function sessionWithLease(bool $active = true): void
    {
        $users = Mockery::mock();
        DB::shouldReceive('table')->once()->with('users')->andReturn($users);
        $users->shouldReceive('where')->with('user_id', 5)->once()->andReturnSelf();
        $users->shouldReceive('where')->with('role', 'admin')->once()->andReturnSelf();
        $users->shouldReceive('where')->with('status', 'active')->once()->andReturnSelf();
        $users->shouldReceive('exists')->once()->andReturn($active);
        $this->withSession([
            'user' => ['user_id' => 5, 'role' => 'admin'],
            'audition_worker' => ['lease' => self::LEASE, 'preview' => true,
                'application' => 9, 'revision' => 2, 'document' => 15],
        ]);
    }

    private function preview(array $findings)
    {
        $this->sessionWithLease();
        $videos = Mockery::mock();
        DB::shouldReceive('table')->once()->with('audition_intelligence_assessments as i')->andReturn($videos);
        $videos->shouldReceive('join', 'whereColumn', 'whereNull', 'whereNotNull', 'select', 'where')->andReturnSelf();
        $videos->shouldReceive('first')->once()->andReturn((object) [
            'audition_video_revision' => 2, 'video_duration_seconds' => 10,
            'video_findings' => json_encode($this->evidence() + ['discipline' => 'Dance']),
        ]);
        return $this->postJson(self::API.'complete', ['lease' => self::LEASE, 'findings' => $findings]);
    }

    private function evidence(): array
    {
        $rhythm = ['timing' => 13, 'musicality' => 15];
        $scores = $rhythm + ['coordination' => 14, 'stage_presence' => 12, 'technique' => 16];
        $observations = [];
        foreach (array_keys($scores) as $criterion) {
            foreach ([1, 3] as $time) {
                $observations[] = ['criterion' => $criterion, 'timestampSeconds' => $time, 'evidence' => 'Movement sample'];
            }
        }

        return [
            'engine' => AuditionIntelligenceService::SAMPLED_DANCE_ENGINE,
            'audioEvidence' => ['status' => 'Audio available'],
            'aiScore' => 100, 'rubricScores' => $scores, 'observations' => $observations,
            'danceRhythm' => ['method' => DanceRhythmEvidence::TRACKED_METHOD, 'scores' => $rhythm],
        ];
    }
}
