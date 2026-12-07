<?php

namespace Tests\Feature;

use App\Jobs\ReviewAuditionVideo;
use App\Services\AuditionIntelligenceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicationCorrectionWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function insertCorrectionCandidate(string $typeCode = 'external_invitation', ?int $auditionCallId = null): int
    {
        $studentId = (int) DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $typeId = (int) DB::table('application_types')->where('code', $typeCode)->value('type_id');

        return (int) DB::table('applications')->insertGetId([
            'application_code' => 'TST-' . strtoupper(substr(uniqid(), -12)),
            'user_id' => $studentId,
            'type_id' => $typeId,
            'audition_call_id' => $auditionCallId,
            'status' => 'Under Review',
            'current_stage' => 2,
            'details' => 'Original explanation.',
        ], 'application_id');
    }

    public function test_oca_can_request_corrections_without_rejecting_or_restarting_the_application(): void
    {
        $applicationId = $this->insertCorrectionCandidate();
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'request_correction',
            'remarks' => 'Replace the unreadable invitation letter.',
        ])->assertOk()
          ->assertJsonPath('status', 'Incomplete')
          ->assertJsonPath('stage', 2);

        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId,
            'status' => 'Incomplete',
            'current_stage' => 2,
            'decided_at' => null,
        ]);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $applicationId,
            'stage' => 2,
            'status' => 'Incomplete',
        ]);

        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/student/dashboard?tab=applications')
            ->assertOk()
            ->assertSeeText('Corrections required before OCA can continue')
            ->assertSeeText('Replace the unreadable invitation letter.');
    }

    public function test_only_the_owner_can_resubmit_and_a_corrected_document_returns_the_same_record_to_review(): void
    {
        $applicationId = $this->insertCorrectionCandidate();
        DB::table('applications')->where('application_id', $applicationId)->update([
            'status' => 'Incomplete',
            'remarks' => 'Upload a legible supporting document.',
        ]);

        $this->post('/login', ['email' => 'maria.santos@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->post('/applications/resubmit', ['application_id' => $applicationId])
            ->assertRedirect('/student/dashboard?tab=applications');
        $this->assertDatabaseHas('applications', ['application_id' => $applicationId, 'status' => 'Incomplete']);

        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->post('/applications/resubmit', ['application_id' => $applicationId])
            ->assertRedirect('/student/dashboard?tab=applications');
        $this->assertDatabaseHas('applications', ['application_id' => $applicationId, 'status' => 'Incomplete']);

        $path = null;
        try {
            $this->post('/applications/resubmit', [
                'application_id' => $applicationId,
                'document_type' => 'Other Supporting Document',
                'documents' => [UploadedFile::fake()->createWithContent('supplemental.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")],
            ])->assertRedirect('/student/dashboard?tab=applications')
              ->assertSessionHas('flash.error', 'Files saved. To resubmit for review, upload: '.ARTEMIS_DOCUMENT_CATALOG['endorsement'].'.');
            $this->assertDatabaseHas('applications', ['application_id' => $applicationId, 'status' => 'Incomplete']);

            $file = UploadedFile::fake()->createWithContent('corrected.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
            $this->post('/applications/resubmit', [
                'application_id' => $applicationId,
                'details' => 'Updated explanation with the requested clarification.',
                'document_type' => ARTEMIS_DOCUMENT_CATALOG['endorsement'],
                'documents' => [$file],
            ])->assertRedirect('/student/dashboard?tab=applications');

            $this->assertDatabaseHas('applications', [
                'application_id' => $applicationId,
                'status' => 'Under Review',
                'current_stage' => 2,
                'reviewed_by' => null,
                'details' => 'Updated explanation with the requested clarification.',
            ]);
            $document = DB::table('application_documents')
                ->where('application_id', $applicationId)
                ->where('document_type', ARTEMIS_DOCUMENT_CATALOG['endorsement'])
                ->first();
            $this->assertNotNull($document);
            $this->assertNotSame('corrected.pdf', basename($document->file_path));
            $path = artemis_document_storage_path($document->file_path);
            $this->assertFileExists($path);
            $this->assertDatabaseHas('application_status_history', [
                'application_id' => $applicationId,
                'stage' => 2,
                'status' => 'Under Review',
            ]);
        } finally {
            if ($path && is_file($path)) unlink($path);
            foreach (DB::table('application_documents')->where('application_id', $applicationId)->where('file_name', 'supplemental.pdf')->pluck('file_path') as $stored) {
                $supplemental = resolve_artemis_document_path($stored);
                if ($supplemental) unlink($supplemental);
            }
        }
    }

    public function test_external_invitation_cannot_be_submitted_without_the_required_endorsement(): void
    {
        $type = DB::table('application_types')->where('code', 'external_invitation')->value('type_id');
        $before = DB::table('applications')->where('type_id', $type)->count();
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);

        $this->post('/applications/apply', ['type_id' => $type])
            ->assertRedirect('/student/dashboard?tab=applications')
            ->assertSessionHas('flash.error', 'Please upload the required document(s): '.ARTEMIS_DOCUMENT_CATALOG['endorsement'].'.');

        $this->assertSame($before, DB::table('applications')->where('type_id', $type)->count());
    }

    public function test_video_correction_rotates_the_active_evidence_on_the_same_audition(): void
    {
        $studentId = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $callId = DB::table('audition_calls')->where('status', 'Published')
            ->whereNotIn('audition_call_id', DB::table('applications')
                ->where('user_id', $studentId)->whereNotNull('audition_call_id')->select('audition_call_id'))->value('audition_call_id');
        $this->assertNotNull($callId);
        $applicationId = $this->insertCorrectionCandidate('audition_recruitment', (int) $callId);
        DB::table('applications')->where('application_id', $applicationId)->update(['current_stage' => 1, 'status' => 'Pending']);
        $code = DB::table('applications')->where('application_id', $applicationId)->value('application_code');
        $studentAlert = "OCA requested a new audition video for {$code}.";
        $adminAlert = "A replacement audition video for {$code} is ready for OCA screening.";
        $trainerAlert = "OCA screened the replacement video for {$code}. It is ready for your evaluation.";
        $trainerId = DB::table('users')->where('email', 'trainer@batstate-u.edu.ph')->value('user_id');
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        DB::table('audition_call_evaluators')->insertOrIgnore([
            'audition_call_id' => $callId, 'trainer_id' => $trainerId, 'assigned_by' => $adminId,
        ]);
        $oldDocument = DB::table('application_documents')->insertGetId([
            'application_id' => $applicationId,
            'document_type' => 'Dance Audition Video',
            'file_name' => 'previous.mp4',
            'file_path' => 'uploads/documents/previous.mp4',
            'file_type' => 'mp4',
        ]);
        DB::table('audition_intelligence_assessments')->insert([
            'application_id' => $applicationId,
            'consent_at' => now(),
            'dance_video_document_id' => $oldDocument,
            'video_status' => ReviewAuditionVideo::PENDING,
            'video_findings' => json_encode(['discipline' => 'Dance', 'sourceUrl' => 'https://drive.google.com/file/d/fixture/view']),
        ]);

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'request_correction',
            'correction_kind' => 'audition_video',
            'remarks' => 'Show the full performance.',
        ])->assertOk()->assertJsonPath('status', 'Incomplete');
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $applicationId, 'stage' => 1, 'event_code' => ARTEMIS_AUDITION_VIDEO_CORRECTION_REQUESTED,
        ]);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($adminAlert);

        $this->get('/logout');
        $this->post('/login', ['email' => 'maria.santos@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/student/dashboard')->assertOk()->assertDontSeeText($studentAlert);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($studentAlert);
        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/student/dashboard?tab=applications')->assertSeeText('Replace your audition video')
            ->assertSeeText($studentAlert);
        $this->get('/notifications/audition-videos')->assertOk()->assertHeader('X-Artemis-Notification-Scope', 'student:' . $studentId)
            ->assertSeeText($studentAlert)->assertSee('video_correction=' . $applicationId);
        $this->post('/applications/resubmit', [
            'application_id' => $applicationId,
            'audition_video' => UploadedFile::fake()->createWithContent('invalid.mp4', 'not a video'),
        ])->assertSessionHas('flash.error');
        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId, 'status' => 'Incomplete', 'audition_video_revision' => 1,
        ]);
        $this->assertDatabaseMissing('application_status_history', [
            'application_id' => $applicationId, 'event_code' => ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED,
        ]);

        // This fixture exercises file type and duration checks. Browser playback uses a real clip.
        $mp4Header = pack('Na4a4Na4', 20, 'ftyp', 'isom', 0, 'isom')
            . pack('Na4Na4NNNNN', 36, 'moov', 28, 'mvhd', 0, 0, 0, 1000, 9000);
        try {
            $this->post('/applications/resubmit', [
                'application_id' => $applicationId,
                'video_revision' => 1,
                'audition_video' => UploadedFile::fake()->createWithContent('replacement.mp4', $mp4Header),
            ])->assertRedirect('/student/dashboard?tab=applications')->assertSessionHas('flash.success');
            $this->assertDatabaseHas('applications', [
                'application_id' => $applicationId,
                'status' => 'Under Review',
                'current_stage' => 2,
                'details' => 'Original explanation.',
                'audition_video_revision' => 2,
                'audition_video_correction_requested' => 0,
            ]);
            $this->assertDatabaseHas('application_status_history', [
                'application_id' => $applicationId, 'stage' => 2, 'event_code' => ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED,
            ]);
            $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($adminAlert);
            $this->assertNotNull(DB::table('application_documents')->where('document_id', $oldDocument)->value('superseded_at'));
            $this->get("/applications/documents/{$oldDocument}")->assertNotFound();

            (new ReviewAuditionVideo($applicationId))->handle(app(AuditionIntelligenceService::class));
            $current = DB::table('audition_intelligence_assessments')->where('application_id', $applicationId)->first();
            $this->assertNotEquals($oldDocument, $current->dance_video_document_id);
            $this->assertSame(ReviewAuditionVideo::PENDING, $current->video_status);
            $this->assertArrayNotHasKey('sourceUrl', json_decode($current->video_findings, true));
            $this->get("/applications/documents/{$current->dance_video_document_id}")->assertOk();

            $this->get('/logout');
            $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);
            $this->get('/trainer/dashboard')->assertOk()->assertDontSeeText($trainerAlert);
            $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($trainerAlert)->assertDontSeeText($adminAlert);
            $this->get('/logout');
            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
            $this->get('/notifications/audition-videos')->assertOk()->assertHeader('X-Artemis-Notification-Scope', 'admin:' . $adminId)
                ->assertSeeText($adminAlert)->assertSee('video_screening=' . $applicationId);
            $dashboard = $this->get('/admin/dashboard')->assertOk()->assertSeeText($adminAlert);
            $this->assertSame(1, substr_count($dashboard->getContent(), $adminAlert));
            $this->postJson('/admin/applications/review', [
                'application_id' => $applicationId, 'action' => 'advance', 'video_revision' => 2,
            ])->assertOk()->assertJsonPath('stage', 3);
            $this->assertDatabaseHas('application_status_history', [
                'application_id' => $applicationId, 'stage' => 3, 'event_code' => ARTEMIS_AUDITION_REPLACEMENT_READY,
            ]);
            $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($adminAlert);
            $this->get('/logout');
            $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);
            $this->get('/trainer/dashboard')->assertOk()->assertSeeText($trainerAlert);
            $this->get('/notifications/audition-videos')->assertOk()->assertHeader('X-Artemis-Notification-Scope', 'trainer:' . $trainerId)
                ->assertSeeText($trainerAlert)->assertSee('video_review=' . $applicationId);
        } finally {
            $stored = DB::table('application_documents')->where('application_id', $applicationId)
                ->where('file_name', 'replacement.mp4')->value('file_path');
            if ($stored && ($path = resolve_artemis_document_path($stored))) {
                unlink($path);
            }
        }
    }

    public function test_generic_correction_action_does_not_replace_the_pathfit_evidence_workflow(): void
    {
        $applicationId = $this->insertCorrectionCandidate('pathfit_exemption');
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'request_correction',
            'remarks' => 'Generic request must not be used here.',
        ])->assertUnprocessable()
          ->assertJsonPath('error', 'Use the dedicated PATHFit evidence-request workflow for PATHFit applications.');

        $this->assertDatabaseHas('applications', ['application_id' => $applicationId, 'status' => 'Under Review']);
    }
}
