<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentArtistWorkspaceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_dashboard_exposes_the_modern_role_aligned_workspaces(): void
    {
        $studentId = (int) DB::table('users as u')
            ->join('applications as a', 'a.user_id', '=', 'u.user_id')
            ->where('u.role', 'student')
            ->orderBy('u.user_id')
            ->value('u.user_id');
        $this->assertGreaterThan(0, $studentId);

        $response = $this->withSession(['user' => $this->sessionUser($studentId)])
            ->get('/student/dashboard');

        $response->assertOk()
            ->assertSeeText('Student Artist Overview')
            ->assertDontSeeText('Student Artist Portal')
            ->assertSeeText('My RPAG')
            ->assertSeeText('Membership & training')
            ->assertSeeText('Student Artist Support')
            ->assertSeeText('Current workflow owner')
            ->assertSeeText('My application records')
            ->assertSeeText('Submit a new application')
            ->assertSeeText('Read-only tracking')
            ->assertSeeText('Your support & benefits')
            ->assertSee('student-application-details-panel', false)
            ->assertDontSee('data-type-code="appeal_admission"', false);
    }

    public function test_student_dashboard_keeps_oca_grade_findings_read_only(): void
    {
        $studentId = (int) DB::table('users')->where('role', 'student')->orderBy('user_id')->value('user_id');

        $response = $this->withSession(['user' => $this->sessionUser($studentId)])
            ->get('/student/dashboard?tab=support');

        $response->assertOk()
            ->assertSeeText('OCA verifies grades against the portal or Registrar.')
            ->assertSee('student-support-board', false)
            ->assertSee('student-support-column', false)
            ->assertDontSee('academic-report-decision', false);

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, 'class="student-support-board"'));
        $this->assertSame(2, substr_count($content, 'class="student-support-column"'));
    }

    public function test_student_workspace_shows_an_empty_membership_state_until_oca_records_it(): void
    {
        $studentId = (int) DB::table('users')->insertGetId([
            'role' => 'student', 'status' => 'active', 'first_name' => 'First Year', 'last_name' => 'Applicant',
            'email' => 'first-year-workspace@example.test', 'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        ], 'user_id');
        DB::table('performer_profiles')->insert(['user_id' => $studentId, 'active_member' => 0]);

        $response = $this->withSession(['user' => $this->sessionUser($studentId)])
            ->get('/student/dashboard?tab=rpag')->assertOk()
            ->assertSeeText('Student Overview')
            ->assertSeeText('New application')
            ->assertSeeText('No applications yet')
            ->assertSeeText('No RPAG records found')
            ->assertDontSeeText('Student Artist Overview')
            ->assertDontSeeText('Official RPAG profile')
            ->assertSeeText('Recorded talent profile')
            ->assertSeeText('My events & attendance')
            ->assertSeeText('Verified activity record')
            ->assertSeeText('Development feedback')
            ->assertSee('data-tab="rpag"', false)
            ->assertSeeInOrder(['data-panel="rpag"', 'id="checkinQrBox"', 'data-panel="profile"'], false);
        $this->assertSame(1, substr_count($response->getContent(), 'id="checkinQrBox"'));

        DB::table('performer_profiles')->where('user_id', $studentId)->update([
            'active_member' => 1, 'membership_started_at' => now()->toDateString(),
        ]);
        $this->get('/student/dashboard?tab=rpag')->assertOk()
            ->assertSeeText('Student Artist Overview')
            ->assertSeeText('Official RPAG profile')
            ->assertDontSeeText('No RPAG records found')
            ->assertSee('data-tab="rpag"', false);

        DB::table('performer_profiles')->where('user_id', $studentId)->update(['active_member' => 0]);
        $this->get('/student/dashboard?tab=rpag')->assertOk()
            ->assertSee('data-panel="rpag"', false)
            ->assertSeeText('Official RPAG profile');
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
