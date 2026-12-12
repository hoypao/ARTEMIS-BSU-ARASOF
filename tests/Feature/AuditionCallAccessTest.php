<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditionCallAccessTest extends TestCase
{
    public function test_student_can_sort_audition_calls_and_announcements_independently(): void
    {
        $this->freezeTime();
        DB::beginTransaction();
        try {
            $admin = DB::table('users')->where('role', 'admin')->value('user_id');
            $calls = [];
            foreach ([10, 20] as $index => $age) {
                $calls[] = DB::table('audition_calls')->insertGetId([
                    'call_code' => 'SORT-REVIEW-'.$index, 'title' => 'Recruitment in discipline '.$index,
                    'created_by' => $admin, 'status' => 'Published', 'created_at' => now()->subDays($age),
                    'registration_opens_at' => now()->subDay(), 'registration_closes_at' => now()->addDays(2),
                    'audition_at' => now()->addDays(3),
                ], 'audition_call_id');
            }

            $oldestNotice = DB::table('announcements')->insertGetId([
                'title' => 'Cultural office notice on earliest record', 'content' => 'Visit the office for program information.',
                'audience' => 'All Students', 'created_at' => now()->subYears(4), 'posted_by' => $admin,
            ], 'announcement_id');
            $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);

            $newest = $this->get('/student/dashboard?tab=applications')->assertOk()->assertSee('Apply for this call');
            $oldest = $this->get('/student/dashboard?tab=applications&call_order=oldest&announcement_order=oldest')->assertOk()
                ->assertSee('Application deadline')->assertSee('Sort audition calls');
            $this->assertSame($calls, array_values(array_intersect(array_column($newest->viewData('visibleAuditionCalls'), 'audition_call_id'), $calls)));
            $this->assertSame(array_reverse($calls), array_values(array_intersect(array_column($oldest->viewData('visibleAuditionCalls'), 'audition_call_id'), $calls)));
            $this->assertSame($oldestNotice, (int) $oldest->viewData('announcements')[0]['announcement_id']);
            $this->assertSame($newest->viewData('latestAnnouncements'), $oldest->viewData('latestAnnouncements'));
        } finally {
            DB::rollBack();
        }
    }
    public function test_anonymous_user_cannot_open_audition_call_management(): void
    {
        $this->get('/admin/audition-calls')->assertRedirect('/login');
    }

    public function test_student_cannot_open_audition_call_management(): void
    {
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/admin/audition-calls')->assertRedirect('/student/dashboard');
    }

    public function test_oca_admin_can_review_audition_call_management(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->get('/admin/audition-calls')
            ->assertRedirect('/admin/dashboard?section=audition-calls');
        $this->get('/admin/dashboard?section=audition-calls')
            ->assertOk()
            ->assertSee('Audition Calls')
            ->assertSee('Audition records')
            ->assertSee('applications-overview audition-overview', false)
            ->assertSee('admin-page-hero-copy', false)
            ->assertDontSee('audition-summary-strip', false)
            ->assertDontSee('audition-page-heading', false)
            ->assertSee('Saved as draft')
            ->assertSee('Evaluation completion')
            ->assertSee('All assigned evaluators');
    }

    public function test_oca_can_record_its_reference_during_approval_of_a_pending_call(): void
    {
        DB::beginTransaction();
        try {
            $adminId = DB::table('users')->where('email', 'admin@batstate-u.edu.ph')->value('user_id');
            $callId = DB::table('audition_calls')->insertGetId([
                'call_code' => 'QA-OCA-DECISION',
                'title' => 'Audition approval verification',
                'status' => 'Endorsed for Approval',
                'created_by' => $adminId,
            ], 'audition_call_id');
            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
            $approval = ['audition_call_id' => $callId, 'to_status' => 'Approved', 'note' => 'OCA reviewed the proposed call.'];

            $this->post('/admin/audition-calls/transition', $approval)->assertSessionHas('flash.error');
            $this->post('/admin/audition-calls/transition', $approval + ['approval_reference' => 'OCA-CALL-DECISION'])
                ->assertSessionHas('flash.success');

            $this->assertDatabaseHas('audition_calls', [
                'audition_call_id' => $callId, 'status' => 'Approved', 'approval_reference' => 'OCA-CALL-DECISION',
            ]);
            $this->assertDatabaseHas('audition_call_history', [
                'audition_call_id' => $callId, 'from_status' => 'Endorsed for Approval', 'to_status' => 'Approved', 'changed_by' => $adminId,
            ]);
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_trainer_evaluation_is_linked_to_the_selected_trainer_account(): void
    {
        $pdo = getDB();
        $pdo->beginTransaction();

        try {
            $trainer = $pdo->query("SELECT user_id, first_name, last_name FROM users WHERE email='trainer@batstate-u.edu.ph' AND role='trainer' AND status='active' LIMIT 1")->fetch();
            $this->assertNotFalse($trainer, 'The demo database must contain an active trainer account.');

            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
            $response = $this->postJson('/admin/trainer-evaluations', [
                'action' => 'evaluate',
                'trainer_user_id' => (int) $trainer['user_id'],
                'discipline' => 'Test Discipline',
                'score_experience' => 3,
                'score_recognition' => 3,
                'score_contributions' => 3,
                'score_skills' => 3,
                'score_credentials' => 3,
            ]);

            $response->assertOk()->assertJsonPath('trainer_user_id', (int) $trainer['user_id']);
            $evaluationId = (int) $response->json('evaluation_id');
            $stmt = $pdo->prepare('SELECT trainer_user_id, trainer_name FROM trainer_evaluations WHERE evaluation_id = :id');
            $stmt->execute(['id' => $evaluationId]);
            $evaluation = $stmt->fetch();

            $this->assertSame((int) $trainer['user_id'], (int) $evaluation['trainer_user_id']);
            $this->assertSame(trim($trainer['first_name'] . ' ' . $trainer['last_name']), $evaluation['trainer_name']);

            $this->get('/logout');
            $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);
            $this->get('/trainer/dashboard')->assertOk()->assertSee('Test Discipline');
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    public function test_admin_cannot_create_an_evaluation_for_an_unknown_trainer_account(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $this->postJson('/admin/trainer-evaluations', [
            'action' => 'evaluate',
            'trainer_user_id' => 2147483647,
            'score_experience' => 3,
            'score_recognition' => 3,
            'score_contributions' => 3,
            'score_skills' => 3,
            'score_credentials' => 3,
        ])->assertUnprocessable()->assertJsonPath('error', 'Select a valid active trainer account.');
    }

    public function test_student_cannot_use_trainer_mutation_endpoints(): void
    {
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);

        $this->post('/trainer/hours', ['hours_rendered' => 10])->assertRedirect('/student/dashboard');
        $this->post('/trainer/endorse', ['application_id' => 1])->assertRedirect('/student/dashboard');
        $this->post('/trainer/audition/rate', ['application_id' => 1, 'decision' => 'Pass'])->assertRedirect('/student/dashboard');
    }

    public function test_legacy_aggregate_hours_endpoint_redirects_to_evidence_records(): void
    {
        $this->post('/login', ['email' => 'trainer@batstate-u.edu.ph', 'password' => 'trainer123']);

        $this->post('/trainer/hours', ['hours_rendered' => 10])
            ->assertRedirect('/trainer/dashboard?tab=records')
            ->assertSessionHas('flash.error');
    }
}
