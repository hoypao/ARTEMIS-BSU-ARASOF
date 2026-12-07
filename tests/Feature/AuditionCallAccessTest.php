<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuditionCallAccessTest extends TestCase
{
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
