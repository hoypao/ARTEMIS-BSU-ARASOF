<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceAndExcuseWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_trainer_student_activity_requires_oca_verification_before_automatic_stipend_calculation(): void
    {
        $trainerId = (int) DB::table('users')->where('role', 'trainer')->where('status', 'active')->value('user_id');
        $members = DB::table('performer_profiles as p')
            ->join('users as u', 'u.user_id', '=', 'p.user_id')
            ->where('u.role', 'student')->where('u.status', 'active')
            ->select('p.profile_id', 'u.user_id')->orderBy('p.profile_id')->limit(3)->get();
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $typeId = (int) DB::table('application_types')->where('code', 'stipend')->value('type_id');
        $this->assertGreaterThan(0, $trainerId);
        $this->assertCount(3, $members);

        $shifts = [
            ['end' => '15:30', 'break' => 0, 'hours' => '2.50', 'amount' => '150.00'],
            ['end' => '15:00', 'break' => 30, 'hours' => '1.50', 'amount' => '90.00'],
            ['end' => '14:00', 'break' => 0, 'hours' => '1.00', 'amount' => '60.00'],
        ];
        $entries = [];
        $expected = [];
        foreach ($members as $index => $member) {
            DB::table('performer_profiles')->where('profile_id', $member->profile_id)->update(['trainer_id' => $trainerId]);
            $applicationId = DB::table('applications')->insertGetId([
                'application_code' => 'APP-' . now()->format('Y') . '-' . random_int(100000, 999999),
                'user_id' => $member->user_id,
                'type_id' => $typeId,
                'status' => 'Evaluation',
                'current_stage' => 2,
            ], 'application_id');
            $expected[$applicationId] = $shifts[$index];
            $entries[$applicationId] = [
                'selected' => '1', 'time_in' => '13:00', 'time_out' => $shifts[$index]['end'],
                'break_minutes' => $shifts[$index]['break'], 'performance_score' => '88',
                'trainer_remarks' => 'Completed the assigned choreography.',
            ];
        }
        $reference = 'TRAINER-SHEET-' . uniqid();
        $storedFile = null;
        $replacementFile = null;

        try {
            $this->withSession(['user' => $this->sessionUser($trainerId)])
                ->get('/trainer/dashboard?tab=records')
                ->assertOk()
                ->assertSee('Submit attendance and performance evidence')
                ->assertSee('Submit and calculate');

            $response = $this->withSession(['user' => $this->sessionUser($trainerId)])
                ->post('/trainer/student-activity-reports', [
                    'activity_name' => 'Regular RPAG dance training',
                    'activity_date' => now()->toDateString(),
                    'activity_type' => 'Training',
                    'evidence_reference' => $reference,
                    'document' => UploadedFile::fake()->createWithContent('certified-attendance.pdf', "%PDF-1.4\n%%EOF"),
                    'entries' => $entries,
                ]);
            $response->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.success');

            $records = DB::table('stipend_attendance_entries')->where('evidence_reference', $reference)->get();
            $this->assertCount(3, $records);
            $this->assertCount(1, $records->pluck('trainer_document_id')->unique());
            $document = DB::table('trainer_documents')->where('document_id', $records->first()->trainer_document_id)->first();
            $this->assertNotNull($document);
            $storedFile = resolve_artemis_document_path($document->storage_path);

            $this->withSession(['user' => $this->sessionUser($adminId)])
                ->get('/admin/student-stipends')
                ->assertOk()
                ->assertSee('Trainer attendance reports')
                ->assertSee('Verify &amp; calculate', false);

            foreach ($records as $index => $attendance) {
                $applicationId = (int) $attendance->application_id;
                $shift = $expected[$applicationId];
                $this->assertSame('Submitted', $attendance->verification_status);
                $this->assertSame($shift['hours'], (string) $attendance->hours_rendered);
                $this->assertSame('88.00', (string) $attendance->performance_score);
                $this->assertSame($trainerId, (int) $attendance->trainer_user_id);
                $this->assertDatabaseHas('stipend_disbursements', [
                    'application_id' => $applicationId, 'verified_hours' => 0, 'computed_amount' => 0,
                ]);

                if ($index === 1) {
                    $return = ['attendance_id' => $attendance->attendance_id, 'decision' => 'Returned', 'review_note' => 'Correct this student’s attendance sheet.'];
                    $this->post('/admin/finance/trainer-documents', [
                        'document_id' => $document->document_id, 'decision' => 'Returned', 'review_note' => 'Incorrect for one student.',
                    ])->assertSessionHas('flash.error');
                    $this->post('/admin/finance/stipend-attendance/review', $return)->assertSessionHas('flash.success');

                    $correction = [
                        'correction_version' => 0, 'correction_note' => 'Attached the corrected individual attendance sheet.',
                        'activity_name' => $attendance->activity_name, 'activity_date' => $attendance->activity_date,
                        'activity_type' => $attendance->activity_type, 'time_in' => '13:00', 'time_out' => $shift['end'],
                        'break_minutes' => $shift['break'], 'performance_score' => 91,
                        'document' => UploadedFile::fake()->createWithContent('corrected-sheet.pdf', "%PDF-1.4\n% replacement\n%%EOF"),
                    ];
                    $this->withSession(['user' => $this->sessionUser($trainerId)])->get('/trainer/dashboard?tab=records')
                        ->assertOk()->assertSee('Correct student attendance')->assertSee($return['review_note']);
                    $this->post("/trainer/service-records/students/{$attendance->attendance_id}/resubmit", $correction)
                        ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.success');
                    $replacementId = DB::table('stipend_attendance_entries')->where('attendance_id', $attendance->attendance_id)->value('trainer_document_id');
                    $replacementFile = resolve_artemis_document_path(DB::table('trainer_documents')->where('document_id', $replacementId)->value('storage_path'));
                    $this->assertNotEquals($document->document_id, $replacementId);
                    $this->assertFileExists($replacementFile);
                    $this->assertDatabaseHas('stipend_attendance_entries', [
                        'attendance_id' => $attendance->attendance_id, 'evidence_reference' => $reference,
                        'verification_status' => 'Submitted', 'performance_score' => 91,
                    ]);
                    $this->assertDatabaseHas('stipend_attendance_entries', [
                        'attendance_id' => $records->first()->attendance_id, 'trainer_document_id' => $document->document_id,
                        'verification_status' => 'Verified',
                    ]);
                    $this->assertDatabaseHas('stipend_disbursements', ['application_id' => $applicationId, 'computed_amount' => 0]);
                    $this->withSession(['user' => $this->sessionUser($adminId)])->get('/admin/student-stipends')
                        ->assertOk()->assertSee($correction['correction_note']);
                    $this->get("/trainer/documents/{$replacementId}")->assertOk();
                    $this->withSession(['user' => $this->sessionUser((int) $attendance->student_user_id)])
                        ->get("/trainer/documents/{$replacementId}")->assertRedirect();
                    $this->withSession(['user' => $this->sessionUser($adminId)]);
                }

                $decision = ['attendance_id' => $attendance->attendance_id, 'decision' => 'Verified'];
                $this->post('/admin/finance/stipend-attendance/review', $decision)
                    ->assertRedirect('/admin/student-stipends')->assertSessionHas('flash.success');
                $this->post('/admin/finance/stipend-attendance/review', $decision)->assertSessionHas('flash.error');
                $this->assertDatabaseHas('stipend_attendance_entries', [
                    'attendance_id' => $attendance->attendance_id, 'verification_status' => 'Verified',
                ]);
                $this->assertDatabaseHas('stipend_disbursements', [
                    'application_id' => $applicationId, 'verified_hours' => $shift['hours'], 'computed_amount' => $shift['amount'],
                ]);
                $this->get("/admin/finance/payment-requests/stipend/{$applicationId}")
                    ->assertOk()->assertSee($shift['amount'])->assertSee($shift['hours']);
            }

            $releasedId = (int) array_key_first($entries);
            DB::table('stipend_disbursements')->where('application_id', $releasedId)->update(['status' => 'Released']);
            $closedReference = $reference . '-closed';
            $closedFileName = "{$closedReference}.pdf";
            $this->withSession(['user' => $this->sessionUser($trainerId)])->post('/trainer/student-activity-reports', [
                'activity_name' => 'Closed stipend check',
                'activity_date' => now()->toDateString(),
                'activity_type' => 'Training',
                'evidence_reference' => $closedReference,
                'document' => UploadedFile::fake()->createWithContent($closedFileName, "%PDF-1.4\n%%EOF"),
                'entries' => $entries,
            ])->assertSessionHas('trainer_service_category', 'students')
                ->assertSessionHas('flash.error', 'A selected stipend record is closed or no longer assigned to you. Review the student list and submit again.');
            $this->assertDatabaseMissing('stipend_attendance_entries', ['evidence_reference' => $closedReference]);
            $this->assertDatabaseMissing('trainer_documents', ['original_name' => $closedFileName]);
        } finally {
            if ($storedFile && is_file($storedFile)) @unlink($storedFile);
            if ($replacementFile && is_file($replacementFile)) @unlink($replacementFile);
        }
    }

    public function test_trainer_claim_uses_only_oca_verified_dated_attendance(): void
    {
        $trainerId = (int) DB::table('users')->where('role', 'trainer')->where('status', 'active')->value('user_id');
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $this->assertGreaterThan(0, $trainerId);
        $reference = 'TEST-CONTRACT-' . uniqid();
        $evidence = 'TEST-DTR-' . uniqid();
        $engagementId = DB::table('trainer_service_engagements')->insertGetId([
            'trainer_user_id' => $trainerId,
            'contract_reference' => $reference,
            'service_mode' => 'Contract of Service',
            'service_place' => 'OCA Cultural Hall',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'training_plan' => 'Verified training and performance support.',
            'approval_reference' => 'OCA-APP-' . uniqid(),
            'status' => 'Active',
            'recorded_by' => $adminId,
        ], 'engagement_id');
        DB::table('trainer_evaluations')->insert([
            'trainer_name' => 'Test Trainer', 'trainer_user_id' => $trainerId, 'discipline' => 'Test Discipline',
            'score_experience' => 4, 'score_recognition' => 4, 'score_contributions' => 4,
            'score_skills' => 4, 'score_credentials' => 4, 'total_score' => 20,
            'recommended_level' => 'Training Specialist IV', 'recommended_salary_grade' => 22,
            'hourly_rate' => 250, 'hours_rendered' => 999, 'computed_honorarium' => 249750,
            'evaluated_by' => $adminId,
        ]);

        $this->withSession(['user' => $this->sessionUser($trainerId)])
            ->post('/trainer/service-attendance', [
                'engagement_id' => $engagementId, 'service_date' => now()->toDateString(),
                'activity' => 'RPAG rehearsal', 'hours_rendered' => 2.5, 'evidence_reference' => $evidence,
            ])->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.success');
        $attendanceId = (int) DB::table('trainer_service_attendance')->where('evidence_reference', $evidence)->value('attendance_id');
        $this->assertDatabaseHas('trainer_service_attendance', [
            'attendance_id' => $attendanceId, 'verification_status' => 'Submitted',
        ]);

        $claimPeriod = ['engagement_id' => $engagementId, 'period_start' => now()->subDay()->toDateString(), 'period_end' => now()->addDay()->toDateString()];
        $this->post('/trainer/honorarium-claims', $claimPeriod)
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.error');
        $this->assertDatabaseMissing('honorarium_claims', ['engagement_id' => $engagementId]);

        $attendanceCorrection = [
            'service_date' => now()->toDateString(), 'activity' => 'RPAG rehearsal and stage blocking', 'hours_rendered' => 2.5,
            'correction_version' => 0, 'correction_note' => 'Added the stage blocking session to the description.',
        ];
        $attendanceCorrectionUrl = "/trainer/service-records/attendance/{$attendanceId}/resubmit";
        $this->withSession(['user' => $this->sessionUser($adminId)])->post('/admin/finance/trainer-attendance', [
            'attendance_id' => $attendanceId, 'decision' => 'Returned', 'review_note' => 'Specify the session activity.',
        ])->assertSessionHas('flash.success');
        $otherTrainer = (int) DB::table('users')->where('role', 'trainer')->where('status', 'active')->where('user_id', '!=', $trainerId)->value('user_id');
        $this->assertGreaterThan(0, $otherTrainer);
        $this->withSession(['user' => $this->sessionUser($otherTrainer)])->post($attendanceCorrectionUrl, $attendanceCorrection)
            ->assertSessionHas('flash.error', 'This record is unavailable in your Service Records.');
        $this->withSession(['user' => $this->sessionUser($trainerId)])->get('/trainer/dashboard?tab=records')
            ->assertOk()->assertSee('Fix &amp; resubmit', false)->assertSee('Specify the session activity.');
        $this->post($attendanceCorrectionUrl, $attendanceCorrection)->assertSessionHas('flash.success');
        $this->post($attendanceCorrectionUrl, $attendanceCorrection)->assertSessionHas('flash.error');
        $this->assertDatabaseHas('trainer_service_attendance', [
            'attendance_id' => $attendanceId, 'evidence_reference' => $evidence,
            'verification_status' => 'Submitted', 'activity' => $attendanceCorrection['activity'],
        ]);
        $this->assertSame(1, DB::table('trainer_record_corrections')->where('record_kind', 'attendance')->where('record_id', $attendanceId)->count());
        $this->assertDatabaseHas('trainer_record_corrections', [
            'record_kind' => 'attendance', 'record_id' => $attendanceId, 'returned_by' => $adminId,
            'return_reason' => 'Specify the session activity.', 'correction_note' => $attendanceCorrection['correction_note'],
        ]);

        $this->withSession(['user' => $this->sessionUser($adminId)])
            ->post('/admin/finance/trainer-attendance', ['attendance_id' => $attendanceId, 'decision' => 'Verified'])
            ->assertRedirect('/admin/dashboard?section=trainers')->assertSessionHas('flash.success');
        $this->assertDatabaseHas('honorarium_claims', ['engagement_id' => $engagementId, 'gross_amount' => 625, 'requested_by' => $adminId]);
        $this->withSession(['user' => $this->sessionUser($trainerId)])
            ->post('/trainer/honorarium-claims', $claimPeriod)
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('flash.success');

        $claim = DB::table('honorarium_claims')->where('engagement_id', $engagementId)->first();
        $this->assertSame(1, DB::table('honorarium_claims')->where('engagement_id', $engagementId)->count());
        $this->assertNotNull($claim);
        $this->assertSame('2.50', (string) $claim->verified_hours);
        $this->assertSame('625.00', (string) $claim->gross_amount);

        $this->withSession(['user' => $this->sessionUser($adminId)]);
        $this->get("/admin/finance/payment-requests/honorarium/{$claim->claim_id}")->assertOk()->assertSee('625.00')->assertSee($evidence);
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'OCA Verified', 'reference' => 'OCA-VER-' . uniqid(),
        ])->assertSessionHas('flash.success');
        $verificationReference = DB::table('honorarium_claims')->where('claim_id', $claim->claim_id)->value('verification_reference');
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'For Payment', 'reference' => 'PAY-END-' . uniqid(),
        ])->assertSessionHas('flash.success');
        $adjustment = ['attendance_id' => $attendanceId, 'decision' => 'Returned', 'review_note' => 'The signed record shows three hours.'];
        $this->post('/admin/finance/trainer-attendance', $adjustment)->assertSessionHas('flash.error');
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'Returned', 'review_note' => 'Clarify the payment request.',
        ])->assertSessionHas('flash.success');
        $this->post('/admin/finance/trainer-attendance', $adjustment)->assertSessionHas('flash.success');
        $this->assertDatabaseHas('honorarium_claims', ['claim_id' => $claim->claim_id, 'status' => 'Returned', 'verified_hours' => 0]);
        $attendanceCorrection['correction_version'] = DB::table('trainer_record_corrections')->where('record_kind', 'attendance')->where('record_id', $attendanceId)->value('id');
        $attendanceCorrection['hours_rendered'] = 3;
        $this->withSession(['user' => $this->sessionUser($trainerId)])->post($attendanceCorrectionUrl, $attendanceCorrection)
            ->assertSessionHas('flash.success');
        $this->withSession(['user' => $this->sessionUser($adminId)])->post('/admin/finance/trainer-attendance', [
            'attendance_id' => $attendanceId, 'decision' => 'Verified',
        ])->assertSessionHas('flash.success');
        $this->withSession(['user' => $this->sessionUser($trainerId)])->get('/trainer/dashboard?tab=records')
            ->assertOk()->assertSee('Resubmit payment request')->assertSee('Clarify the payment request.');
        $this->post("/trainer/service-records/claims/{$claim->claim_id}/resubmit", [
            'correction_version' => 0, 'correction_note' => 'Confirmed the three verified hours for the original period.', 'gross_amount' => 999,
        ])->assertSessionHas('flash.success');
        $this->assertDatabaseHas('honorarium_claims', [
            'claim_id' => $claim->claim_id, 'request_reference' => $claim->request_reference,
            'status' => 'Submitted', 'gross_amount' => 750, 'verification_reference' => null, 'payment_reference' => null,
        ]);
        $this->withSession(['user' => $this->sessionUser($adminId)])->get('/admin/dashboard?section=trainers')
            ->assertOk()->assertSee($attendanceCorrection['correction_note'])->assertSee('Confirmed the three verified hours for the original period.');
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'OCA Verified', 'reference' => $verificationReference,
        ])->assertSessionHas('flash.success');
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'For Payment', 'reference' => 'PAY-END-' . uniqid(),
        ])->assertSessionHas('flash.success');
        $this->post('/admin/finance/honorarium-claims', [
            'claim_id' => $claim->claim_id, 'next_status' => 'Paid', 'reference' => 'PAY-' . uniqid(),
            'payment_date' => now()->toDateString(),
        ])->assertSessionHas('flash.success');
        $paid = DB::table('honorarium_claims')->where('claim_id', $claim->claim_id)->first();
        $this->assertSame('Paid', $paid->status);
        $this->assertSame($verificationReference, $paid->verification_reference);
        $this->assertNotNull($paid->payment_reference);
        $this->assertSame(now()->toDateString(), (string) $paid->payment_date);
    }

    public function test_returned_seasonal_document_can_be_replaced_without_overwriting_the_audit_copy(): void
    {
        $trainers = DB::table('users')->where('role', 'trainer')->where('status', 'active')->orderBy('user_id')->limit(2)->pluck('user_id');
        $this->assertCount(2, $trainers);
        [$trainerId, $otherTrainer] = $trainers->all();
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $reference = uniqid('seasonal-');
        $upload = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% {$name}\n%%EOF");
        $storedPaths = [];

        try {
            $this->withSession(['user' => $this->sessionUser($trainerId)])->post('/trainer/documents', [
                'document_type' => 'Training Plan', 'period_label' => $reference, 'document' => $upload('plan.pdf'),
            ])->assertSessionHas('flash.success');
            $document = DB::table('trainer_documents')->where('period_label', $reference)->first();
            $storedPaths[] = $document->storage_path;
            $documentId = $document->document_id;
            $return = ['document_id' => $documentId, 'decision' => 'Returned', 'review_note' => 'Attach the signed plan.'];
            $this->withSession(['user' => $this->sessionUser($adminId)])->post('/admin/finance/trainer-documents', $return)
                ->assertSessionHas('flash.success');

            $correctionUrl = "/trainer/service-records/documents/{$documentId}/resubmit";
            $viewUrl = "/trainer/documents/{$documentId}";
            $correction = ['correction_note' => 'Attached the signed plan.', 'period_label' => $reference, 'correction_version' => 0];
            $this->withSession(['user' => $this->sessionUser($trainerId)])->get('/trainer/dashboard?tab=records')
                ->assertOk()->assertSee('Replace trainer document')->assertSee($return['review_note']);
            $this->post($correctionUrl, $correction + ['document' => UploadedFile::fake()->createWithContent('bad.pdf', 'invalid')])
                ->assertSessionHas('flash.error')->assertSessionHas('trainer_correction_record', "documents-{$documentId}")
                ->assertSessionHasInput('correction_note', $correction['correction_note']);
            $this->assertDatabaseHas('trainer_documents', ['document_id' => $documentId, 'verification_status' => 'Returned', 'storage_path' => $document->storage_path]);
            $this->post($correctionUrl, $correction + ['document' => $upload('signed-plan.pdf')])->assertSessionHas('flash.success');

            $replacement = DB::table('trainer_documents')->where('document_id', $documentId)->first();
            $storedPaths[] = $replacement->storage_path;
            $this->assertNotSame($document->storage_path, $replacement->storage_path);
            $this->assertFileExists(resolve_artemis_document_path($document->storage_path));
            $this->assertSame('Submitted', $replacement->verification_status);
            $this->assertSame('signed-plan.pdf', $replacement->original_name);
            $fileResponse = $this->get($viewUrl)->assertOk();
            $this->assertStringContainsString('private', $fileResponse->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', $fileResponse->headers->get('Cache-Control'));
            $this->withSession(['user' => $this->sessionUser($otherTrainer)])->get($viewUrl)->assertForbidden();

            $this->withSession(['user' => $this->sessionUser($adminId)])->get('/admin/dashboard?section=trainers')
                ->assertOk()->assertSee($correction['correction_note']);
            $this->get($viewUrl)->assertOk();
            $this->post('/admin/finance/trainer-documents', $return)->assertSessionHas('flash.success');
            $this->withSession(['user' => $this->sessionUser($trainerId)])
                ->post($correctionUrl, $correction + ['document' => $upload('stale-plan.pdf')])
                ->assertSessionHas('flash.error', 'This record changed after you opened it. Review the latest return note before resubmitting.');
            $revision = DB::table('trainer_record_corrections')->where('record_kind', 'documents')->where('record_id', $documentId)->value('id');
            $correction['correction_version'] = $revision;
            $this->post($correctionUrl, $correction + ['document' => $upload('final-plan.pdf')])->assertSessionHas('flash.success');
            $storedPaths[] = DB::table('trainer_documents')->where('document_id', $documentId)->value('storage_path');
            $this->withSession(['user' => $this->sessionUser($adminId)])->post('/admin/finance/trainer-documents', [
                'document_id' => $documentId, 'decision' => 'Verified',
            ])->assertSessionHas('flash.success');
            $this->assertDatabaseHas('trainer_documents', ['document_id' => $documentId, 'verification_status' => 'Verified', 'original_name' => 'final-plan.pdf']);
            $this->assertSame(2, DB::table('trainer_record_corrections')->where('record_kind', 'documents')->where('record_id', $documentId)->count());
        } finally {
            foreach ($storedPaths as $path) {
                if ($file = resolve_artemis_document_path($path)) unlink($file);
            }
        }
    }

    public function test_oca_can_review_pending_trainer_attendance_beyond_the_first_page(): void
    {
        $studentId = (int) DB::table('users')->where('role', 'student')->where('status', 'active')->value('user_id');
        $trainerId = (int) DB::table('users')->where('role', 'trainer')->where('status', 'active')->value('user_id');
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $typeId = (int) DB::table('application_types')->where('code', 'stipend')->value('type_id');
        $code = 'APP-' . now()->year . '-' . random_int(100000, 999999);
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => $code, 'user_id' => $studentId, 'type_id' => $typeId,
            'status' => 'Evaluation', 'current_stage' => 2,
        ], 'application_id');
        $oldestReference = $code . '-oldest';
        $attendanceId = DB::table('stipend_attendance_entries')->insertGetId([
            'application_id' => $applicationId, 'student_user_id' => $studentId, 'trainer_user_id' => $trainerId,
            'activity_date' => now()->toDateString(), 'activity_type' => 'Training', 'hours_rendered' => 2.5,
            'evidence_reference' => $oldestReference, 'verification_status' => 'Submitted',
            'recorded_by' => $trainerId, 'updated_at' => '2037-01-01 00:00:00',
        ], 'attendance_id');
        DB::table('stipend_attendance_entries')->insert(array_map(fn ($index) => [
            'application_id' => $applicationId, 'student_user_id' => $studentId, 'trainer_user_id' => $trainerId,
            'activity_date' => now()->toDateString(), 'activity_type' => 'Training', 'hours_rendered' => 1,
            'evidence_reference' => $code . '-' . $index, 'verification_status' => 'Submitted',
            'recorded_by' => $trainerId, 'updated_at' => '2037-01-02 00:00:00',
        ], range(1, 30)));

        $this->withSession(['user' => $this->sessionUser($adminId)])
            ->get('/admin/student-stipends')->assertOk()
            ->assertSee('aria-label="Trainer attendance queue pages"', false)->assertDontSee($oldestReference);
        $this->get('/admin/student-stipends?stipend_attendance_page=2')
            ->assertOk()->assertSee($oldestReference);
        $this->post('/admin/finance/stipend-attendance/review', ['attendance_id' => $attendanceId, 'decision' => 'Verified'])
            ->assertSessionHas('flash.success');
        $this->assertDatabaseHas('stipend_attendance_entries', [
            'attendance_id' => $attendanceId, 'verification_status' => 'Verified', 'verified_by' => $adminId,
        ]);
        $this->assertDatabaseHas('stipend_disbursements', ['application_id' => $applicationId, 'computed_amount' => 150]);
    }

    public function test_oca_can_start_a_stipend_intake_and_attach_the_required_evidence(): void
    {
        $student = DB::table('users')->where('role', 'student')->where('status', 'active')->first();
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $typeId = (int) DB::table('application_types')->where('code', 'stipend')->value('type_id');

        // Close any existing open fixture application for this student within the test transaction.
        DB::table('applications')->where('user_id', $student->user_id)->where('type_id', $typeId)
            ->whereIn('status', ['Pending', 'Under Review', 'Evaluation', 'Incomplete'])->update(['status' => 'Rejected']);

        $intake = '/admin/finance/stipend-intake';
        $this->withSession(['user' => $this->sessionUser((int) $student->user_id)])
            ->post($intake, ['student_number' => $student->id_number])->assertRedirect();
        $this->withSession(['user' => $this->sessionUser($adminId)])
            ->post($intake, ['student_number' => $student->id_number])
            ->assertRedirect('/admin/student-stipends')->assertSessionHas('flash.success');

        $application = DB::table('applications')->where('user_id', $student->user_id)
            ->where('type_id', $typeId)->where('status', 'Incomplete')->first();
        $this->assertNotNull($application);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $application->application_id, 'changed_by' => $adminId,
            'event_code' => 'stipend_oca_intake', 'status' => 'Incomplete',
        ]);
        $this->assertDatabaseMissing('stipend_disbursements', ['application_id' => $application->application_id]);
        $this->post($intake, ['student_number' => $student->id_number])->assertSessionHas('flash.error');
        $this->get('/admin/student-stipends')->assertOk()
            ->assertSee($application->application_code)->assertSee('Awaiting documents');

        $this->post('/admin/finance/stipend-attendance', [
            'application_id' => $application->application_id, 'activity_date' => today()->toDateString(),
            'activity_type' => 'Training', 'hours_whole' => 1, 'minutes_rendered' => 0,
            'evidence_reference' => 'TEST-DTR',
        ])->assertSessionHas('flash.error');
        $this->assertDatabaseMissing('stipend_attendance_entries', ['application_id' => $application->application_id]);

        $required = missing_required_application_documents('stipend', []);
        try {
            foreach ($required as $index => $label) {
                $this->post($intake.'/evidence', [
                    'application_id' => $application->application_id, 'document_type' => $label,
                    'documents' => [UploadedFile::fake()->createWithContent('test.pdf', "%PDF-1.4\n% ".$label."\n%%EOF")],
                ])->assertRedirect('/admin/student-stipends')->assertSessionHas('flash.success');
                $this->assertDatabaseHas('applications', [
                    'application_id' => $application->application_id,
                    'status' => $index === count($required) - 1 ? 'Pending' : 'Incomplete',
                ]);
            }
            $this->assertDatabaseMissing('stipend_disbursements', ['application_id' => $application->application_id]);
            $this->assertDatabaseMissing('benefit_records', ['application_id' => $application->application_id]);
        } finally {
            $files = DB::table('application_documents')->where('application_id', $application->application_id)->pluck('file_path');
            foreach ($files as $path) {
                $stored = resolve_artemis_document_path($path);
                if ($stored) {
                    unlink($stored);
                }
            }
        }
    }

    public function test_stipend_approval_uses_verified_attendance_instead_of_claimed_hours(): void
    {
        $studentId = (int) DB::table('users')->where('role', 'student')->where('status', 'active')->value('user_id');
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $typeId = (int) DB::table('application_types')->where('code', 'stipend')->value('type_id');
        $code = 'APP-' . now()->format('Y') . '-' . random_int(100000, 999999);
        $academicYear = now()->month >= 6 ? now()->year . '-' . (now()->year + 1) : (now()->year - 1) . '-' . now()->year;
        DB::table('benefit_records')->where('user_id', $studentId)->where('benefit_type', 'Stipend')
            ->where('academic_year', $academicYear)->where('status', 'Active')->delete();
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => $code, 'user_id' => $studentId, 'type_id' => $typeId,
            'status' => 'Evaluation', 'current_stage' => 4, 'hours_claimed' => 999,
        ], 'application_id');
        $decision = [
            'application_id' => $applicationId, 'action' => 'approve',
            'remarks' => 'OCA verified the service evidence and stipend basis.',
            'decision_reference' => 'OCA-DEC-' . uniqid(), 'decision_date' => now()->toDateString(),
        ];

        $this->withSession(['user' => $this->sessionUser($adminId)])
            ->postJson('/admin/applications/review', $decision)
            ->assertUnprocessable()
            ->assertJsonFragment(['error' => 'Verify attendance hours and record the evaluation-committee and authority references in Student Stipends before approving the stipend.']);

        $this->post('/admin/finance/stipend-attendance', [
            'application_id' => $applicationId, 'activity_date' => now()->toDateString(),
            'activity_type' => 'Training', 'hours_whole' => 2, 'minutes_rendered' => 30,
            'evidence_reference' => 'STIPEND-DTR-' . uniqid(),
        ])->assertSessionHas('flash.success');
        $feedback = $this->post('/admin/finance/stipend-disbursements', [
            'application_id' => $applicationId, 'next_status' => 'OCA Verified',
        ])->assertRedirect('/admin/student-stipends');
        $page = $this->get($feedback->headers->get('Location'))->assertOk()->getContent();
        $document = new \DOMDocument();
        $document->loadHTML($page, LIBXML_NOERROR | LIBXML_NOWARNING);
        $alerts = (new \DOMXPath($document))->query('//*[@data-section="finance"]//*[@role="alert"]');
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('OCA decision reference', $alerts->item(0)->textContent);
        $this->assertDatabaseHas('stipend_disbursements', ['application_id' => $applicationId, 'status' => 'Evidence Review']);

        $this->post('/admin/finance/stipend-disbursements', [
            'application_id' => $applicationId, 'next_status' => 'OCA Verified',
            'committee_reference' => 'COMMITTEE-' . uniqid(), 'authority_reference' => 'AUTH-' . uniqid(),
        ])->assertSessionHas('flash.success');

        $release = ['application_id' => $applicationId, 'next_status' => 'For Release'];
        $releaseError = 'Approve the stipend application before moving the payment to release.';
        $this->post('/admin/finance/stipend-disbursements', $release)->assertSessionHas('flash.error', $releaseError);
        $this->assertDatabaseHas('stipend_disbursements', ['application_id' => $applicationId, 'status' => 'OCA Verified']);

        // A record advanced under the previous workflow still requires application approval.
        DB::table('stipend_disbursements')->where('application_id', $applicationId)->update(['status' => 'For Release']);
        $payment = ['application_id' => $applicationId, 'next_status' => 'Released', 'payment_reference' => 'PAY-'.uniqid(), 'payment_date' => now()->toDateString()];
        $this->post('/admin/finance/stipend-disbursements', $payment)->assertSessionHas('flash.error', $releaseError);
        DB::table('stipend_disbursements')->where('application_id', $applicationId)->update(['status' => 'OCA Verified']);

        $this->postJson('/admin/applications/review', $decision)->assertOk();

        $this->assertDatabaseHas('stipend_disbursements', [
            'application_id' => $applicationId, 'verified_hours' => 2.5, 'computed_amount' => 150,
        ]);
        $this->assertDatabaseHas('benefit_records', [
            'application_id' => $applicationId, 'benefit_type' => 'Stipend', 'amount' => 150,
        ]);

        $this->post('/admin/finance/stipend-disbursements', $release)->assertSessionHas('flash.success');
        $this->get('/admin/student-stipends')->assertOk()
            ->assertSee('Preview completed payment')
            ->assertSee('Transaction history preview')
            ->assertSee('Demo only. This preview does not save a payment.');
        $this->assertDatabaseHas('stipend_disbursements', [
            'application_id' => $applicationId, 'status' => 'For Release',
            'payment_reference' => null, 'payment_date' => null,
        ]);
        $lateAttendance = [
            'application_id' => $applicationId, 'student_user_id' => $studentId,
            'activity_date' => now()->toDateString(), 'activity_type' => 'Training', 'hours_rendered' => 1,
            'evidence_reference' => 'LATE-DTR-'.uniqid(), 'verification_status' => 'Submitted', 'recorded_by' => $adminId,
        ];
        $attendanceId = DB::table('stipend_attendance_entries')->insertGetId($lateAttendance, 'attendance_id');
        $verify = ['attendance_id' => $attendanceId, 'decision' => 'Verified'];
        $this->post('/admin/finance/stipend-attendance/review', $verify)->assertSessionHas('flash.success');
        $this->assertDatabaseHas('stipend_disbursements', [
            'application_id' => $applicationId, 'status' => 'Evidence Review', 'verified_hours' => 3.5,
            'computed_amount' => 210, 'committee_reference' => null, 'authority_reference' => null, 'verified_at' => null,
        ]);
        $this->post('/admin/finance/stipend-disbursements', $payment)->assertSessionHas('flash.error');
        $this->post('/admin/finance/stipend-disbursements', [
            'application_id' => $applicationId, 'next_status' => 'OCA Verified',
            'committee_reference' => 'REVISED-COMMITTEE', 'authority_reference' => 'REVISED-AUTHORITY',
        ])->assertSessionHas('flash.success');
        $this->post('/admin/finance/stipend-disbursements', $release)->assertSessionHas('flash.success');
        $this->post('/admin/finance/stipend-disbursements', $payment)->assertSessionHas('flash.success');

        $lateAttendance['evidence_reference'] = 'POST-RELEASE-'.uniqid();
        $afterRelease = DB::table('stipend_attendance_entries')->insertGetId($lateAttendance, 'attendance_id');
        $this->post('/admin/finance/stipend-attendance/review', ['attendance_id' => $afterRelease, 'decision' => 'Verified'])
            ->assertSessionHas('flash.error', 'A released stipend cannot accept additional payable hours.');
        $this->post('/admin/finance/stipend-attendance', array_merge($lateAttendance, ['evidence_reference' => 'DIRECT-'.uniqid()]))
            ->assertSessionHas('flash.error', 'A released stipend cannot accept additional payable hours.');
        $this->assertDatabaseHas('stipend_attendance_entries', ['attendance_id' => $afterRelease, 'verification_status' => 'Submitted']);
        $this->assertDatabaseHas('stipend_disbursements', [
            'application_id' => $applicationId, 'status' => 'Released', 'verified_hours' => 3.5, 'computed_amount' => 210,
            'payment_reference' => $payment['payment_reference'],
        ]);
        $this->assertDatabaseHas('benefit_records', ['application_id' => $applicationId, 'amount' => 210]);
    }

    public function test_oca_releases_excuse_letter_and_adviser_only_acknowledges_receipt(): void
    {
        $studentIds = DB::table('users')->where('role', 'student')->where('status', 'active')->orderBy('user_id')->limit(2)->pluck('user_id');
        $studentId = (int) $studentIds->first();
        $otherStudentId = (int) $studentIds->last();
        $adminId = (int) DB::table('users')->where('role', 'admin')->where('status', 'active')->value('user_id');
        $eventId = DB::table('events')->insertGetId([
            'title' => 'Official Test Performance ' . uniqid(), 'event_type' => 'Performance',
            'event_date' => now()->addDays(10)->toDateString(), 'event_time' => '09:00:00',
            'location' => 'OCA Cultural Hall', 'audience' => 'Student Artists', 'status' => 'Upcoming',
            'created_by' => $adminId,
        ], 'event_id');
        DB::table('event_attendance')->insert([
            'event_id' => $eventId, 'user_id' => $studentId, 'status' => 'Registered',
        ]);
        $classDetails = 'ARTAPP 101 - Section ' . random_int(100, 999);

        $this->withSession(['user' => $this->sessionUser($studentId)])
            ->post('/academic/excuse-requests', [
                'event_id' => $eventId, 'class_details' => $classDetails,
                'student_note' => 'Official participation conflicts with the scheduled class.',
            ])->assertRedirect('/student/dashboard?tab=support')->assertSessionHas('flash.success');
        $record = DB::table('excuse_letter_requests')->where('event_id', $eventId)->where('student_user_id', $studentId)->first();
        $this->assertNotNull($record);

        $this->withSession(['user' => $this->sessionUser($adminId)])
            ->post('/admin/academic/excuse-requests', ['request_id' => $record->request_id, 'decision' => 'OCA Review'])
            ->assertSessionHas('flash.success');
        $this->post('/admin/academic/excuse-requests', ['request_id' => $record->request_id, 'decision' => 'Approved'])
            ->assertSessionHas('flash.error');
        $this->assertDatabaseHas('excuse_letter_requests', ['request_id' => $record->request_id, 'status' => 'OCA Review']);

        $this->post('/admin/academic/excuse-requests', [
            'request_id' => $record->request_id, 'decision' => 'Approved',
            'communication_reference' => 'OCA-COM-' . uniqid(),
            'catchup_plan' => 'Student coordinates missed work with the faculty member after the official event.',
            'oca_note' => 'Required references verified.',
        ])->assertSessionHas('flash.success');
        $url = route('academic.excuse.show', ['requestId' => $record->request_id], false);
        $this->withSession(['user' => $this->sessionUser($studentId)])->get($url)->assertOk()->assertSee('Print / Save PDF');
        if ($otherStudentId !== $studentId) {
            $this->withSession(['user' => $this->sessionUser($otherStudentId)])->get($url)->assertForbidden();
        }
        $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk()->assertSee('OCA decision record')->assertSee('Print / Save PDF');
        config(['mail.default'=>'array']);
        $transport = app('mailer')->getSymfonyTransport();
        $this->post('/admin/academic/excuse-requests/forward', [
            'request_id'=>$record->request_id, 'adviser_email'=>'adviser@example.test',
        ])->assertSessionHas('flash.success');
        $message = $transport->messages()->last()->getOriginalMessage();
        $this->assertSame('adviser@example.test', $message->getTo()[0]->getAddress());
        preg_match('~/adviser/letter/[a-f0-9]{64}~', $message->getTextBody(), $match);
        $this->assertNotEmpty($match);
        $this->flushSession();
        $receiptLink = $match[0];
        $this->get($receiptLink)->assertOk()->assertSee($classDetails)->assertSee('Acknowledge receipt')
            ->assertDontSee('Approve class excuse');
        $this->post($receiptLink)->assertRedirect();
        $this->post($receiptLink)->assertRedirect();
        $this->get($receiptLink)->assertOk()->assertSee('Receipt acknowledged');

        $updated = DB::table('excuse_letter_requests')->where('request_id', $record->request_id)->first();
        $this->assertSame('Approved', $updated->status);
        $this->assertNotNull($updated->acknowledged_at);
        $this->assertNull($updated->adviser_decision);
        $this->assertSame(0, DB::table('excuse_letter_adviser_reviews')->where('request_id', $record->request_id)->count());
        $this->assertDatabaseHas('academic_accommodations', [
            'accommodation_id' => $updated->accommodation_id,
            'excuse_status' => 'Acknowledged',
            'chancellor_reference' => '',
            'dean_transmittal_reference' => '',
        ]);
        $this->get('/adviser/letter/'.str_repeat('0',64))->assertNotFound();
    }

    public function test_policy_registry_exposes_supported_work_instructions_and_controlled_gap(): void
    {
        $registry = artemis_policy_registry();
        $codes = array_column($registry, 'code');
        foreach (['WI-OCA-02', 'WI-OCA-03', 'WI-OCA-04', 'WI-OCA-05', 'WI-OCA-06', 'WI-OCA-09', 'WI-OCA-10'] as $code) {
            $this->assertContains($code, $codes);
        }
        $audition = current(array_filter($registry, static fn (array $entry): bool => $entry['code'] === 'WI-OCA-03'));
        $this->assertStringContainsString('FO-OCA-02', $audition['gap']);
        $this->assertStringContainsString('none are invented', artemis_official_talent_policy()['pending']);
    }

    /** @return array<string, mixed> */
    private function sessionUser(int $userId): array
    {
        $user = (array) DB::table('users')->where('user_id', $userId)->first();
        return [
            'user_id' => (int) $user['user_id'], 'role' => $user['role'], 'id_number' => $user['id_number'],
            'email' => $user['email'], 'first_name' => $user['first_name'], 'last_name' => $user['last_name'],
            'course' => $user['course'], 'college' => $user['college'] ?? null,
        ];
    }
}
