<?php

namespace Tests\Feature;

use App\Jobs\ReviewAuditionVideo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditionIntelligenceWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function sessionUser(int $userId): array
    {
        $user = (array) DB::table('users')->where('user_id', $userId)->first();
        return [
            'user_id' => (int) $user['user_id'],
            'role' => $user['role'],
            'id_number' => $user['id_number'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'course' => $user['course'],
            'college' => $user['college'] ?? null,
        ];
    }

    public function test_drive_link_fields_work_without_an_oauth_client_and_require_reviewable_files(): void
    {
        $student = (int) DB::table('users')->where('role', 'student')->where('status', 'active')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($student)]);
        config(['services.audition_drive.client_id' => '']);
        $this->get('/student/dashboard?tab=applications')->assertOk()
            ->assertDontSee('name="audition_headshot"', false)->assertDontSee('name="audition_photo_link"', false)
            ->assertSee('name="audition_resume"', false)->assertSee('name="audition_video"', false)
            ->assertSee('name="audition_video_link"', false)
            ->assertDontSee('name="save_to_my_drive" value="1"', false);
        config(['services.audition_drive.client_id' => 'browser-test.apps.googleusercontent.com']);
        $this->get('/student/dashboard?tab=applications')->assertOk()
            ->assertSee('name="save_to_my_drive" value="1"', false);

        $type = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');
        $this->post('/applications/apply', ['type_id' => $type, 'audition_photo_link' => '', 'audition_video_link' => ''])
            ->assertSessionHas('flash.error', 'Please select an approved audition call that is currently open for registration.');
        $this->post('/applications/apply', ['type_id' => $type, 'audition_video_link' => 'https://drive.google.com/drive/folders/abc'])
            ->assertSessionHas('flash.error', 'Use the Google Drive file link for the submitted video.');
        $this->post('/applications/apply', ['type_id' => $type, 'audition_photo_link' => 'https://drive.google.com/file/d/abc/view'])
            ->assertSessionHas('flash.error', 'Please select an approved audition call that is currently open for registration.');
        $this->post('/applications/apply', ['type_id' => $type, 'audition_video_link' => 'https://drive.google.com/file/d/abc/view'])
            ->assertSessionHas('flash.error', 'Please select an approved audition call that is currently open for registration.');
    }

    public function test_upload_progress_request_receives_an_inline_validation_error(): void
    {
        $student = (int) DB::table('users')->where('role', 'student')->where('status', 'active')->value('user_id');
        $type = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');
        $before = DB::table('applications')->where('user_id', $student)->count();

        $this->withSession(['user' => $this->sessionUser($student)])
            ->withHeader('Accept', 'application/json')
            ->post('/applications/apply', ['type_id' => $type, 'audition_video_link' => 'https://drive.google.com/drive/folders/abc'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Use the Google Drive file link for the submitted video.')
            ->assertSessionMissing('flash.error');

        $this->assertSame($before, DB::table('applications')->where('user_id', $student)->count());
    }

    public function test_intelligent_audition_records_are_separate_from_human_decisions(): void
    {
        $this->assertTrue(Schema::hasTable('application_talent_declarations'));
        $this->assertTrue(Schema::hasTable('audition_intelligence_assessments'));
        $this->assertTrue(Schema::hasColumns('audition_ratings', ['rubric_scores', 'intelligence_review', 'intelligence_reviewed_at']));
        $this->assertTrue(Schema::hasColumn('audition_intelligence_assessments', 'human_decision_required'));
    }

    public function test_linked_video_review_runs_on_the_worker_and_cleans_its_temporary_copy(): void
    {
        config([
            'artemis.audition_intelligence.video_ai_enabled' => false,
            'artemis.audition_intelligence.ffmpeg_path' => 'missing-test-ffmpeg',
        ]);
        Storage::fake('local');
        $stagedPath = 'audition-video-queue/worker-test.mp4';
        $videoHeader = pack('Na4Na4NNNNN', 36, 'moov', 28, 'mvhd', 0, 0, 0, 1000, 6000);
        Storage::disk('local')->put($stagedPath, $videoHeader);

        $applicationId = (int) DB::table('applications')->join('application_types', 'applications.type_id', '=', 'application_types.type_id')
            ->where('application_types.code', 'audition_recruitment')->value('application_id');
        $findings = [
            'discipline' => 'Choir', 'callCriteria' => '00:02 entry first voice', 'aiScoringStatus' => 'Pending',
            'sourceUrl' => 'https://drive.google.com/file/d/fixture/view', 'submittedSha256' => hash('sha256', $videoHeader),
        ];
        DB::table('audition_intelligence_assessments')->updateOrInsert(['application_id' => $applicationId], [
            'dance_video_document_id' => null, 'video_status' => ReviewAuditionVideo::PENDING, 'consent_at' => now(),
            'video_duration_seconds' => 6, 'video_findings' => json_encode($findings), 'engine' => 'local-evidence-v1',
        ]);

        $job = new ReviewAuditionVideo($applicationId, $stagedPath);
        $queueId = Queue::connection('audition-video')->push($job);
        $this->assertDatabaseHas('jobs', ['id' => $queueId, 'queue' => 'audition-video', 'attempts' => 0]);
        $this->assertDatabaseHas('audition_intelligence_assessments', ['application_id' => $applicationId, 'video_status' => ReviewAuditionVideo::PENDING]);
        Storage::disk('local')->assertExists($stagedPath);

        $this->artisan('queue:work', ['connection' => 'audition-video', '--once' => true])->assertSuccessful();
        $this->assertDatabaseMissing('jobs', ['id' => $queueId]);
        Storage::disk('local')->assertMissing($stagedPath);
        $record = DB::table('audition_intelligence_assessments')->where('application_id', $applicationId)->first();
        $review = json_decode($record->video_findings, true);
        $this->assertSame(ReviewAuditionVideo::ERROR, $record->video_status);
        $this->assertNull($review['rubricScores']);
        foreach (['discipline', 'callCriteria', 'sourceUrl', 'submittedSha256'] as $key) {
            $this->assertSame($findings[$key], $review[$key]);
        }

        Storage::disk('local')->put($stagedPath, $videoHeader);
        DB::table('audition_intelligence_assessments')->where('application_id', $applicationId)->update([
            'video_status' => ReviewAuditionVideo::PENDING,
            'video_findings' => json_encode($findings),
        ]);
        $job->failed(new \RuntimeException('Fixture failure'));
        $this->assertDatabaseHas('audition_intelligence_assessments', ['application_id' => $applicationId, 'video_status' => ReviewAuditionVideo::ERROR]);
        Storage::disk('local')->assertMissing($stagedPath);
    }

    public function test_dance_rubric_is_computed_by_trainer_and_remains_advisory_to_oca(): void
    {
        $application = DB::table('applications as a')
            ->join('audition_call_evaluators as e', 'e.audition_call_id', '=', 'a.audition_call_id')
            ->join('users as u', 'u.user_id', '=', 'e.trainer_id')
            ->where('u.role', 'trainer')
            ->select('a.application_id', 'a.audition_call_id', 'e.trainer_id')
            ->first();
        $this->assertNotNull($application);
        $danceCategoryId = DB::table('talent_categories')->whereRaw('LOWER(name) LIKE ?', ['%dance%'])->value('category_id');
        $this->assertNotNull($danceCategoryId);

        DB::table('applications')->where('application_id', $application->application_id)->update(['status' => 'Evaluation', 'current_stage' => 3]);
        DB::table('audition_calls')->where('audition_call_id', $application->audition_call_id)->update(['status' => 'Published']);
        DB::table('application_talent_declarations')->where('application_id', $application->application_id)->delete();
        DB::table('application_talent_declarations')->insert([
            'application_id' => $application->application_id,
            'category_id' => $danceCategoryId,
            'proficiency_level' => 'Intermediate',
            'is_primary' => true,
            'source' => 'Student Declared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $videoFindings = [
            'discipline' => 'Dance',
            'rubricScores' => ['technique' => 17.3, 'coordination' => 0, 'timing' => 18],
            'observations' => [
                ['criterion' => 'technique', 'timestampSeconds' => 3, 'evidence' => 'Both arms extend together.'],
                ['criterion' => 'coordination', 'timestampSeconds' => 0, 'evidence' => 'The opening positions differ.'],
            ],
        ];
        DB::table('audition_intelligence_assessments')->updateOrInsert(
            ['application_id' => $application->application_id],
            [
                'resume_status' => 'Analyzed - Human Confirmation Required',
                'presentation_status' => 'Human Presentation Review Required',
                'video_status' => 'AI Scored - Human Confirmation Required',
                'video_duration_seconds' => 65,
                'video_findings' => json_encode($videoFindings),
                'system_recommendation' => 'Ready for Human Evaluation',
                'engine' => 'local-evidence-v1',
                'human_decision_required' => true,
                'analyzed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        DB::table('audition_ratings')->where('application_id', $application->application_id)->where('trainer_id', $application->trainer_id)->delete();

        $this->withSession(['user' => $this->sessionUser((int) $application->trainer_id)]);
        $form = function () use ($application) {
            $response = $this->get('/trainer/dashboard?tab=auditions')->assertOk();
            $html = new \DOMDocument();
            $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($html);
            $form = $xpath->query('//form[.//input[@name="application_id" and @value="'.$application->application_id.'"] and .//*[@data-dance-rubric]]')->item(0);
            $this->assertNotNull($form);
            $values = [];
            foreach ($xpath->query('.//input[@data-rubric-score or @data-rubric-score-total or @name="pending_video_review"]', $form) as $input) {
                $values[$input->getAttribute('name')] = $input->getAttribute('value');
            }
            return $values;
        };
        $draft = $form();
        $this->assertSame('17.3', $draft['rubric_technique']);
        $this->assertSame('0', $draft['rubric_coordination']);
        $this->assertSame('', $draft['rubric_timing']);
        $this->assertSame('', $draft['score']);
        $this->assertDatabaseMissing('audition_ratings', ['application_id' => $application->application_id, 'trainer_id' => $application->trainer_id]);
        $this->post('/trainer/audition/rate', [
            'application_id' => $application->application_id, 'decision' => 'Pass',
            'intelligence_review' => 'Confirmed', 'score' => 100, 'rubric_technique' => 17.3,
        ])->assertSessionHas('flash.error', 'Complete every performance rubric criterion using a score from 0 to 20.');

        $assessment = DB::table('audition_intelligence_assessments')->where('application_id', $application->application_id);
        $assessment->update(['video_status' => ReviewAuditionVideo::PENDING, 'video_findings' => json_encode(['discipline' => 'Dance'])]);
        $pendingDraft = $form();
        $this->assertSame('', $pendingDraft['rubric_technique']);
        $this->assertNotEmpty($pendingDraft['pending_video_review']);
        $assessment->update(['video_status' => 'AI Scored - Human Confirmation Required', 'video_findings' => json_encode($videoFindings)]);
        $this->post('/trainer/audition/rate', [
            'application_id' => $application->application_id, 'decision' => 'Pass',
            'pending_video_review' => $pendingDraft['pending_video_review'],
            'rubric_technique' => 16, 'rubric_coordination' => 16, 'rubric_timing' => 16,
            'rubric_musicality' => 16, 'rubric_stage_presence' => 16,
        ])->assertSessionHas('flash.success');
        $this->assertDatabaseHas('audition_ratings', [
            'application_id' => $application->application_id, 'score' => 80, 'intelligence_review' => 'Scored by trainer',
        ]);
        DB::table('audition_ratings')->where('application_id', $application->application_id)->where('trainer_id', $application->trainer_id)->delete();

        $musicScores = ['timing' => 18.2, 'technique' => 17, 'ensemble_balance' => 15, 'musicality' => 16, 'phrasing' => 14];
        $music = ['discipline' => 'Choir', 'rubricScores' => $musicScores, 'observations' => []];
        foreach (array_keys($musicScores) as $criterion) {
            $music['observations'][] = ['criterion' => $criterion, 'timestampSeconds' => 5, 'evidence' => 'The ensemble sings the opening phrase.'];
        }
        $assessment->update(['video_findings' => json_encode($music)]);
        $musicDraft = $form();
        $this->assertSame('80.2', $musicDraft['score']);
        $this->assertSame('15', $musicDraft['rubric_ensemble_balance']);
        $this->assertArrayNotHasKey('rubric_stage_presence', $musicDraft);
        $musicSubmission = ['application_id' => $application->application_id, 'decision' => 'Pass'];
        foreach ($musicScores as $criterion => $value) $musicSubmission['rubric_'.$criterion] = $value;
        $this->post('/trainer/audition/rate', $musicSubmission)->assertSessionHas('flash.success');
        $this->assertDatabaseHas('audition_ratings', ['application_id' => $application->application_id, 'score' => 80.2, 'intelligence_review' => 'AI suggestions accepted']);
        $musicSubmission['rubric_technique'] = 15;
        $musicSubmission['intelligence_review'] = 'Confirmed';
        $this->post('/trainer/audition/rate', $musicSubmission)
            ->assertSessionHas('flash.error', 'Briefly explain the changed AI scores in Evaluator notes.');
        $this->assertDatabaseHas('audition_ratings', ['application_id' => $application->application_id, 'score' => 80.2]);
        $assessment->update(['video_findings' => json_encode($videoFindings)]);
        $response = $this->post('/trainer/audition/rate', [
                'application_id' => $application->application_id,
                'rubric_timing' => 17,
                'rubric_technique' => 16,
                'rubric_coordination' => 15,
                'rubric_musicality' => 18,
                'rubric_stage_presence' => 14,
                'intelligence_review' => 'Confirmed',
                'decision' => 'Pass',
                'remarks' => 'Trainer observed strong musicality; stage presence still needs development.',
            ]);

        $response->assertRedirect('/trainer/dashboard?tab=auditions')->assertSessionHas('flash.success');
        $rating = DB::table('audition_ratings')->where('application_id', $application->application_id)->where('trainer_id', $application->trainer_id)->first();
        $this->assertNotNull($rating);
        $this->assertSame(80.0, (float) $rating->score);
        $savedForm = $form();
        $this->assertSame('16', $savedForm['rubric_technique']);
        $this->assertSame('80', $savedForm['score']);
        $this->assertEquals($videoFindings, json_decode(DB::table('audition_intelligence_assessments')
            ->where('application_id', $application->application_id)->value('video_findings'), true));
        $this->assertSame('AI suggestions adjusted', $rating->intelligence_review);
        $this->assertEquals(['technique' => 17.3, 'coordination' => 0], json_decode($rating->ai_suggestions_at_review, true));
        $this->assertSame(18.0, (float) json_decode($rating->rubric_scores, true)['musicality']);
        $this->assertSame('Evaluation', DB::table('applications')->where('application_id', $application->application_id)->value('status'), 'A trainer recommendation must not become the final OCA decision.');
    }
}
