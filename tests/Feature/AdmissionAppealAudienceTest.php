<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdmissionAppealAudienceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_open_the_prospective_admission_appeal_form(): void
    {
        $this->get('/appeal/apply')
            ->assertOk()
            ->assertSeeText('Prospective Student Admission Appeal')
            ->assertSeeText('prospective students only');
    }

    public function test_logged_in_student_artist_is_redirected_away_from_the_public_form(): void
    {
        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ]);

        $this->get('/appeal/apply')
            ->assertRedirect('/student/dashboard')
            ->assertSessionHas('flash.error', fn (string $message) => str_contains($message, 'not yet BatStateU students'));
    }

    public function test_student_dashboard_does_not_offer_admission_appeal_as_a_new_application(): void
    {
        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ]);

        $html = $this->get('/student/dashboard?tab=applications')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-type-code="appeal_admission"', $html);
    }

    public function test_student_artist_cannot_forge_a_new_admission_appeal_application(): void
    {
        $typeId = (int) DB::table('application_types')->where('code', 'appeal_admission')->value('type_id');
        $before = DB::table('applications')->count();

        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ]);

        $this->post('/applications/apply', [
            'type_id' => $typeId,
            'details' => 'Forged authenticated appeal submission.',
        ])
            ->assertRedirect('/student/dashboard?tab=applications')
            ->assertSessionHas('flash.error', fn (string $message) => str_contains($message, 'prospective applicants'));

        $this->assertSame($before, DB::table('applications')->count());
    }

    public function test_historical_student_artist_admission_record_is_read_only_for_oca(): void
    {
        $application = DB::table('applications')
            ->join('application_types', 'application_types.type_id', '=', 'applications.type_id')
            ->where('application_types.code', 'appeal_admission')
            ->select('applications.application_id', 'applications.status')
            ->first();

        $this->assertNotNull($application, 'A historical Student Artist admission record is required.');

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'approve',
            'remarks' => 'This historical record must remain unchanged.',
        ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'This is a historical Student Artist admission record and is read-only. New Admission Appeals use the prospective-applicant workflow.');

        $this->assertDatabaseHas('applications', [
            'application_id' => $application->application_id,
            'status' => $application->status,
        ]);
    }

    public function test_historical_student_artist_admission_record_cannot_enter_the_correction_loop(): void
    {
        $application = DB::table('applications')
            ->join('application_types', 'application_types.type_id', '=', 'applications.type_id')
            ->join('users', 'users.user_id', '=', 'applications.user_id')
            ->where('application_types.code', 'appeal_admission')
            ->select('applications.application_id', 'users.*')
            ->first();

        $this->assertNotNull($application, 'A historical Student Artist admission record is required.');
        DB::table('applications')->where('application_id', $application->application_id)->update(['status' => 'Incomplete']);

        $this->withSession(['user' => [
            'user_id' => (int) $application->user_id,
            'role' => $application->role,
            'id_number' => $application->id_number,
            'email' => $application->email,
            'first_name' => $application->first_name,
            'last_name' => $application->last_name,
            'course' => $application->course,
            'college' => $application->college,
        ]])->post('/applications/resubmit', [
            'application_id' => $application->application_id,
        ])
            ->assertRedirect('/student/dashboard?tab=applications')
            ->assertSessionHas('flash.error', fn (string $message) => str_contains($message, 'historical Student Artist admission record'));

        $this->assertDatabaseHas('applications', [
            'application_id' => $application->application_id,
            'status' => 'Incomplete',
        ]);
    }
}
