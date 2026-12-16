<?php

namespace Tests\Unit;

use App\Console\Commands\HostingerAuditionWorker;
use App\Services\AuditionIntelligenceService;
use App\Services\AuditionScore;
use App\Services\DanceRhythmEvidence;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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

    public function test_performer_recheck_without_an_application_cannot_start_the_live_queue(): void
    {
        $this->app['env'] = 'local';
        Http::fake();
        $this->artisan('artemis:hostinger-worker --performer-recheck')
            ->expectsOutput('Enter one approved application code for the performer check.')
            ->assertFailed();
        Http::assertNothingSent();
    }

    public function test_worker_refreshes_the_session_token_after_an_expired_claim(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://artemis-portal.online'.self::API.'claim' => Http::sequence()->pushStatus(419)->pushStatus(204),
            'https://artemis-portal.online'.self::API.'session' => Http::response(['csrf' => 'renewed-token']),
        ]);

        $this->assertTrue($this->claimWithAnExpiredSession()->noContent());
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/claim')
            && $request->hasHeader('X-CSRF-TOKEN', 'renewed-token'));
    }

    public function test_worker_signs_in_once_when_the_oca_session_is_no_longer_active(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://artemis-portal.online'.self::API.'claim' => Http::sequence()->pushStatus(419)->pushStatus(204),
            'https://artemis-portal.online'.self::API.'session' => Http::sequence()
                ->push('', 302, ['Location' => '/login'])
                ->push(['csrf' => 'new-session-token']),
            'https://artemis-portal.online/login' => Http::sequence()
                ->push('<input name="csrf_token" value="login-form-token">')
                ->push('', 302, ['Location' => '/admin/dashboard']),
            'https://artemis-portal.online/admin/dashboard' => Http::response('Signed in'),
        ]);

        $this->assertTrue($this->claimWithAnExpiredSession()->noContent());
        Http::assertSentCount(7);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/login') && $request['csrf_token'] === 'login-form-token');
    }

    private function claimWithAnExpiredSession(): \Illuminate\Http\Client\Response
    {
        $worker = new HostingerAuditionWorker;
        $state = [
            'cookies' => new CookieJar,
            'directoryPassword' => 'sample-directory-password',
            'ocaEmail' => 'oca@example.test',
            'ocaPassword' => 'sample-oca-password',
            'token' => 'expired-token',
        ];
        foreach ($state as $property => $value) {
            (new \ReflectionProperty($worker, $property))->setValue($worker, $value);
        }

        return (new \ReflectionMethod($worker, 'post'))->invoke($worker, 'claim', []);
    }

    public function test_public_login_uses_no_directory_password_unless_challenged(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://artemis-portal.online/login' => Http::response('login')]);
        $worker = new HostingerAuditionWorker;
        (new \ReflectionProperty($worker, 'cookies'))->setValue($worker, new CookieJar);
        $portal = new \ReflectionMethod($worker, 'portal');
        $portal->invoke($worker)->get('/login');
        Http::assertSent(fn (Request $request) => !$request->hasHeader('Authorization'));
        (new \ReflectionProperty($worker, 'directoryPassword'))->setValue($worker, 'sample');
        $portal->invoke($worker)->get('/login');
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization'));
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

    public function test_an_approved_performer_recheck_reopens_insufficient_frames_or_a_worker_failure(): void
    {
        $controller = new \App\Http\Controllers\AuditionWorkerController;
        $canRecheck = new \ReflectionMethod($controller, 'canRecheckPerformer');

        $this->assertTrue($canRecheck->invoke($controller, [
            'status' => 'unable', 'reason' => 'insufficient_frames', 'samples' => 3,
        ]));
        $this->assertFalse($canRecheck->invoke($controller, [
            'status' => 'possible_mismatch', 'reason' => 'different', 'samples' => 8,
        ]));
        $this->assertFalse($canRecheck->invoke($controller, [
            'status' => 'unable', 'reason' => 'mixed_evidence', 'samples' => 8,
        ]));
        $this->assertTrue($canRecheck->invoke($controller, [
            'status' => 'unable', 'reason' => 'worker_unavailable', 'samples' => 0,
        ]));
        $this->assertFalse($canRecheck->invoke($controller, null));
    }

    public function test_a_different_session_cannot_submit_the_result(): void
    {
        $this->sessionWithLease();
        $this->postJson(self::API.'complete', ['lease' => str_repeat('b', 32), 'retry' => true])
            ->assertStatus(409);
    }

    public function test_worker_without_a_reference_lease_cannot_download_a_photo(): void
    {
        $this->sessionWithLease();
        $this->get(self::API.'performer-reference/'.self::LEASE)->assertNotFound();
    }

    public function test_preview_recalculates_total_from_five_supported_criteria(): void
    {
        $this->preview($this->evidence())->assertOk()->assertJson([
            'status' => 'Scored', 'score' => 70, 'criteria' => ['timing' => 13, 'musicality' => 15],
        ])->assertJsonCount(5, 'criteria');
    }

    public function test_a_scoring_preview_without_a_consented_reference_ignores_face_results(): void
    {
        $identity = ['status' => 'likely_match', 'reason' => 'consistent', 'samples' => 8];
        $this->preview($this->evidence(), ['performer_identity' => $identity])
            ->assertOk()->assertJsonCount(5, 'criteria')->assertJsonMissingPath('performer_identity');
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

    public function test_trainer_can_see_all_scores_but_only_a_current_validated_result_is_automatic(): void
    {
        $review = fn (array $application) => view('partials.trainer_dance_video_review', [
            'a' => $application, 'videoDoc' => null, 'driveUrl' => null, 'videoUrl' => null,
            'videoFindings' => ['discipline' => 'Dance'], 'suggestions' => $this->evidence()['rubricScores'],
            'intelligence' => ['video_status' => AuditionScore::COMPLETE],
        ])->render();

        $html = $review(['automatic_score' => 70]);
        $this->assertStringContainsString('Automatic rating complete', $html);
        $this->assertStringContainsString('Total 70/100', $html);
        foreach (AuditionIntelligenceService::performanceRubric(false) as $key => $label) {
            $this->assertStringContainsString('<dt>'.$label.'</dt><dd>'.$this->evidence()['rubricScores'][$key].'/20</dd>', $html);
        }
        $this->assertStringContainsString('Previous AI assessment', $review([]));
    }

    public function test_queued_dance_completion_saves_only_the_current_ai_assessment_and_returns_all_five_scores(): void
    {
        File::ensureDirectoryExists(artemis_upload_root());
        $path = tempnam(artemis_upload_root(), 'worker-test-');
        $this->assertNotFalse($path);
        try {
            file_put_contents($path, 'Worker completion fixture');
            $digest = hash_file('sha256', $path);
            $this->sessionWithLease(reservation: ['id' => 42, 'attempt' => 1, 'digest' => $digest]);
            DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());
            $job = Mockery::mock();
            DB::shouldReceive('table')->once()->with('jobs')->andReturn($job);
            $job->shouldReceive('where', 'whereNotNull', 'lockForUpdate')->andReturnSelf();
            $job->shouldReceive('first')->andReturn((object) ['id' => 42]);
            $job->shouldReceive('delete')->once();

            $videos = Mockery::mock();
            DB::shouldReceive('table')->once()->with('audition_intelligence_assessments as i')->andReturn($videos);
            $videos->shouldReceive('join', 'whereColumn', 'whereNull', 'whereNotNull', 'select', 'where', 'lockForUpdate')->andReturnSelf();
            $videos->shouldReceive('first')->once()->andReturn((object) [
                'audition_video_revision' => 2, 'document_id' => 15, 'assessment_id' => 17,
                'file_path' => 'uploads/documents/'.basename($path), 'video_duration_seconds' => 10,
                'video_findings' => json_encode(['discipline' => 'Dance', 'submittedSha256' => $digest]),
            ]);
            $assessment = Mockery::mock();
            DB::shouldReceive('table')->once()->with('audition_intelligence_assessments')->andReturn($assessment);
            $assessment->shouldReceive('where')->once()->with('assessment_id', 17)->andReturnSelf();
            $assessment->shouldReceive('update')->once()->with(Mockery::capture($saved));

            $result = $this->evidence();
            $this->postJson(self::API.'complete', ['lease' => self::LEASE, 'findings' => $result])
                ->assertOk()->assertExactJson(['status' => 'Scored', 'score' => 70, 'criteria' => $result['rubricScores']]);
            $this->assertSame(AuditionScore::COMPLETE, $saved['video_status']);
            $findings = json_decode($saved['video_findings'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(70.0, AuditionScore::automaticRating($findings, 10, 2, 15));
            $this->assertNull(AuditionScore::automaticRating($findings, 10, 3, 15));
            $this->assertNull(AuditionScore::automaticRating($findings, 10, 2, 16));
        } finally {
            unlink($path);
        }
    }

    private function sessionWithLease(bool $active = true, array $reservation = ['preview' => true]): void
    {
        $users = Mockery::mock();
        DB::shouldReceive('table')->once()->with('users')->andReturn($users);
        $users->shouldReceive('where')->with('user_id', 5)->once()->andReturnSelf();
        $users->shouldReceive('where')->with('role', 'admin')->once()->andReturnSelf();
        $users->shouldReceive('where')->with('status', 'active')->once()->andReturnSelf();
        $users->shouldReceive('exists')->once()->andReturn($active);
        $this->withSession([
            'user' => ['user_id' => 5, 'role' => 'admin'],
            'audition_worker' => $reservation + ['lease' => self::LEASE,
                'application' => 9, 'revision' => 2, 'document' => 15],
        ]);
    }

    private function preview(array $findings, array $payload = [])
    {
        $this->sessionWithLease();
        $videos = Mockery::mock();
        DB::shouldReceive('table')->once()->with('audition_intelligence_assessments as i')->andReturn($videos);
        $videos->shouldReceive('join', 'whereColumn', 'whereNull', 'whereNotNull', 'select', 'where')->andReturnSelf();
        $videos->shouldReceive('first')->once()->andReturn((object) [
            'audition_video_revision' => 2, 'video_duration_seconds' => 10,
            'video_findings' => json_encode($this->evidence() + ['discipline' => 'Dance']),
        ]);
        return $this->postJson(self::API.'complete', ['lease' => self::LEASE, 'findings' => $findings] + $payload);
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
