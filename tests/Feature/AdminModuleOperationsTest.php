<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminModuleOperationsTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAdmin(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123'])
            ->assertRedirect('/admin/dashboard');
    }

    public function test_admin_dashboard_exposes_all_requested_operational_sections_and_all_qeo_objectives(): void
    {
        $this->loginAdmin();
        $response = $this->get('/admin/dashboard')->assertOk();
        foreach (['Applications','Audition Calls','Trainer Evaluation','Talent Match','Compliance','QEO KPI','Reports & Analytics','Events Management','Announcements','Partnerships','Equipment & Materials','Academic Support','System Settings'] as $label) {
            $response->assertSeeText($label);
        }
        foreach (range(1, 13) as $objective) {
            $response->assertSee('QEO Obj. ' . $objective);
        }
    }

    public function test_new_completed_event_preserves_its_competition_result(): void
    {
        $this->loginAdmin();
        $response = $this->postJson('/admin/events/save', [
            'action' => 'save', 'title' => 'Regional Culture Competition', 'event_type' => 'Competition',
            'date' => date('Y-m-d'), 'location' => 'ARASOF-Nasugbu', 'attendees' => 12,
            'status' => 'Completed', 'competition_result' => 'Second place in the dance category',
        ])->assertOk();

        $this->assertDatabaseHas('events', [
            'event_id' => $response->json('event_id'),
            'competition_result' => 'Second place in the dance category',
        ]);
    }

    public function test_oca_can_record_a_borrower_and_return_without_losing_the_history(): void
    {
        $this->loginAdmin();
        $this->get('/admin/dashboard')->assertOk()->assertSeeText('Inventory and accountability')
            ->assertSeeText('Borrowing history');

        $asset = [
            'action' => 'save',
            'item_name' => 'Checkout workflow equipment',
            'category' => 'Music',
            'condition_status' => 'Good',
        ];
        $this->postJson('/admin/equipment', $asset + ['property_number' => str_repeat('P', 101)])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('equipment_items', ['item_name' => $asset['item_name']]);
        $property = 'QA-EQ-' . bin2hex(random_bytes(4));
        $equipmentId = $this->postJson('/admin/equipment', $asset + ['property_number' => $property])
            ->assertOk()->json('equipment_id');
        $this->assertDatabaseHas('equipment_items', ['equipment_id' => $equipmentId, 'property_number' => $property]);
        $checkout = [
            'equipment_id' => $equipmentId,
            'borrower_name' => 'Checkout workflow borrower',
            'borrower_group' => 'Music group',
            'purpose' => 'Rehearsal',
            'due_date' => now()->addDay()->toDateString(),
        ];
        $loanId = $this->postJson('/admin/equipment-loans', $checkout)->assertCreated()->json('loan_id');
        $this->postJson('/admin/equipment-loans', $checkout)->assertConflict();
        $this->get('/admin/dashboard')->assertOk()->assertSeeText($checkout['borrower_name']);

        $share = [
            'action' => 'save', 'equipment_id' => $equipmentId, 'from_campus' => 'ARASOF-Nasugbu',
            'to_campus' => 'Pablo Borbon', 'purpose' => 'Rehearsal', 'request_reference' => 'Workflow reference',
            'requested_start_date' => now()->toDateString(), 'requested_end_date' => $checkout['due_date'],
            'condition_on_release' => 'Good',
        ];
        $shareId = $this->postJson('/admin/resource-sharing', $share + ['status' => 'Requested'])->assertOk()->json('share_id');
        $approval = $share + ['share_id' => $shareId, 'status' => 'Approved'];
        $this->postJson('/admin/resource-sharing', $approval)->assertConflict();

        $returnUrl = "/admin/equipment-loans/{$loanId}/return";
        $this->postJson($returnUrl, ['return_condition' => 'Lost'])->assertUnprocessable();
        $this->postJson($returnUrl, ['return_condition' => 'Good', 'return_notes' => 'Inspected on return'])->assertOk();
        $this->postJson($returnUrl, ['return_condition' => 'Damaged'])->assertConflict();
        $nextLoanId = $this->postJson('/admin/equipment-loans', [
            'borrower_name' => 'Next borrower after return',
        ] + $checkout)->assertCreated()->json('loan_id');
        $this->postJson("/admin/equipment-loans/{$nextLoanId}/return", ['return_condition' => 'Good'])->assertOk();
        $this->postJson('/admin/resource-sharing', $approval)->assertOk();
        $this->postJson('/admin/equipment-loans', $checkout)->assertConflict();
        $this->postJson('/admin/equipment', ['action' => 'delete', 'equipment_id' => $equipmentId])->assertConflict();

        $loan = DB::table('equipment_loans')->where('loan_id', $loanId)->first();
        $this->assertNotNull($loan->returned_at);
        $this->assertSame((int) $loan->released_by, (int) $loan->received_by);
        $this->assertSame('Inspected on return', $loan->return_notes);
        $this->get('/admin/dashboard')->assertOk()->assertSeeText('Inspected on return');
    }

    public function test_completed_competition_requires_an_outcome_reference(): void
    {
        $this->loginAdmin();

        $this->postJson('/admin/events/save', [
            'action' => 'save', 'title' => 'Competition Missing Outcome', 'event_type' => 'Competition',
            'date' => date('Y-m-d'), 'location' => 'ARASOF-Nasugbu', 'attendees' => 12,
            'status' => 'Completed', 'competition_result' => '',
        ])->assertUnprocessable();

        $this->assertDatabaseMissing('events', ['title' => 'Competition Missing Outcome']);
    }

    public function test_event_status_changes_follow_the_controlled_lifecycle(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $eventId = DB::table('events')->insertGetId([
            'title' => 'Lifecycle Guard Event', 'event_type' => 'Workshop',
            'event_date' => now()->addWeek()->toDateString(), 'status' => 'Upcoming',
            'created_by' => $adminId,
        ], 'event_id');

        $payload = [
            'action' => 'save', 'event_id' => $eventId, 'title' => 'Lifecycle Guard Event',
            'event_type' => 'Workshop', 'date' => now()->addWeek()->toDateString(),
            'location' => 'OCA Hall', 'attendees' => 20,
        ];

        $this->postJson('/admin/events/save', $payload + ['status' => 'Planning'])
            ->assertStatus(409)
            ->assertJsonFragment(['error' => 'That status change is outside the controlled event lifecycle. Move events from Planning to Upcoming, then Ongoing, and finally Completed; cancellation is available before completion.']);
        $this->postJson('/admin/events/save', $payload + ['status' => 'Ongoing'])->assertOk();
        $this->postJson('/admin/events/save', $payload + ['status' => 'Completed'])->assertOk();
        $this->postJson('/admin/events/save', $payload + ['status' => 'Upcoming'])->assertStatus(409);

        $this->assertDatabaseHas('events', ['event_id' => $eventId, 'status' => 'Completed']);
    }

    public function test_event_history_cannot_be_deleted_and_cancelled_rsvp_cannot_be_finalized(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $studentId = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $eventId = DB::table('events')->insertGetId([
            'title' => 'Preserved Attendance Event', 'event_type' => 'Orientation',
            'event_date' => now()->addWeek()->toDateString(), 'status' => 'Upcoming',
            'created_by' => $adminId,
        ], 'event_id');
        $attendanceId = DB::table('event_attendance')->insertGetId([
            'event_id' => $eventId, 'user_id' => $studentId, 'status' => 'Cancelled',
            'registered_at' => now()->subDay(),
        ], 'attendance_id');

        $this->postJson('/admin/events/save', ['action' => 'delete', 'event_id' => $eventId])
            ->assertStatus(409);
        $this->assertDatabaseHas('events', ['event_id' => $eventId]);

        $this->postJson('/admin/events/attendance', [
            'attendance_id' => $attendanceId, 'status' => 'Attended',
        ])->assertStatus(409);
        $this->assertDatabaseHas('event_attendance', [
            'attendance_id' => $attendanceId, 'status' => 'Cancelled',
        ]);

        DB::table('event_attendance')->where('attendance_id', $attendanceId)->update(['status' => 'Registered']);
        DB::table('events')->where('event_id', $eventId)->update(['status' => 'Planning']);
        $this->postJson('/admin/events/attendance', [
            'attendance_id' => $attendanceId, 'status' => 'Absent',
        ])->assertStatus(409);
        $this->assertDatabaseHas('event_attendance', [
            'attendance_id' => $attendanceId, 'status' => 'Registered',
        ]);
    }

    public function test_students_can_only_register_for_upcoming_events_and_cannot_cancel_final_attendance(): void
    {
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $studentId = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $eventId = DB::table('events')->insertGetId([
            'title' => 'RSVP State Guard Event', 'event_type' => 'Orientation',
            'event_date' => now()->addWeek()->toDateString(), 'status' => 'Planning',
            'created_by' => $adminId,
        ], 'event_id');

        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        // Planning events are unpublished, so the public endpoint must not
        // reveal them. A visible but closed event uses the separate 409 guard.
        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'register'])
            ->assertNotFound()->assertJsonFragment(['error' => 'Event not found.']);
        $this->assertDatabaseMissing('event_attendance', ['event_id' => $eventId, 'user_id' => $studentId]);

        DB::table('events')->where('event_id', $eventId)->update(['status' => 'Ongoing']);
        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'register'])
            ->assertStatus(409)->assertJsonFragment(['error' => 'RSVP is available only while the event is Upcoming.']);
        $this->assertDatabaseMissing('event_attendance', ['event_id' => $eventId, 'user_id' => $studentId]);

        DB::table('events')->where('event_id', $eventId)->update(['status' => 'Upcoming']);
        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'register'])->assertOk();
        DB::table('event_attendance')->where('event_id', $eventId)->where('user_id', $studentId)
            ->update(['status' => 'Attended', 'marked_at' => now()]);

        $this->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'cancel'])
            ->assertStatus(409);
        $this->assertDatabaseHas('event_attendance', [
            'event_id' => $eventId, 'user_id' => $studentId, 'status' => 'Attended',
        ]);
    }

    public function test_urgent_trainer_announcement_is_saved_and_not_exposed_to_students(): void
    {
        $this->loginAdmin();
        $title = 'Trainer Coordination Notice';
        $this->postJson('/admin/announcements', [
            'action' => 'save', 'title' => $title, 'content' => 'Coordination details',
            'type' => 'General', 'audience' => 'Trainers', 'is_urgent' => true,
        ])->assertOk();
        $this->assertDatabaseHas('announcements', ['title' => $title, 'audience' => 'Trainers', 'is_urgent' => 1]);

        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/student/dashboard')->assertOk()->assertDontSee($title);
        $this->get('/logout');
        $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);
        $this->get('/trainer/dashboard')->assertOk()->assertSeeText($title);
    }

    public function test_qeo_evidence_requires_oca_verification_before_it_updates_objective_nine(): void
    {
        $this->loginAdmin();
        $this->postJson('/admin/qeo-measurements', [
            'objective_number' => 9, 'measurement_date' => date('Y-m-d'), 'numerator' => 3,
            'denominator' => 2, 'evidence_reference' => 'Competition result summary',
        ])->assertUnprocessable();

        $id = $this->postJson('/admin/qeo-measurements', [
            'objective_number' => 9, 'measurement_date' => date('Y-m-d'), 'numerator' => 3,
            'denominator' => 4, 'evidence_reference' => 'Competition result summary',
        ])->assertOk()->assertJsonPath('verification_status', 'Pending')->json('measurement_id');

        $metric = compute_qeo_kpis(getDB())['metrics']['winning_categories'];
        $this->assertFalse($metric['hasEvidence']);
        $this->assertNull($metric['actual']);

        $verifyUrl = "/admin/qeo-measurements/{$id}/verify";
        $student = (array) DB::table('users')->where('role', 'student')->where('status', 'active')->first(['user_id', 'role']);
        $this->withSession(['user' => $student])->postJson($verifyUrl)->assertRedirect('/student/dashboard');
        $this->assertDatabaseHas('qeo_measurements', ['measurement_id' => $id, 'verification_status' => 'Pending', 'verified_by' => null]);

        $this->loginAdmin();
        $this->postJson($verifyUrl)->assertOk()->assertJsonPath('verification_status', 'Verified');
        $this->postJson($verifyUrl)->assertConflict();
        $this->assertDatabaseHas('qeo_measurements', [
            'measurement_id' => $id, 'verification_status' => 'Verified', 'verified_by' => session('user.user_id'),
        ]);

        $metric = compute_qeo_kpis(getDB())['metrics']['winning_categories'];
        $this->assertTrue($metric['hasEvidence']);
        $this->assertSame(75.0, $metric['actual']);
        $this->assertSame('On/Ahead of Target', $metric['status']);
    }

    private function recordAndVerifyQeoEvidence(array $evidence): void
    {
        $id = $this->postJson('/admin/qeo-measurements', $evidence)->assertOk()->json('measurement_id');
        $this->postJson("/admin/qeo-measurements/{$id}/verify")->assertOk();
    }

    public function test_historical_qeo_evidence_stays_in_the_scorecard_without_claiming_a_verifier(): void
    {
        $id = DB::table('qeo_measurements')->insertGetId([
            'objective_number' => 9, 'measurement_date' => now('Asia/Manila')->toDateString(),
            'numerator' => 1, 'denominator' => 2, 'evidence_reference' => 'Legacy competition register',
            'verification_status' => 'Legacy',
        ], 'measurement_id');

        $this->assertSame(50.0, compute_qeo_kpis(getDB())['metrics']['winning_categories']['actual']);
        $this->loginAdmin();
        $this->get('/admin/dashboard?section=kpi')->assertOk()
            ->assertSeeText('Legacy competition register')->assertSeeText('Historical record');
        $this->postJson("/admin/qeo-measurements/{$id}/verify")->assertConflict();
        $this->assertDatabaseHas('qeo_measurements', [
            'measurement_id' => $id, 'verification_status' => 'Legacy', 'verified_by' => null, 'verified_at' => null,
        ]);
    }

    public function test_monthly_zero_target_requires_closed_month_evidence_and_flags_confirmed_incidents(): void
    {
        $this->loginAdmin();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-08 10:00:00', 'Asia/Manila'));
        $base = ['objective_number' => 12, 'numerator' => 0];
        $this->postJson('/admin/qeo-measurements', $base + [
            'measurement_date' => '2026-03-03', 'evidence_reference' => 'March interim register',
        ])->assertUnprocessable();
        $this->postJson('/admin/qeo-measurements', $base + [
            'measurement_date' => '2026-03-31', 'evidence_reference' => 'March register',
        ])->assertUnprocessable();
        $january = $base + ['measurement_date' => '2026-01-31', 'evidence_reference' => 'January register'];
        $this->recordAndVerifyQeoEvidence($january);
        $this->postJson('/admin/qeo-measurements', $january)->assertConflict();

        $metric = compute_qeo_kpis(getDB())['metrics']['complaints'];
        $this->assertSame('Awaiting Evidence', $metric['status']);
        $this->assertSame(1, $metric['covered_months']);
        $this->assertSame(2, $metric['closed_months']);
        $this->assertSame(['Feb'], $metric['missing_months']);

        $this->recordAndVerifyQeoEvidence($base + [
            'measurement_date' => '2026-02-28', 'evidence_reference' => 'February register',
        ]);
        $metric = compute_qeo_kpis(getDB())['metrics']['complaints'];
        $this->assertSame('On Target', $metric['status']);
        $this->assertSame([], $metric['missing_months']);

        $this->recordAndVerifyQeoEvidence([
            'objective_number' => 12, 'numerator' => 1,
            'measurement_date' => '2026-03-05', 'evidence_reference' => 'Confirmed written complaint',
        ]);
        $metric = compute_qeo_kpis(getDB())['metrics']['complaints'];
        $this->assertSame('Action Required', $metric['status']);
        $this->assertSame(1.0, $metric['actual']);
    }

    public function test_satisfaction_below_target_is_not_rounded_into_compliance(): void
    {
        $this->loginAdmin();
        $this->recordAndVerifyQeoEvidence([
            'objective_number' => 11, 'numerator' => 9799, 'denominator' => 10000,
            'measurement_date' => now('Asia/Manila')->toDateString(), 'evidence_reference' => 'Semi-annual survey totals',
        ]);
        $metric = compute_qeo_kpis(getDB())['metrics']['satisfaction'];
        $this->assertEqualsWithDelta(97.99, $metric['actual'], 0.0001);
        $this->assertSame('Slightly Behind', $metric['status']);
    }

    public function test_equipment_maintenance_is_audited_and_updates_current_condition(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $equipmentId = DB::table('equipment_items')->insertGetId([
            'item_name' => 'Portable Audio Mixer', 'category' => 'Music', 'campus' => 'ARASOF-Nasugbu',
            'condition_status' => 'Needs Repair', 'created_by' => $adminId,
        ], 'equipment_id');

        $this->postJson('/admin/equipment-maintenance', [
            'equipment_id' => $equipmentId, 'maintenance_date' => date('Y-m-d'), 'maintenance_type' => 'Repair',
            'condition_before' => 'Needs Repair', 'condition_after' => 'Good', 'service_provider' => 'Campus maintenance unit',
            'cost' => 500, 'reference' => 'Repair job order 2026-01', 'notes' => 'Functional test passed.',
        ])->assertOk()->assertJsonPath('condition', 'Good');

        $this->assertDatabaseHas('equipment_maintenance_records', ['equipment_id' => $equipmentId, 'reference' => 'Repair job order 2026-01']);
        $this->assertDatabaseHas('equipment_items', ['equipment_id' => $equipmentId, 'condition_status' => 'Good']);
    }

    public function test_partnership_approval_requires_governance_evidence(): void
    {
        $this->loginAdmin();
        $base = ['action' => 'save', 'name' => 'Municipal Culture Council', 'org_type' => 'Government Cultural Agency'];
        $response = $this->postJson('/admin/partnerships', $base + ['status' => 'Prospective'])
            ->assertOk();
        $partnerId = $response->json('partner_id');

        $this->postJson('/admin/partnerships', $base + [
            'partner_id' => $partnerId, 'status' => 'Proposal Submitted',
        ])->assertUnprocessable();
        $this->postJson('/admin/partnerships', $base + [
            'partner_id' => $partnerId, 'status' => 'Proposal Submitted',
            'proposal_summary' => 'Joint cultural program and resource plan.',
        ])->assertOk();
        $this->postJson('/admin/partnerships', $base + [
            'partner_id' => $partnerId, 'status' => 'Approved',
            'proposal_summary' => 'Joint cultural program and resource plan.',
        ])->assertUnprocessable();
        $this->postJson('/admin/partnerships', $base + [
            'partner_id' => $partnerId, 'status' => 'Approved',
            'proposal_summary' => 'Joint cultural program and resource plan.',
            'approval_reference' => str_repeat('R', 151),
        ])->assertUnprocessable()->assertJsonPath('error', 'The OCA decision reference field must not be greater than 150 characters.');
        $this->assertDatabaseHas('partner_organizations', [
            'partner_id' => $partnerId, 'status' => 'Proposal Submitted', 'approval_reference' => null,
        ]);
        $this->postJson('/admin/partnerships', $base + [
            'partner_id' => $partnerId, 'status' => 'Approved',
            'approval_reference' => 'OCA-PARTNERSHIP-DECISION-001',
            'proposal_summary' => 'Joint cultural program and resource plan.',
            'collaboration_scope' => 'Roles, resources, milestones, ownership, renewal and termination.',
            'joint_committee' => 'OCA Head and Municipal Culture Officer',
        ])->assertOk();
        $this->assertDatabaseHas('partner_organizations', ['partner_id' => $partnerId, 'approval_reference' => 'OCA-PARTNERSHIP-DECISION-001']);
    }

    public function test_partnership_moa_completion_and_history_are_controlled(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $partnerId = DB::table('partner_organizations')->insertGetId([
            'name' => 'Provincial Arts Council', 'org_type' => 'Government Cultural Agency',
            'status' => 'Approved', 'proposal_summary' => 'Joint arts outreach proposal.',
            'approval_reference' => 'Chancellor approval 2026-22', 'created_by' => $adminId,
        ], 'partner_id');
        $base = [
            'action' => 'save', 'partner_id' => $partnerId, 'name' => 'Provincial Arts Council',
            'org_type' => 'Government Cultural Agency', 'proposal_summary' => 'Joint arts outreach proposal.',
            'approval_reference' => 'Chancellor approval 2026-22',
            'collaboration_scope' => 'Roles, resources, milestones, ownership, termination, and renewal.',
        ];

        $this->postJson('/admin/partnerships', $base + ['status' => 'Active MOA'])
            ->assertUnprocessable();
        $this->postJson('/admin/partnerships', $base + [
            'status' => 'Active MOA', 'moa_signed_date' => '2026-09-01', 'moa_expiry_date' => '2026-08-31',
        ])->assertUnprocessable();
        $this->postJson('/admin/partnerships', $base + [
            'status' => 'Active MOA', 'moa_signed_date' => '2026-09-01', 'moa_expiry_date' => '2027-09-01',
        ])->assertOk();
        $this->postJson('/admin/partnerships', $base + [
            'status' => 'Completed', 'moa_signed_date' => '2026-09-01', 'moa_expiry_date' => '2027-09-01',
        ])->assertUnprocessable();
        $this->postJson('/admin/partnerships', $base + [
            'status' => 'Completed', 'moa_signed_date' => '2026-09-01', 'moa_expiry_date' => '2027-09-01',
            'evaluation_reference' => 'Joint evaluation report 2027-09',
        ])->assertOk();
        $this->postJson('/admin/partnerships', ['action' => 'delete', 'partner_id' => $partnerId])
            ->assertStatus(409);

        $this->assertDatabaseHas('partner_organizations', [
            'partner_id' => $partnerId, 'status' => 'Completed',
            'evaluation_reference' => 'Joint evaluation report 2027-09',
        ]);
    }

    public function test_partnership_stage_jumps_and_duplicate_organizations_are_rejected(): void
    {
        $this->loginAdmin();
        $base = [
            'action' => 'save', 'name' => 'Regional Heritage Network',
            'org_type' => 'Cultural Institution', 'status' => 'Prospective',
        ];
        $response = $this->postJson('/admin/partnerships', $base)->assertOk();
        $partnerId = $response->json('partner_id');

        $this->postJson('/admin/partnerships', array_merge($base, [
            'partner_id' => $partnerId, 'status' => 'Approved',
            'proposal_summary' => 'Heritage exchange proposal.',
            'approval_reference' => 'Approval 2026-30',
        ]))->assertStatus(409);
        $this->postJson('/admin/partnerships', $base)->assertStatus(409);
    }

    public function test_settings_reject_an_email_owned_by_another_account(): void
    {
        $this->loginAdmin();
        $otherEmail = DB::table('users')->where('email', '<>', 'admin@batstate-u.edu.ph')->value('email');
        $this->postJson('/admin/settings', [
            'systemName' => 'ARTEMIS', 'institution' => 'BatStateU ARASOF-Nasugbu',
            'office' => 'Culture and Arts Office', 'academicYear' => '2026-2027',
            'adminName' => 'OCA Administrator', 'email' => $otherEmail,
        ])->assertUnprocessable()->assertJsonPath('error', 'That email address is already used by another account.');
    }

    public function test_settings_reject_an_oversized_name_without_saving_other_fields(): void
    {
        $this->loginAdmin();
        $email = 'admin@batstate-u.edu.ph';
        $originalName = DB::table('users')->where('email', $email)->first(['first_name', 'last_name']);
        $originalOffice = get_setting(getDB(), 'office');

        $this->postJson('/admin/settings', [
            'systemName' => 'ARTEMIS', 'institution' => 'BatStateU ARASOF-Nasugbu',
            'office' => 'New settings office', 'academicYear' => '2026-2027',
            'adminName' => str_repeat('X', 101).' Surname', 'email' => $email,
        ])->assertUnprocessable()
            ->assertJsonPath('error', 'First name and remaining name must each be at most 100 characters.');

        $this->assertSame($originalOffice, get_setting(getDB(), 'office'));
        $this->assertEquals($originalName, DB::table('users')->where('email', $email)->first(['first_name', 'last_name']));
    }

    public function test_trainer_evaluation_corrections_keep_the_link_and_approved_rate(): void
    {
        $this->loginAdmin();
        $account = $this->postJson('/admin/trainer-accounts', [
            'first_name' => 'Trainer', 'last_name' => 'Evaluation QA',
            'email' => 'qa.trainer.'.bin2hex(random_bytes(6)).'@batstate-u.edu.ph',
            'password' => 'TestOnly-'.bin2hex(random_bytes(12)), 'role' => 'admin',
        ])->assertCreated();
        $trainerId = $account->json('trainer_user_id');
        $this->assertDatabaseHas('users', ['user_id' => $trainerId, 'role' => 'trainer']);
        $rubric = [
            'score_experience' => 3, 'score_recognition' => 3, 'score_contributions' => 3,
            'score_skills' => 3, 'score_credentials' => 3,
        ];
        $evaluationId = $this->postJson('/admin/trainer-evaluations', $rubric + [
            'action' => 'evaluate', 'trainer_user_id' => $trainerId, 'discipline' => 'Music',
        ])->assertOk()->assertJsonPath('total_score', 15)->json('evaluation_id');
        $this->postJson('/admin/trainer-evaluations', [
            'action' => 'set_honorarium', 'evaluation_id' => $evaluationId, 'hourly_rate' => 350.50,
        ])->assertOk();

        $update = ['action' => 'update', 'evaluation_id' => $evaluationId, 'discipline' => 'Ensemble'] + $rubric;
        $this->postJson('/admin/trainer-evaluations', ['score_experience' => 3.5] + $update)->assertUnprocessable();
        $this->postJson('/admin/trainer-evaluations', ['score_experience' => 5, 'trainer_user_id' => 0] + $update)
            ->assertOk()->assertJsonPath('evaluation_id', $evaluationId)
            ->assertJsonPath('trainer_user_id', $trainerId)->assertJsonPath('total_score', 17);
        $this->assertDatabaseHas('trainer_evaluations', [
            'evaluation_id' => $evaluationId, 'trainer_user_id' => $trainerId,
            'discipline' => 'Ensemble', 'total_score' => 17, 'hourly_rate' => '350.50',
        ]);
    }

    public function test_academic_accommodation_enforces_the_manual_five_day_notice_and_records_authority(): void
    {
        $this->loginAdmin();
        $studentId = DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $competitionDate = date('Y-m-d', strtotime('+10 days'));
        $base = [
            'action' => 'record_accommodation', 'student_user_id' => $studentId,
            'competition_date' => $competitionDate, 'communication_reference' => 'OCA competition memorandum 2026-01',
            'vcaa_reference' => 'VCAA noted reference 2026-01',
            'chancellor_reference' => 'Chancellor approval 2026-01', 'dean_transmittal_reference' => 'Dean transmittal 2026-01',
            'catchup_plan' => 'Consult faculty and complete missed work within the agreed dates.',
        ];
        $this->postJson('/admin/academic-support', $base + ['notice_date' => date('Y-m-d', strtotime('+7 days'))])
            ->assertUnprocessable();
        $this->postJson('/admin/academic-support', $base + ['notice_date' => date('Y-m-d')])
            ->assertOk();
        $this->assertDatabaseHas('academic_accommodations', [
            'student_user_id' => $studentId,
            'communication_reference' => 'OCA competition memorandum 2026-01',
            'chancellor_reference' => 'Chancellor approval 2026-01',
            'excuse_status' => 'For Transmittal',
        ]);
    }

    public function test_completed_trainer_engagement_requires_and_saves_service_evidence(): void
    {
        $this->loginAdmin();
        $trainerId = DB::table('users')->where('email', 'trainer@batstate-u.edu.ph')->value('user_id');
        $base = [
            'trainer_user_id' => $trainerId, 'contract_reference' => 'OCA trainer contract 2026-01',
            'approval_reference' => 'Chancellor approval 2026-02', 'service_mode' => 'Contract of Service',
            'service_place' => 'ARASOF-Nasugbu', 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+30 days')),
            'training_plan' => 'Weekly technical training and performance preparation.', 'status' => 'Completed',
        ];
        $this->postJson('/admin/trainer-engagements', $base)->assertUnprocessable();
        $this->postJson('/admin/trainer-engagements', $base + [
            'dtr_iawaar_reference' => 'DTR-IAWAAR 2026-01',
            'performance_review_reference' => 'Trainer performance review 2026-01',
        ])->assertOk();
        $this->assertDatabaseHas('trainer_service_engagements', [
            'trainer_user_id' => $trainerId, 'contract_reference' => 'OCA trainer contract 2026-01',
            'dtr_iawaar_reference' => 'DTR-IAWAAR 2026-01', 'status' => 'Completed',
        ]);
    }

    public function test_procurement_follows_ppmp_pr_approval_and_delivery_sequence(): void
    {
        $this->loginAdmin();
        $base = [
            'action' => 'save', 'item_name' => 'Workflow Guard Test Item', 'category' => 'Music',
            'quantity' => 1, 'estimated_cost' => 1500, 'justification' => 'Recorded needs assessment for workflow validation.',
            'notes' => '',
        ];

        $draft = $this->postJson('/admin/procurement', $base + ['status' => 'Draft'])->assertOk();
        $id = $draft->json('request_id');

        $this->postJson('/admin/procurement', $base + ['request_id' => $id, 'status' => 'Approved'])
            ->assertStatus(409);
        $this->postJson('/admin/procurement', $base + ['request_id' => $id, 'status' => 'PPMP Submitted'])
            ->assertUnprocessable();
        $this->postJson('/admin/procurement', $base + [
            'request_id' => $id, 'status' => 'PPMP Submitted', 'ppmp_reference' => 'PPMP-WORKFLOW-001',
        ])->assertOk();
        $this->postJson('/admin/procurement', $base + [
            'request_id' => $id, 'status' => 'PR Prepared', 'ppmp_reference' => 'PPMP-WORKFLOW-001', 'pr_reference' => 'PR-WORKFLOW-001',
        ])->assertOk();
        $this->postJson('/admin/procurement', $base + [
            'request_id' => $id, 'status' => 'Approved', 'ppmp_reference' => 'PPMP-WORKFLOW-001',
            'pr_reference' => 'PR-WORKFLOW-001', 'approval_reference' => 'OCA-PROCUREMENT-DECISION-001',
        ])->assertOk();
        $this->postJson('/admin/procurement', $base + [
            'request_id' => $id, 'status' => 'Delivered', 'ppmp_reference' => 'PPMP-WORKFLOW-001',
            'pr_reference' => 'PR-WORKFLOW-001', 'approval_reference' => 'OCA-PROCUREMENT-DECISION-001',
        ])->assertUnprocessable();
        $this->postJson('/admin/procurement', $base + [
            'request_id' => $id, 'status' => 'Delivered', 'ppmp_reference' => 'PPMP-WORKFLOW-001',
            'pr_reference' => 'PR-WORKFLOW-001', 'approval_reference' => 'OCA-PROCUREMENT-DECISION-001',
            'delivery_reference' => 'IAR-WORKFLOW-001',
        ])->assertOk();

        $this->assertDatabaseHas('procurement_requests', ['request_id' => $id, 'status' => 'Delivered', 'delivery_reference' => 'IAR-WORKFLOW-001']);
        $this->postJson('/admin/procurement', ['action' => 'delete', 'request_id' => $id])->assertStatus(409);
    }

    public function test_resource_sharing_requires_written_request_good_release_and_controlled_return(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $equipmentId = DB::table('equipment_items')->insertGetId([
            'item_name' => 'Sharing Workflow Test Item', 'property_number' => 'EQ-SHARE-WORKFLOW-001',
            'category' => 'General', 'campus' => 'ARASOF-Nasugbu', 'condition_status' => 'Good', 'created_by' => $adminId,
        ], 'equipment_id');
        $base = [
            'action' => 'save', 'equipment_id' => $equipmentId, 'from_campus' => 'ARASOF-Nasugbu', 'to_campus' => 'Alangilan',
            'purpose' => 'Approved cross-campus workflow validation.', 'request_reference' => 'MEMO-SHARE-001',
            'requested_start_date' => date('Y-m-d'), 'requested_end_date' => date('Y-m-d', strtotime('+3 days')), 'notes' => '',
        ];

        $created = $this->postJson('/admin/resource-sharing', $base + ['status' => 'Requested'])->assertOk();
        $id = $created->json('share_id');
        $this->postJson('/admin/resource-sharing', $base + ['share_id' => $id, 'status' => 'In Transit', 'condition_on_release' => 'Good'])->assertStatus(409);
        $this->postJson('/admin/resource-sharing', $base + ['share_id' => $id, 'status' => 'Approved', 'condition_on_release' => 'Good'])->assertOk();
        $this->postJson('/admin/resource-sharing', $base + ['share_id' => $id, 'status' => 'In Transit', 'condition_on_release' => 'Good'])->assertOk();
        $this->postJson('/admin/resource-sharing', $base + ['share_id' => $id, 'status' => 'Returned', 'condition_on_release' => 'Good'])->assertUnprocessable();
        $this->postJson('/admin/resource-sharing', $base + ['share_id' => $id, 'status' => 'Returned', 'condition_on_release' => 'Good', 'condition_on_return' => 'Needs Repair'])->assertOk();

        $this->assertDatabaseHas('equipment_items', ['equipment_id' => $equipmentId, 'condition_status' => 'Needs Repair']);
        $this->postJson('/admin/resource-sharing', ['action' => 'delete', 'share_id' => $id])->assertStatus(409);
    }

    public function test_rlsddp_incident_requires_reference_investigation_and_resolution_condition(): void
    {
        $this->loginAdmin();
        $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
        $equipmentId = DB::table('equipment_items')->insertGetId([
            'item_name' => 'Incident Workflow Test Item', 'property_number' => 'EQ-INCIDENT-WORKFLOW-001',
            'category' => 'Film', 'campus' => 'ARASOF-Nasugbu', 'condition_status' => 'Good', 'created_by' => $adminId,
        ], 'equipment_id');
        $base = [
            'action' => 'save', 'equipment_id' => $equipmentId, 'report_type' => 'Damaged',
            'incident_date' => date('Y-m-d'), 'description' => 'Damage documented during workflow validation.',
            'report_reference' => 'RLSDDP-WORKFLOW-001',
        ];

        $created = $this->postJson('/admin/loss-reports', $base + ['status' => 'Reported'])->assertOk();
        $id = $created->json('report_id');
        $this->assertDatabaseHas('equipment_items', ['equipment_id' => $equipmentId, 'condition_status' => 'Damaged']);
        $this->postJson('/admin/loss-reports', $base + ['report_id' => $id, 'status' => 'Resolved', 'resolution_notes' => 'Repaired.', 'resolution_condition' => 'Good'])->assertStatus(409);
        $this->postJson('/admin/loss-reports', $base + ['report_id' => $id, 'status' => 'Under Investigation'])->assertOk();
        $this->postJson('/admin/loss-reports', $base + ['report_id' => $id, 'status' => 'Resolved'])->assertUnprocessable();
        $this->postJson('/admin/loss-reports', $base + ['report_id' => $id, 'status' => 'Resolved', 'resolution_notes' => 'Repair and inspection completed.', 'resolution_condition' => 'Good'])->assertOk();

        $this->assertDatabaseHas('equipment_items', ['equipment_id' => $equipmentId, 'condition_status' => 'Good']);
        $this->postJson('/admin/loss-reports', ['action' => 'delete', 'report_id' => $id])->assertStatus(409);
    }

    public function test_each_server_report_export_is_available_to_the_admin(): void
    {
        $this->loginAdmin();
        foreach (['applications','events','announcements','trainers','trainer_engagements','partnerships','equipment','maintenance','academic','accommodations','compliance','qeo'] as $type) {
            $this->get('/admin/reports/export?type=' . $type)
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_csv_date_filter_includes_the_entire_end_date_and_preserves_quoted_text(): void
    {
        $this->loginAdmin();
        $content = 'Report note, with a backslash before a quote: \"text"';
        DB::table('announcements')->insert([
            ['title' => 'Before date filter', 'content' => 'Before', 'created_at' => '2030-10-04 23:59:59'],
            ['title' => 'Inside date filter', 'content' => $content, 'created_at' => '2030-10-05 23:59:59'],
            ['title' => 'After date filter', 'content' => 'After', 'created_at' => '2030-10-06 00:00:00'],
        ]);

        $csv = $this->get('/admin/reports/export?type=announcements&from=2030-10-05&to=2030-10-05')
            ->assertOk()->streamedContent();
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        $headers = fgetcsv($stream, escape: '');
        $records = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $records[] = array_combine($headers, $row);
        }
        fclose($stream);

        $matching = array_filter($records, static fn (array $record): bool => str_ends_with($record['title'], ' date filter'));
        $this->assertSame(['Inside date filter'], array_column($matching, 'title'));
        $this->assertSame([$content], array_column($matching, 'content'));
        $this->get('/admin/reports/export?type=announcements&from=2030-10-06&to=2030-10-05')
            ->assertUnprocessable();
    }
}
