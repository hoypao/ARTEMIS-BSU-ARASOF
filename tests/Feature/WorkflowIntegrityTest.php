<?php

namespace Tests\Feature;

use App\Services\NotificationReadState;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WorkflowIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_qr_checkin_accepts_a_registered_student_once_and_audits_the_duplicate(): void
    {
        $event = DB::table('events')
            ->whereIn('title', ['RPAG Special Training: Rehearsal', 'RPAG General Rehearsal and Attendance Validation'])
            ->first();
        $student = DB::table('users')
            ->where('email', 'ana.lim@g.batstate-u.edu.ph')
            ->first();

        $this->assertNotNull($event, 'The connected rehearsal event must exist.');
        $this->assertNotNull($student, 'The existing Student Artist account must exist.');
        $this->travelTo(\Illuminate\Support\Carbon::parse($event->event_end_date ?? $event->event_date, 'Asia/Manila')->setTime(12, 0));

        DB::table('event_attendance')->updateOrInsert(
            ['event_id' => $event->event_id, 'user_id' => $student->user_id],
            [
                'status' => 'Registered',
                'registered_at' => now()->subDay(),
                'marked_at' => null,
                'travel_acknowledged_at' => null,
                'conduct_acknowledged_at' => null,
                'notes' => 'Ready for QR check-in.',
            ]
        );

        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');

        $payload = ['event_id' => $event->event_id, 'token' => $student->qr_token];
        $this->travelTo(\Illuminate\Support\Carbon::parse($event->event_date, 'Asia/Manila')->subDay()->setTime(12, 0));
        $this->postJson('/admin/events/checkin', $payload)->assertConflict()
            ->assertJsonPath('error', 'QR attendance opens on the scheduled event date.');
        $this->assertDatabaseHas('event_attendance', [
            'event_id' => $event->event_id, 'user_id' => $student->user_id, 'status' => 'Registered',
        ]);

        $this->travelTo(\Illuminate\Support\Carbon::parse($event->event_end_date ?? $event->event_date, 'Asia/Manila')->setTime(12, 0));
        $this->postJson('/admin/events/checkin', $payload + ['mode' => 'out'])->assertConflict()
            ->assertJsonPath('error', 'A QR time-in is required today before time-out.');

        $this->postJson('/admin/events/checkin', $payload)
            ->assertOk()
            ->assertJson(['success' => true, 'userId' => $student->user_id]);

        $this->assertDatabaseHas('event_attendance', [
            'event_id' => $event->event_id,
            'user_id' => $student->user_id,
            'status' => 'Attended',
        ]);
        $this->assertDatabaseHas('event_checkin_attempts', [
            'event_id' => $event->event_id,
            'user_id' => $student->user_id,
            'outcome' => 'Accepted',
        ]);

        $this->postJson('/admin/events/checkin', $payload)
            ->assertStatus(409)
            ->assertJson(['error' => 'This student is already checked in.']);

        $this->postJson('/admin/events/checkin', $payload + ['mode' => 'out'])->assertConflict();
        $this->travel(90)->minutes();
        $this->postJson('/admin/events/checkin', $payload + ['mode' => 'out'])->assertOk()
            ->assertJsonPath('durationMinutes', 90);
        $this->assertDatabaseHas('event_checkin_attempts', [
            'event_id' => $event->event_id, 'user_id' => $student->user_id,
            'outcome' => 'Accepted', 'reason' => \App\Services\EventSchedule::QR_TIME_OUT,
        ]);
        $this->postJson('/admin/events/checkin', $payload + ['mode' => 'out'])->assertConflict()
            ->assertJsonPath('error', 'This student already timed out.');
        $this->get('/admin/events')->assertOk()->assertSee('Scan Event Attendance')
            ->assertSee('"durationMinutes":90', false);

        $this->travel(1)->days();
        $this->postJson('/admin/events/checkin', $payload)
            ->assertConflict()->assertJsonPath('error', 'This event is no longer open for check-in.');

        $this->assertDatabaseHas('event_checkin_attempts', [
            'event_id' => $event->event_id,
            'user_id' => $student->user_id,
            'outcome' => 'Duplicate',
        ]);
    }

    public function test_workflow_unique_guards_are_present_in_the_live_schema(): void
    {
        $applicationIndexes = collect(DB::select('SHOW INDEX FROM applications'))
            ->pluck('Key_name');
        $benefitIndexes = collect(DB::select('SHOW INDEX FROM benefit_records'))
            ->pluck('Key_name');
        $appealIndexes = collect(DB::select('SHOW INDEX FROM admission_appeals'))
            ->pluck('Key_name');
        $documentIndexes = collect(DB::select('SHOW INDEX FROM application_documents'))
            ->pluck('Key_name');

        $this->assertContains('uq_applications_active_dedup', $applicationIndexes);
        $this->assertContains('uq_benefit_application_type', $benefitIndexes);
        $this->assertContains('uq_benefits_active_period', $benefitIndexes);
        $this->assertContains('uq_admission_appeals_active', $appealIndexes);
        $this->assertContains('uq_application_document_path', $documentIndexes);
    }

    public function test_public_appeal_duplicate_is_rejected_before_another_document_set_is_uploaded(): void
    {
        $appeal = DB::table('admission_appeals')
            ->whereNotIn('status', ['Approved', 'Rejected'])
            ->whereNotNull('discipline')
            ->first();

        $this->assertNotNull($appeal, 'An active admission appeal is required for the duplicate check.');
        $before = DB::table('admission_appeals')->count();

        $this->post('/appeal/apply', [
            'full_name' => $appeal->full_name,
            'email' => $appeal->email,
            'contact_number' => $appeal->contact_number,
            'secondary_school' => $appeal->secondary_school,
            'achievements_summary' => $appeal->achievements_summary,
            'discipline' => $appeal->discipline,
            'academic_standing_note' => $appeal->academic_standing_note,
        ])
            ->assertRedirect('/appeal/apply')
            ->assertSessionHas('flash.error', fn (string $message) => str_contains(
                $message,
                'APPEAL-' . str_pad((string) $appeal->appeal_id, 5, '0', STR_PAD_LEFT)
            ));

        $this->assertSame($before, DB::table('admission_appeals')->count());
    }

    public function test_every_official_discipline_has_connected_people_calls_evaluators_and_applications(): void
    {
        $expected = [
            'Band (BatStateU Band, MeloPhiles)',
            'Brass Band (BatStateU Brass Band)',
            'Choir (Adlibitum Chorus)',
            'Contemporary Dance (BatStateU Dance Company)',
            'Film (ALIWANA)',
            'Folkloric Dance (Diwayanis Dance Theater)',
            'Modern Dance (Indak Yaman Dance Varsity)',
            'Rondalla (BatStateU Rondalla)',
            'Theater Arts (Dulaang Batangan)',
            'Visual Arts (BatStateU SIKHA)',
        ];
        $categories = DB::table('talent_categories')->orderBy('name')->get();

        $this->assertSame($expected, $categories->pluck('name')->all());
        foreach ($categories as $category) {
            $this->assertGreaterThan(0, DB::table('performer_talents')
                ->join('performer_profiles', 'performer_profiles.profile_id', '=', 'performer_talents.profile_id')
                ->join('users', 'users.user_id', '=', 'performer_profiles.user_id')
                ->where('performer_talents.category_id', $category->category_id)
                ->where('users.status', 'active')->count(), $category->name . ' needs an active Student Artist.');

            $callIds = DB::table('audition_calls')
                ->where('talent_category_id', $category->category_id)
                ->pluck('audition_call_id');
            $this->assertNotEmpty($callIds, $category->name . ' needs an audition call.');
            $this->assertGreaterThan(0, DB::table('audition_call_evaluators')
                ->whereIn('audition_call_id', $callIds)->count(), $category->name . ' needs an evaluator.');
            $this->assertGreaterThan(0, DB::table('applications')
                ->where('talent_category_id', $category->category_id)->count(), $category->name . ' needs an application.');
        }
    }

    public function test_every_application_type_uses_a_complete_connected_existing_record(): void
    {
        $applicationMap = [
            'audition_recruitment' => 'APP-2026-009',
            'stipend' => 'APP-2026-019',
            'pathfit_exemption' => 'APP-2026-020',
            'bantog_recognition' => 'APP-2026-021',
            'external_invitation' => 'APP-2026-022',
            'appeal_admission' => 'APP-2026-023',
        ];

        $this->assertSame(array_keys($applicationMap), DB::table('application_types')->orderBy('type_id')->pluck('code')->all());
        foreach ($applicationMap as $typeCode => $applicationCode) {
            $application = DB::table('applications')
                ->join('application_types', 'application_types.type_id', '=', 'applications.type_id')
                ->where('applications.application_code', $applicationCode)
                ->where('application_types.code', $typeCode)
                ->select('applications.application_id')
                ->first();

            $this->assertNotNull($application, $typeCode . ' needs its connected application.');
            $this->assertGreaterThan(0, DB::table('application_documents')->where('application_id', $application->application_id)->count());
            $this->assertGreaterThan(0, DB::table('application_status_history')->where('application_id', $application->application_id)->count());
        }

        foreach (['APP-2026-019', 'APP-2026-020', 'APP-2026-021'] as $applicationCode) {
            $applicationId = DB::table('applications')->where('application_code', $applicationCode)->value('application_id');
            $this->assertGreaterThan(0, DB::table('benefit_records')->where('application_id', $applicationId)->count());
        }

        foreach (DB::table('application_documents')->whereBetween('application_id', [
            DB::table('applications')->where('application_code', 'APP-2026-009')->value('application_id'),
            DB::table('applications')->where('application_code', 'APP-2026-023')->value('application_id'),
        ])->get() as $document) {
            $this->assertFileExists(artemis_document_storage_path($document->file_path));
        }
    }

    public function test_existing_documents_can_be_screened_and_are_role_scoped(): void
    {
        $document = DB::table('application_documents')
            ->join('applications', 'applications.application_id', '=', 'application_documents.application_id')
            ->where('applications.application_code', 'APP-2026-020')
            ->select('application_documents.*')
            ->first();
        $this->assertNotNull($document);

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/documents/screen', ['document_id' => $document->document_id])
            ->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('document_screenings', ['document_id' => $document->document_id]);

        $this->get('/logout');
        $this->post('/login', ['email' => 'maria.santos@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/applications/documents/' . $document->document_id)
            ->assertOk()->assertHeader('x-content-type-options', 'nosniff');

        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/applications/documents/' . $document->document_id)->assertForbidden();

        $this->get('/logout');
        $this->post('/login', ['email' => 'andrea.bautista@batstate-u.edu.ph', 'password' => 'pathfit123'])
            ->assertRedirect('/login');
        $this->get('/applications/documents/' . $document->document_id)->assertRedirect('/login');
    }

    public function test_assigned_trainer_can_rate_and_endorse_but_aggregate_hours_require_service_evidence(): void
    {
        $auditionId = DB::table('applications')->where('application_code', 'APP-2026-018')->value('application_id');
        $bantogId = DB::table('applications')->where('application_code', 'APP-2026-021')->value('application_id');
        $trainerId = DB::table('users')->where('email', 'jerico.mendoza@batstate-u.edu.ph')->value('user_id');
        $endorsementCount = DB::table('application_endorsements')->where('application_id', $bantogId)->count();

        $this->post('/login', ['email' => 'jerico.mendoza@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->post('/trainer/audition/rate', [
            'application_id' => $auditionId,
            'score' => 91,
            'decision' => 'Pass',
            'remarks' => 'Portfolio technique and presentation readiness verified.',
        ])->assertRedirect('/trainer/dashboard?tab=auditions')->assertSessionHas('flash.success');
        $this->assertDatabaseHas('audition_ratings', [
            'application_id' => $auditionId,
            'trainer_id' => $trainerId,
            'decision' => 'Pass',
        ]);

        $this->post('/trainer/endorse', [
            'application_id' => $bantogId,
            'note' => 'Required artistic evidence and active membership were verified.',
        ])->assertRedirect('/trainer/dashboard?tab=applications')->assertSessionHas('flash.success');
        $this->assertSame($endorsementCount, DB::table('application_endorsements')->where('application_id', $bantogId)->count());

        $hoursBefore = DB::table('trainer_evaluations')->where('trainer_user_id', $trainerId)
            ->latest('evaluation_id')->value('hours_rendered');
        $this->post('/trainer/hours', ['hours_rendered' => 12.5])
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.error');
        $this->assertEquals($hoursBefore, DB::table('trainer_evaluations')->where('trainer_user_id', $trainerId)
            ->latest('evaluation_id')->value('hours_rendered'));
    }

    public function test_trainer_dashboard_reflects_application_progress_and_only_opens_the_form_at_audition_evaluation(): void
    {
        $applicationId = DB::table('applications')->where('application_code', 'APP-2026-018')->value('application_id');
        $trainerId = DB::table('users')->where('email', 'jerico.mendoza@batstate-u.edu.ph')->value('user_id');
        $this->assertNotNull($applicationId);
        $this->assertNotNull($trainerId);

        DB::table('audition_ratings')->where('application_id', $applicationId)->where('trainer_id', $trainerId)->delete();
        DB::table('applications')->where('application_id', $applicationId)->update(['status' => 'Under Review', 'current_stage' => 2]);

        $this->post('/login', ['email' => 'jerico.mendoza@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->get('/trainer/dashboard?tab=auditions')
            ->assertOk()
            ->assertSee('Assigned applicant reviews')
            ->assertSee('MY ACTION QUEUE')
            ->assertSee('Application progress')
            ->assertSee('Stage 2 of 5')
            ->assertSee('Waiting for OCA')
            ->assertSee('Evaluation form unavailable');

        $this->post('/trainer/audition/rate', [
            'application_id' => $applicationId,
            'score' => 88,
            'decision' => 'Pass',
            'remarks' => 'Attempted before the trainer-owned evaluation stage.',
        ])->assertRedirect('/trainer/dashboard?tab=auditions')->assertSessionHas('flash.error');
        $this->assertDatabaseMissing('audition_ratings', ['application_id' => $applicationId, 'trainer_id' => $trainerId]);

        DB::table('applications')->where('application_id', $applicationId)->update(['status' => 'Evaluation', 'current_stage' => 3]);
        $this->get('/trainer/dashboard?tab=auditions')
            ->assertOk()
            ->assertSee('Stage 3 of 5')
            ->assertSee('Your evaluation is required')
            ->assertSee('Submit Evaluation');

        $this->post('/trainer/audition/rate', [
            'application_id' => $applicationId,
            'score' => 88,
            'decision' => 'Pass',
            'remarks' => 'Trainer evaluation completed from the assigned call.',
        ])->assertRedirect('/trainer/dashboard?tab=auditions')->assertSessionHas('flash.success');
        $this->assertDatabaseHas('audition_ratings', ['application_id' => $applicationId, 'trainer_id' => $trainerId, 'decision' => 'Pass']);

        $this->get('/trainer/dashboard?tab=auditions')
            ->assertOk()
            ->assertSee('Evaluation recorded')
            ->assertSee('ready for OCA decision review');
    }

    public function test_bantog_scoring_validation_and_valid_score_action(): void
    {
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => 'TST-SCORE-'.strtoupper(substr(uniqid(), -8)),
            'user_id' => DB::table('users')->where('role', 'student')->value('user_id'),
            'type_id' => DB::table('application_types')->where('code', 'bantog_recognition')->value('type_id'),
            'status' => 'Evaluation', 'current_stage' => 3,
        ], 'application_id');
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'score',
            'score_training' => 21,
            'score_production' => 39,
            'score_award' => 38,
        ])->assertUnprocessable();

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'score',
            'score_training' => 20,
            'score_production' => 39,
            'score_award' => 38,
        ])->assertOk()->assertJsonPath('total', 97);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $applicationId, 'stage' => 3, 'status' => 'Evaluation',
            'changed_by' => DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id'),
        ]);

        foreach (['', '12.5', 'nonsense', null] as $invalid) {
            $this->postJson('/admin/applications/review', [
                'application_id' => $applicationId, 'action' => 'score',
                'score_training' => $invalid, 'score_production' => 39, 'score_award' => 38,
            ])->assertUnprocessable();
        }
        $this->assertSame(1, DB::table('application_status_history')->where('application_id', $applicationId)->count());
        DB::table('applications')->where('application_id', $applicationId)->update(['current_stage' => 4, 'bantog_score_training' => null]);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId, 'action' => 'approve',
            'remarks' => 'OCA evaluation is incomplete.', 'decision_reference' => 'TST-INCOMPLETE-SCORE', 'decision_date' => date('Y-m-d'),
        ])->assertUnprocessable()->assertJsonPath('error', 'Record all three BANTOG evaluation scores before OCA approves the application.');
        $this->assertDatabaseMissing('application_decision_records', ['application_id' => $applicationId]);
    }

    public function test_bantog_score_cannot_change_a_final_decision_or_another_application_type(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $payload = ['action' => 'score', 'score_training' => 19, 'score_production' => 35, 'score_award' => 35];
        foreach (['Approved', 'Rejected'] as $status) {
            $applicationId = DB::table('applications')->insertGetId([
                'application_code' => 'TST-LOCK-'.strtoupper(substr(uniqid(), -8)),
                'user_id' => DB::table('users')->where('role', 'student')->value('user_id'),
                'type_id' => DB::table('application_types')->where('code', 'bantog_recognition')->value('type_id'),
                'status' => $status, 'current_stage' => 5, 'bantog_score_training' => 10,
            ], 'application_id');
            $this->postJson('/admin/applications/review', $payload + ['application_id' => $applicationId])->assertStatus(409);
            $this->assertDatabaseHas('applications', ['application_id' => $applicationId, 'bantog_score_training' => 10, 'status' => $status]);
            $this->assertDatabaseMissing('application_status_history', ['application_id' => $applicationId]);
        }
        $otherId = DB::table('applications')->where('type_id', DB::table('application_types')->where('code', 'stipend')->value('type_id'))->value('application_id');
        $this->postJson('/admin/applications/review', $payload + ['application_id' => $otherId])->assertUnprocessable();
    }

    public function test_duplicate_active_bantog_benefit_returns_a_controlled_conflict_instead_of_server_error(): void
    {
        $existingBenefit = DB::table('benefit_records')
            ->where('benefit_type', 'BANTOG Recognition')
            ->where('status', 'Active')
            ->first();
        $this->assertNotNull($existingBenefit);

        $typeId = DB::table('application_types')->where('code', 'bantog_recognition')->value('type_id');
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => 'TST-BANTOG-' . strtoupper(substr(uniqid(), -8)),
            'user_id' => $existingBenefit->user_id,
            'type_id' => $typeId,
            'status' => 'Evaluation',
            'current_stage' => 4,
            'bantog_category' => 'BANTOG sa Larangan ng Teatro',
            'bantog_score_training' => 18,
            'bantog_score_production' => 35,
            'bantog_score_award' => 30,
        ], 'application_id');

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'OCA attempted to record a second active benefit in the same period.',
            'decision_reference' => 'TST-DUPLICATE-BANTOG',
            'decision_date' => date('Y-m-d'),
        ])->assertStatus(409)
          ->assertJsonPath('error', 'This student already has an active BANTOG Recognition record for ' . $existingBenefit->academic_year . '. Record a rejection or review the existing benefit instead of creating a duplicate.');

        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId,
            'status' => 'Evaluation',
            'current_stage' => 4,
        ]);
        $this->assertDatabaseMissing('application_decision_records', ['application_id' => $applicationId]);
    }

    public function test_existing_audition_runs_from_rating_through_panel_result_and_student_notification(): void
    {
        $applicationId = DB::table('applications')->where('application_code', 'APP-2026-018')->value('application_id');
        DB::table('applications')->where('application_id', $applicationId)->update([
            'status' => 'Pending',
            'current_stage' => 1,
            'reviewed_by' => null,
            'remarks' => null,
            'decided_at' => null,
        ]);
        DB::table('audition_ratings')->where('application_id', $applicationId)->delete();
        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId,
            'status' => 'Pending',
            'current_stage' => 1,
        ]);
        $this->assertSame(0, DB::table('audition_ratings')->where('application_id', $applicationId)->count());

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'Final decision attempted before an evaluator rating.',
        ])->assertStatus(409)->assertJsonPath(
            'error',
            'Accepted or Not Accepted may only be recorded at the OCA Decision stage.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertOk()->assertJson(['status' => 'Under Review', 'stage' => 2]);

        $callId = DB::table('applications')->where('application_id', $applicationId)->value('audition_call_id');
        $trainerId = DB::table('users')->where('email', 'jerico.mendoza@batstate-u.edu.ph')->value('user_id');
        DB::table('audition_call_evaluators')->where('audition_call_id', $callId)->delete();
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertUnprocessable()->assertJsonPath(
            'error',
            'Select at least one active trainer/evaluator before moving this application to Trainer Evaluation.'
        );
        $this->postJson('/admin/audition-calls/evaluators', [
            'audition_call_id' => $callId,
            'trainer_id' => $trainerId,
        ])->assertOk()->assertJsonPath('assignment.trainerId', $trainerId);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertOk()->assertJson(['status' => 'Evaluation', 'stage' => 3]);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'reject',
            'remarks' => 'Premature result attempted before OCA Decision.',
        ])->assertStatus(409)->assertJsonPath(
            'error',
            'Accepted or Not Accepted may only be recorded at the OCA Decision stage.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => 'Attempted forwarding before evaluator evidence was recorded.',
        ])->assertUnprocessable()->assertJsonPath(
            'error',
            'At least one assigned trainer/evaluator rating is required before the OCA decision.'
        );

        $this->get('/logout');
        $this->post('/login', ['email' => 'jerico.mendoza@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->post('/trainer/audition/rate', [
            'application_id' => $applicationId,
            'score' => 91,
            'decision' => 'Pass',
            'remarks' => 'Visual portfolio, technique, and presentation readiness verified.',
        ])->assertRedirect('/trainer/dashboard?tab=auditions');

        $this->get('/logout');
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertOk()->assertJson(['status' => 'Evaluation', 'stage' => 4]);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'Evaluator recommendation and complete evidence accepted by OCA.',
            'decision_reference' => 'OCA-AUDITION-TEST-018',
            'decision_date' => date('Y-m-d'),
        ])->assertOk()->assertJson(['status' => 'Approved', 'stage' => 5]);
        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId,
            'status' => 'Approved',
            'current_stage' => 5,
        ]);
        $this->assertDatabaseHas('application_decision_records', [
            'application_id' => $applicationId,
            'authority_role' => 'OCA Administrator',
            'reference_number' => 'OCA-AUDITION-TEST-018',
            'outcome' => 'Accepted',
        ]);

        $this->get('/logout');
        $this->post('/login', ['email' => 'ana.lim@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/notifications/audition-videos')->assertOk()
            ->assertSeeText('OCA released the final audition result for APP-2026-018.');
    }

    public function test_only_oca_can_progress_a_regular_student_artist_application_in_order(): void
    {
        $applicationId = DB::table('applications')->where('application_code', 'APP-2026-022')->value('application_id');
        $this->assertNotNull($applicationId);

        DB::table('applications')->where('application_id', $applicationId)->update([
            'status' => 'Pending',
            'current_stage' => 1,
            'reviewed_by' => null,
            'remarks' => null,
            'decided_at' => null,
        ]);

        $this->post('/login', ['email' => 'jerico.mendoza@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => 'Trainer attempted to change the application stage.',
        ])->assertRedirect('/trainer/dashboard');

        $this->get('/logout');
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'Premature final approval.',
        ])->assertStatus(409)->assertJsonPath(
            'error',
            'OCA must complete each review stage before recording final approval.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'reject',
            'remarks' => 'Premature rejection before OCA review.',
        ])->assertStatus(409)->assertJsonPath(
            'error',
            'Begin the OCA review before recording a rejection.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertOk()->assertJson(['status' => 'Under Review', 'stage' => 2]);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $applicationId,
            'stage' => 2,
            'status' => 'Under Review',
            'remarks' => 'OCA review started.',
        ]);

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'advance',
            'remarks' => '',
        ])->assertUnprocessable()->assertJsonPath(
            'error',
            'Record the OCA review basis or documentary reference before moving to the next assessment stage.'
        );

        foreach ([
            ['Evaluation', 3],
            ['Evaluation', 4],
        ] as [$status, $stage]) {
            $this->postJson('/admin/applications/review', [
                'application_id' => $applicationId,
                'action' => 'advance',
                'remarks' => "OCA completed controlled review stage {$stage}.",
            ])->assertOk()->assertJson(['status' => $status, 'stage' => $stage]);
        }

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => '',
        ])->assertUnprocessable()->assertJsonPath(
            'error',
            'Record the OCA decision basis or official reference.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'Decision basis is complete but the reference is missing.',
        ])->assertUnprocessable()->assertJsonPath(
            'error',
            'Record the official OCA decision or release reference.'
        );

        $this->postJson('/admin/applications/review', [
            'application_id' => $applicationId,
            'action' => 'approve',
            'remarks' => 'OCA completed the review and recorded the final approval reference.',
            'decision_reference' => 'OCA-DECISION-TEST-022',
            'decision_date' => date('Y-m-d'),
        ])->assertOk()->assertJson(['status' => 'Approved', 'stage' => 5]);

        $this->assertDatabaseHas('applications', [
            'application_id' => $applicationId,
            'status' => 'Approved',
            'current_stage' => 5,
        ]);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $applicationId,
            'stage' => 5,
            'status' => 'Approved',
            'changed_by' => DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id'),
        ]);
        $this->assertDatabaseHas('application_decision_records', [
            'application_id' => $applicationId,
            'authority_role' => 'OCA Administrator',
            'reference_number' => 'OCA-DECISION-TEST-022',
            'outcome' => 'Approved',
        ]);
    }

    public function test_audition_panel_requires_every_assigned_evaluator_before_panel_result(): void
    {
        $application = DB::table('applications')->where('application_code', 'APP-2026-018')->first();
        $this->assertNotNull($application?->audition_call_id);
        $alert = "Trainer evaluation is complete for {$application->application_code}. Review it for the OCA decision.";
        $notificationId = 'audition-evaluations-complete-' . $application->application_id . '-2';
        $readKey = NotificationReadState::itemKey(['id' => $notificationId, 'msg' => $alert]);

        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $trainerOne = DB::table('users')->where('role', 'trainer')->where('status', 'active')->value('user_id');
        $trainerTwo = DB::table('users')->insertGetId([
            'role' => 'trainer',
            'id_number' => 'PANEL-TEST-02',
            'email' => 'panel.test.02@example.invalid',
            'password_hash' => password_hash('not-used', PASSWORD_DEFAULT),
            'first_name' => 'Panel',
            'last_name' => 'Tester Two',
            'status' => 'active',
        ], 'user_id');

        DB::table('applications')->where('application_id', $application->application_id)->update([
            'status' => 'Evaluation',
            'current_stage' => 3,
            'audition_video_revision' => 2,
        ]);
        DB::table('audition_calls')->where('audition_call_id', $application->audition_call_id)->update([
            'evaluation_completion_rule' => 'all_assigned',
            'minimum_evaluator_count' => null,
        ]);
        DB::table('audition_ratings')->where('application_id', $application->application_id)->delete();
        DB::table('audition_call_evaluators')->where('audition_call_id', $application->audition_call_id)->delete();
        DB::table('audition_call_evaluators')->insert([
            ['audition_call_id' => $application->audition_call_id, 'trainer_id' => $trainerOne, 'assigned_by' => $adminId],
            ['audition_call_id' => $application->audition_call_id, 'trainer_id' => $trainerTwo, 'assigned_by' => $adminId],
        ]);
        DB::table('audition_ratings')->insert([
            'application_id' => $application->application_id,
            'trainer_id' => $trainerOne,
            'video_revision' => 2,
            'score' => 88,
            'decision' => 'Pass',
            'remarks' => 'First panel member completed the evaluation.',
        ]);
        DB::table('audition_ratings')->insert([
            'application_id' => $application->application_id,
            'trainer_id' => $trainerTwo,
            'video_revision' => 1,
            'score' => 84,
            'decision' => 'Pass',
        ]);

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($alert);
        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'advance',
            'video_revision' => 2,
        ])->assertUnprocessable()
          ->assertJsonPath('panelCompletion.assignedCount', 2)
          ->assertJsonPath('panelCompletion.completedCount', 1)
          ->assertJsonPath('panelCompletion.complete', false);

        DB::table('audition_calls')->where('audition_call_id', $application->audition_call_id)->update([
            'evaluation_completion_rule' => 'minimum_count',
            'minimum_evaluator_count' => 1,
        ]);
        $this->get('/notifications/audition-videos')->assertOk()->assertSeeText($alert);
        DB::table('audition_calls')->where('audition_call_id', $application->audition_call_id)->update([
            'evaluation_completion_rule' => 'all_assigned',
            'minimum_evaluator_count' => null,
        ]);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($alert);

        DB::table('audition_ratings')->insert([
            'application_id' => $application->application_id,
            'trainer_id' => $trainerTwo,
            'video_revision' => 2,
            'score' => 91,
            'decision' => 'Pass',
            'remarks' => 'Second panel member completed the evaluation.',
        ]);

        $feed = $this->get('/notifications/audition-videos')->assertOk()->assertSeeText($alert)
            ->assertSee('audition_decision=' . $application->application_id)
            ->assertSee('data-read-key="' . $readKey . '"', false);
        $this->assertSame(1, substr_count($feed->getContent(), $alert));

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'advance',
            'video_revision' => 2,
        ])->assertOk()
          ->assertJsonPath('stage', 4)
          ->assertJsonPath('panelCompletion.complete', true);
        $this->get('/notifications/audition-videos')->assertOk()->assertSee('data-read-key="' . $readKey . '"', false);

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'reject',
            'video_revision' => 2,
            'remarks' => 'OCA reviewed both evaluations and recorded the result.',
            'decision_reference' => 'OCA-PANEL-NOTIFICATION-TEST',
            'decision_date' => now()->toDateString(),
        ])->assertOk()->assertJsonPath('stage', 5);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($alert);
        $student = (array) DB::table('users')->where('user_id', $application->user_id)->first();
        unset($student['password_hash']);
        $resultAlert = "OCA released the final audition result for {$application->application_code}.";
        $this->withSession(['user' => $student])->get('/notifications/audition-videos')->assertOk()
            ->assertSeeText($resultAlert)->assertSee('audition_result=' . $application->application_id);
        $progress = $this->getJson('/student/applications/progress')->assertOk();
        $released = collect($progress->json('applications'))->firstWhere('id', (int) $application->application_id);
        $this->assertSame('Not Accepted', $released['decisionRecord']['outcome']);
    }

    public function test_existing_audition_call_validates_category_preserves_evaluator_uniqueness_and_closes_with_history(): void
    {
        $call = DB::table('audition_calls')->where('call_code', 'AUD-2026-004')->first();
        $trainerId = DB::table('users')->where('email', 'liza.fernandez@batstate-u.edu.ph')->value('user_id');
        $this->assertSame('Published', $call->status);
        $this->assertNotNull($call->talent_category_id);

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->post('/admin/audition-calls/save', [
            'title' => 'Call without a discipline',
            'rpag_group' => 'BatStateU Band',
        ])->assertRedirect('/admin/dashboard?section=audition-calls')->assertSessionHas('flash.error');

        $otherLizaCallId = DB::table('audition_calls')->where('call_code', 'AUD-2026-003')->value('audition_call_id');
        DB::table('audition_call_evaluators')->where('audition_call_id', $otherLizaCallId)->where('trainer_id', $trainerId)->delete();
        $before = DB::table('audition_call_evaluators')->where('audition_call_id', $call->audition_call_id)->count();
        $this->postJson('/admin/audition-calls/evaluators', [
            'audition_call_id' => $call->audition_call_id,
            'trainer_id' => $trainerId,
        ])->assertOk()
          ->assertJsonPath('assignment.trainerId', $trainerId)
          ->assertJsonPath('assignment.trainerName', 'Liza Fernandez');
        $this->post('/admin/audition-calls/evaluators', [
            'audition_call_id' => $call->audition_call_id,
            'trainer_id' => $trainerId,
        ])->assertRedirect('/admin/dashboard?section=audition-calls')->assertSessionHas('flash.success');
        $this->assertSame($before, DB::table('audition_call_evaluators')->where('audition_call_id', $call->audition_call_id)->count());

        $this->post('/admin/audition-calls/transition', [
            'audition_call_id' => $call->audition_call_id,
            'to_status' => 'Closed',
            'note' => 'Registration and audition activity were completed; records locked for audit.',
        ])->assertRedirect('/admin/dashboard?section=audition-calls')->assertSessionHas('flash.success');
        $this->assertDatabaseHas('audition_calls', ['audition_call_id' => $call->audition_call_id, 'status' => 'Closed']);
        $this->assertDatabaseHas('audition_call_history', [
            'audition_call_id' => $call->audition_call_id,
            'from_status' => 'Published',
            'to_status' => 'Closed',
        ]);
    }

    public function test_evaluator_selection_allows_oca_override_with_a_schedule_advisory(): void
    {
        $target = DB::table('audition_calls')->where('call_code', 'AUD-2026-003')->first();
        $conflict = DB::table('audition_calls')->where('call_code', 'AUD-2026-004')->first();
        $trainerId = DB::table('users')->where('email', 'liza.fernandez@batstate-u.edu.ph')->value('user_id');
        $schedule = '2026-10-11 09:00:00';

        DB::table('audition_calls')->whereIn('audition_call_id', [$target->audition_call_id, $conflict->audition_call_id])->update([
            'status' => 'Published',
            'audition_at' => $schedule,
        ]);
        DB::table('audition_call_evaluators')->where('audition_call_id', $target->audition_call_id)->where('trainer_id', $trainerId)->delete();
        DB::table('audition_call_evaluators')->updateOrInsert(
            ['audition_call_id' => $conflict->audition_call_id, 'trainer_id' => $trainerId],
            ['assigned_by' => DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id')]
        );

        $availability = collect(audition_trainer_availability(getDB(), $target->audition_call_id))->firstWhere('trainerId', $trainerId);
        $this->assertFalse($availability['available']);
        $this->assertContains('AUD-2026-004', $availability['conflictCallCodes']);

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/audition-calls/evaluators', [
            'audition_call_id' => $target->audition_call_id,
            'trainer_id' => $trainerId,
        ])->assertOk()
          ->assertJsonPath('assignment.trainerId', $trainerId)
          ->assertJsonPath('assignment.hasScheduleConflict', true)
          ->assertJsonPath('assignment.conflictCallCodes.0', 'AUD-2026-004')
          ->assertJsonPath('advisory', 'Assigned with a possible ARTEMIS schedule overlap: AUD-2026-004. OCA remains responsible for confirming availability.');

        $this->assertDatabaseHas('audition_call_evaluators', [
            'audition_call_id' => $target->audition_call_id,
            'trainer_id' => $trainerId,
        ]);
    }

    public function test_pathfit_intake_accepts_requests_for_oca_review_without_faculty_accounts(): void
    {
        DB::table('users')->where('role', 'pathfit_faculty')->update(['status' => 'inactive']);
        $type = DB::table('application_types')->where('code', 'pathfit_exemption')->first();

        $this->post('/login', ['email' => 'maria.santos@g.batstate-u.edu.ph', 'password' => 'student123'])
            ->assertRedirect('/student/dashboard');
        $this->get('/student/dashboard?tab=applications')
            ->assertOk()
            ->assertSee('Submit your requirements for OCA review.')
            ->assertDontSee('Contact OCA for new requests.');
        $this->postJson('/applications/apply', ['type_id' => $type->type_id])
            ->assertStatus(422)
            ->assertSee('Written PATHFit Exemption Request');
    }

    public function test_existing_pathfit_record_has_both_evidence_phases_and_transmits_grade_once(): void
    {
        $application = DB::table('applications')->where('application_code', 'APP-2026-020')->first();
        $documentTypes = DB::table('application_documents')->where('application_id', $application->application_id)
            ->pluck('document_type')->all();
        foreach (array_merge(ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS, ARTEMIS_PATHFIT_FINAL_DOCUMENT_KEYS) as $key) {
            $this->assertContains(ARTEMIS_DOCUMENT_CATALOG[$key], $documentTypes);
        }
        $this->assertSame('Approved', $application->status);
        $this->assertSame('Pending', $application->pathfit_grade_transmittal_status);
        $this->assertSame('1.00', (string) DB::table('benefit_records')
            ->where('application_id', $application->application_id)
            ->where('benefit_type', 'PATHFit Exemption')->value('grade'));

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $payload = [
            'application_id' => $application->application_id,
            'action' => 'pathfit_transmit_grade',
            'remarks' => 'Grade 1.00 transmitted under Registrar reference TEST-PATHFIT-1.',
        ];
        $this->postJson('/applications/review', $payload)
            ->assertOk()->assertJsonPath('transmittalStatus', 'Transmitted');
        $this->assertDatabaseHas('applications', [
            'application_id' => $application->application_id,
            'pathfit_grade_transmittal_status' => 'Transmitted',
        ]);
        $this->postJson('/applications/review', $payload)->assertStatus(409);
    }

    public function test_event_rsvp_acknowledgments_manual_attendance_and_qr_prerequisites(): void
    {
        $student = (array) DB::table('users')->where('role', 'student')->where('status', 'active')
            ->whereNull('graduation_archived_at')->first();
        unset($student['password_hash'], $student['qr_token']);
        $eventId = DB::table('events')->insertGetId([
            'title' => 'Intercampus Arts Competition',
            'event_type' => 'Competition',
            'status' => 'Upcoming',
            'event_date' => now()->addWeek()->toDateString(),
            'registration_mode' => 'internal',
            'requires_travel' => true,
        ]);

        $this->withSession(['user' => $student]);
        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'cancel'])->assertConflict();
        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'register'])
            ->assertStatus(409)->assertJsonPath('requires_travel', true);
        $this->postJson('/events/rsvp', [
            'event_id' => $eventId,
            'action' => 'register',
            'travel_acknowledged' => true,
        ])->assertStatus(409)->assertJsonPath('requires_conduct', true);
        $this->postJson('/events/rsvp', [
            'event_id' => $eventId,
            'action' => 'register',
            'travel_acknowledged' => true,
            'conduct_acknowledged' => true,
        ])->assertOk();
        $attendance = DB::table('event_attendance')->where('event_id', $eventId)->where('user_id', $student['user_id'])->first();
        $this->assertSame('Registered', $attendance->status);
        $this->assertNotNull($attendance->travel_acknowledged_at);
        $this->assertNotNull($attendance->conduct_acknowledged_at);

        $this->get('/logout');
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/events/attendance', [
            'attendance_id' => $attendance->attendance_id,
            'status' => 'Absent',
            'notes' => 'Absence recorded with an operational attendance note.',
        ])->assertOk();
        $this->assertDatabaseHas('event_attendance', [
            'attendance_id' => $attendance->attendance_id,
            'status' => 'Absent',
            'notes' => 'Absence recorded with an operational attendance note.',
        ]);
    }

    public function test_trackers_dashboards_filters_reports_and_role_aware_portal_links(): void
    {
        RateLimiter::clear('track-lookup:127.0.0.1');
        $student = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->first();
        $this->postJson('/track/lookup', [
            'application_code' => 'APP-2026-019',
            'id_number' => $student->id_number,
        ])->assertOk()->assertJson(['kind' => 'application', 'application_code' => 'APP-2026-019']);

        $appeal = DB::table('admission_appeals')->where('appeal_id', 902)->first();
        $this->postJson('/track/lookup', [
            'application_code' => 'APPEAL-00902',
            'id_number' => $appeal->email,
        ])->assertOk()->assertJson(['kind' => 'appeal', 'reference' => 'APPEAL-00902']);
        RateLimiter::clear('track-lookup:127.0.0.1');

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $adminHtml = $this->get('/admin/dashboard')->assertOk()->getContent();
        foreach (['data-section="reports"', 'id="statusFilterSelect"', 'id="appealOriginSearch"', 'id="appealStatusFilter"'] as $control) {
            $this->assertStringContainsString($control, $adminHtml);
        }
        $monthlySubmissions = (int) DB::table('applications')->where('submitted_at', '>=', now()->subMonths(6)->startOfMonth())->count();
        $this->assertStringContainsString('data-count="' . $monthlySubmissions . '"', $adminHtml);

        $this->get('/logout');
        $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->get('/events')->assertOk()->assertSee('href="' . route('trainer.dashboard') . '"', false);
        $this->get('/track')->assertOk()->assertSee('href="' . route('trainer.dashboard') . '"', false);
    }

    public function test_oca_evaluation_and_final_decision_use_the_existing_public_appeal(): void
    {
        $appealId = 902;
        $this->assertDatabaseHas('admission_appeals', ['appeal_id' => $appealId, 'status' => 'Evaluation Stage (OCA)']);
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => $appealId,
            'action' => 'advance',
            'remarks' => 'Portfolio evidence and OCA screening record evaluated for decision.',
            'oca_evaluation_reference' => 'OCA-EVAL-WORKFLOW-902',
        ])->assertOk()->assertJsonPath('status', 'For OCA Decision');

        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => $appealId,
            'action' => 'approve',
            'remarks' => 'Approved by OCA after the documented evaluation.',
            'decision_reference' => 'OCA-DECISION-WORKFLOW-902',
            'decision_date' => date('Y-m-d'),
        ])->assertOk()->assertJsonPath('status', 'Approved');

        $this->assertDatabaseHas('admission_appeals', [
            'appeal_id' => $appealId,
            'status' => 'Approved',
            'oca_decision_reference' => 'OCA-DECISION-WORKFLOW-902',
        ]);
    }

    public function test_oca_can_close_an_endorsed_faculty_case_without_erasing_the_old_reference(): void
    {
        $complaintId = 4;
        $this->assertDatabaseHas('faculty_noncompliance_complaints', [
            'complaint_id' => $complaintId,
            'status' => 'Submitted',
            'escalation_level' => 'Repeated Violation',
        ]);

        DB::table('faculty_noncompliance_complaints')->where('complaint_id', $complaintId)->update([
            'status' => 'Endorsed to Dean',
            'endorsement_reference' => 'BatStateU-EN-04-2026-004',
        ]);
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/faculty-complaints', [
            'action' => 'decide',
            'complaint_id' => $complaintId,
            'outcome' => 'Resolved',
            'decision_basis' => 'OCA verified the prior records and documented case closure.',
        ])->assertOk()->assertJsonPath('status', 'Resolved');

        $this->assertDatabaseHas('faculty_noncompliance_complaints', [
            'complaint_id' => $complaintId,
            'status' => 'Resolved',
            'endorsement_reference' => 'BatStateU-EN-04-2026-004',
        ]);
        $this->assertDatabaseHas('faculty_noncompliance_history', [
            'complaint_id' => $complaintId, 'from_status' => 'Endorsed to Dean', 'to_status' => 'Resolved',
        ]);
    }
}
