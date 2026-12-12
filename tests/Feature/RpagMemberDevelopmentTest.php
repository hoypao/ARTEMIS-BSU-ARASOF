<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RpagMemberDevelopmentTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAdmin(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123'])
            ->assertRedirect('/admin/dashboard');
    }

    public function test_dashboard_prioritizes_member_development_and_keeps_talent_fit_separate(): void
    {
        $this->loginAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeText('Active members')
            ->assertSeeText('Members')
            ->assertSeeText('Talent fit')
            ->assertSeeText('RPAG onboarding')
            ->assertSee('rpag-manage-trigger')
            ->assertSee('rpag-fit-trigger')
            ->assertSee('Open member record')
            ->assertSee('Next OCA action')
            ->assertSee('ARTEMIS-RPAG-MEMBER-2026.09');
    }

    public function test_oca_can_record_existing_membership_on_an_unlinked_performer_profile(): void
    {
        $this->loginAdmin();
        $studentNumber = 'QA-'.bin2hex(random_bytes(6));
        $userId = DB::table('users')->insertGetId([
            'role' => 'student',
            'id_number' => $studentNumber,
            'email' => strtolower($studentNumber).'@example.test',
            'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            'first_name' => 'RPAG',
            'last_name' => 'QA',
        ]);
        $profileId = DB::table('performer_profiles')->insertGetId([
            'user_id' => $userId,
            'bio' => 'Existing portfolio text',
            'active_member' => 0,
        ]);
        $payload = [
            'student_number' => $studentNumber,
            'troupe_name' => 'Ensemble',
            'membership_certificate_reference' => 'CE-OCA-01-ARCHIVE',
            'membership_verified_at' => now()->toDateString(),
        ];
        $this->postJson('/admin/rpag-members', array_diff_key($payload, ['membership_certificate_reference' => true]))
            ->assertUnprocessable();
        $this->postJson('/admin/rpag-members', $payload)->assertCreated()->assertJsonPath('profile_id', $profileId);
        $this->postJson('/admin/rpag-members', $payload)->assertConflict();

        $this->postJson('/admin/rpag-members/profile', [
            'profile_id' => $profileId,
            'active_member' => true,
            'standing_status' => 'Development Support',
            'member_role' => 'Section lead',
            'membership_verified_at' => $payload['membership_verified_at'],
            'membership_certificate_reference' => $payload['membership_certificate_reference'],
        ])->assertOk();
        $this->assertDatabaseHas('performer_profiles', [
            'profile_id' => $profileId,
            'bio' => 'Existing portfolio text',
            'troupe_name' => 'Ensemble',
            'active_member' => 1,
            'membership_started_at' => null,
            'member_role' => 'Section lead',
        ]);
    }

    public function test_good_standing_requires_exact_membership_evidence(): void
    {
        $this->loginAdmin();
        $profileId = (int) DB::table('performer_profiles')->value('profile_id');

        $this->postJson('/admin/rpag-members/profile', [
            'profile_id' => $profileId,
            'active_member' => true,
            'standing_status' => 'Good Standing',
        ])->assertUnprocessable()
            ->assertJsonFragment(['error' => 'Good Standing requires active status, exact active semesters, and verified membership evidence.']);

        $this->postJson('/admin/rpag-members/profile', [
            'profile_id' => $profileId,
            'active_member' => true,
            'membership_started_at' => '2025-08-01',
            'active_semesters' => 2,
            'membership_certificate_reference' => 'OCA-RPAG-TEST-REF',
            'membership_verified_at' => date('Y-m-d'),
            'member_role' => 'Section member',
            'standing_status' => 'Good Standing',
            'development_goal' => 'Prepare a documented advanced-role milestone.',
            'next_review_at' => now()->addMonth()->toDateString(),
        ])->assertOk();

        $this->assertDatabaseHas('performer_profiles', [
            'profile_id' => $profileId,
            'active_semesters' => 2,
            'membership_certificate_reference' => 'OCA-RPAG-TEST-REF',
            'standing_status' => 'Good Standing',
        ]);
    }

    public function test_participation_and_progress_review_require_real_evidence_and_valid_dates(): void
    {
        $this->loginAdmin();
        $profileId = (int) DB::table('performer_profiles')->value('profile_id');

        $this->postJson('/admin/rpag-members/participation', [
            'profile_id' => $profileId,
            'activity_type' => 'Regular Training',
            'title' => 'Future activity must not count',
            'activity_date' => now()->addDay()->toDateString(),
            'evidence_reference' => 'TEST-FUTURE-REF',
            'verification_status' => 'Verified',
        ])->assertUnprocessable();

        $response = $this->postJson('/admin/rpag-members/participation', [
            'profile_id' => $profileId,
            'activity_type' => 'Regular Training',
            'title' => 'Documented ensemble training',
            'activity_date' => date('Y-m-d'),
            'hours' => 2.5,
            'performer_role' => 'Section member',
            'evidence_reference' => 'OCA-ATTENDANCE-TEST-001',
            'verification_status' => 'Verified',
        ]);
        $response->assertOk();

        $this->postJson('/admin/rpag-members/participation', [
            'profile_id' => $profileId,
            'activity_type' => 'Regular Training',
            'title' => 'Documented ensemble training',
            'activity_date' => date('Y-m-d'),
            'hours' => 2.5,
            'performer_role' => 'Section member',
            'evidence_reference' => 'OCA-ATTENDANCE-TEST-001',
            'verification_status' => 'Verified',
        ])->assertConflict()
            ->assertJsonFragment(['error' => 'That participation evidence is already recorded for this member.']);

        $this->assertDatabaseHas('rpag_participation_records', [
            'profile_id' => $profileId,
            'evidence_reference' => 'OCA-ATTENDANCE-TEST-001',
            'verification_status' => 'Verified',
        ]);

        $this->postJson('/admin/rpag-members/reviews', [
            'profile_id' => $profileId,
            'review_date' => date('Y-m-d'),
            'progress_summary' => 'Improved ensemble timing based on documented rehearsal.',
            'development_needs' => 'Strengthen sight-reading consistency.',
            'action_plan' => 'Complete four guided rehearsals before the next review.',
            'next_review_at' => now()->addMonth()->toDateString(),
        ])->assertOk();

        $this->assertDatabaseHas('rpag_progress_reviews', [
            'profile_id' => $profileId,
            'development_needs' => 'Strengthen sight-reading consistency.',
        ]);
    }

    public function test_student_cannot_write_rpag_governance_records(): void
    {
        $profileId = (int) DB::table('performer_profiles')->value('profile_id');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);

        $this->postJson('/admin/rpag-members/profile', [
            'profile_id' => $profileId,
            'active_member' => true,
            'standing_status' => 'Needs Verification',
        ])->assertRedirect('/student/dashboard');
    }
}
