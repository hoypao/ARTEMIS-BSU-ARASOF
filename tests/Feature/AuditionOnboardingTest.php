<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditionOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_oca_can_record_and_confirm_onboarding_for_a_released_acceptance(): void
    {
        $students = DB::table('users')->where('role', 'student')->where('status', 'active')->orderBy('user_id')->limit(2)->get();
        $this->assertCount(2, $students);
        [$student, $otherStudent] = $students->all();
        $admin = DB::table('users')->where('role', 'admin')->where('status', 'active')->first();
        $call = DB::table('audition_calls')->first();
        $typeId = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');
        $code = 'APP-ONBOARD-' . bin2hex(random_bytes(4));
        $certificate = 'CE-REFERENCE-' . bin2hex(random_bytes(4));
        $date = now()->toDateString();

        DB::table('performer_profiles')->updateOrInsert(['user_id' => $student->user_id], [
            'active_member' => 0,
            'troupe_name' => null,
            'membership_certificate_reference' => null,
            'membership_verified_at' => null,
            'membership_verified_by' => null,
            'standing_status' => 'Inactive',
        ]);
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => $code,
            'user_id' => $student->user_id,
            'type_id' => $typeId,
            'audition_call_id' => $call->audition_call_id,
            'current_stage' => 5,
            'status' => 'Rejected',
        ], 'application_id');

        $url = route('admin.audition-onboarding.store', ['applicationId' => $applicationId], false);
        $page = '/admin/dashboard?section=audition-calls';
        $studentPage = '/student/dashboard?tab=rpag';
        $save = ['revision' => 0, 'action' => 'save', 'evaluation_reference' => 'FO-OCA-02-REFERENCE'];
        $form = $save + [
            'orientation_date' => $date,
            'performer_profile_reference' => 'FO-OCA-03-REFERENCE',
            'certificate_reference' => $certificate,
            'certificate_issued_on' => $date,
        ];

        $this->withSession(['user' => (array) $student])->post($url, $form)->assertRedirect('/student/dashboard');
        $this->withSession(['user' => (array) $admin])->post($url, $save)
            ->assertSessionHasErrors(['application'], null, 'onboarding');
        $this->assertDatabaseMissing('audition_onboarding_records', ['application_id' => $applicationId]);

        DB::table('applications')->where('application_id', $applicationId)->update(['status' => 'Approved']);
        $this->post($url, $save)->assertSessionHasErrors(['application'], null, 'onboarding');
        DB::table('application_decision_records')->insert([
            'application_id' => $applicationId,
            'authority_role' => 'OCA Administrator',
            'authority_name' => 'OCA Administrator',
            'authority_user_id' => $admin->user_id,
            'reference_number' => 'OCA-' . $code,
            'decision_date' => $date,
            'outcome' => 'Accepted',
            'decision_basis_snapshot' => 'Selection recorded by OCA.',
        ]);
        $this->get($page)->assertOk()->assertSee('RPAG onboarding')->assertSee($code)->assertSee('Awaiting onboarding');

        $this->post($url, array_replace($save, ['action' => 'confirm']))
            ->assertSessionHasErrors(['orientation_date', 'performer_profile_reference', 'certificate_reference', 'certificate_issued_on'], null, 'onboarding');
        $this->post($url, array_replace($form, ['orientation_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors(['orientation_date'], null, 'onboarding');
        $this->post($url, $save)->assertSessionHas('onboarding_success', 'Onboarding evidence saved.');
        $this->assertDatabaseHas('audition_onboarding_records', [
            'application_id' => $applicationId, 'revision' => 1, 'confirmed_at' => null,
        ]);
        $this->assertDatabaseHas('performer_profiles', ['user_id' => $student->user_id, 'active_member' => 0]);
        $this->post($url, $form)->assertSessionHasErrors(['application'], null, 'onboarding');

        $this->withSession(['user' => (array) $student])->get($studentPage)
            ->assertOk()->assertSee('Audition onboarding')->assertSee('Awaiting OCA confirmation')->assertDontSee($certificate);
        $this->withSession(['user' => (array) $otherStudent])->get($studentPage)
            ->assertOk()->assertDontSee($code);

        $confirm = array_replace($form, ['revision' => 1, 'action' => 'confirm']);
        DB::table('performer_profiles')->where('user_id', $student->user_id)->update(['troupe_name' => 'Existing different group']);
        $this->withSession(['user' => (array) $admin])->post($url, $confirm)
            ->assertSessionHasErrors(['certificate_reference'], null, 'onboarding');
        $this->assertDatabaseHas('audition_onboarding_records', [
            'application_id' => $applicationId, 'revision' => 1, 'confirmed_at' => null,
        ]);
        DB::table('performer_profiles')->where('user_id', $student->user_id)->update(['troupe_name' => null]);

        $this->post($url, $confirm)->assertSessionHas('onboarding_success', 'RPAG membership confirmed from the recorded onboarding evidence.');
        $this->assertDatabaseHas('audition_onboarding_records', [
            'application_id' => $applicationId, 'revision' => 2, 'confirmed_by' => $admin->user_id,
            'certificate_reference' => $certificate,
        ]);
        $this->assertDatabaseHas('performer_profiles', [
            'user_id' => $student->user_id, 'active_member' => 1, 'troupe_name' => $call->rpag_group,
            'membership_certificate_reference' => $certificate,
        ]);
        $this->post($url, $confirm)->assertSessionHasErrors(['application'], null, 'onboarding');
        $this->withSession(['user' => (array) $student])->get($studentPage)
            ->assertOk()->assertSee('Membership confirmed')->assertSee($certificate)->assertDontSee('FO-OCA-02-REFERENCE');
        $this->withSession(['user' => (array) $otherStudent])->get($studentPage)
            ->assertOk()->assertDontSee($certificate);
    }
}
