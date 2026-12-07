<?php

namespace Tests\Feature;

use Database\Seeders\JuanAuditionPresentationSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JuanAuditionPresentationWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_juan_demo_audition_is_visible_and_can_complete_stages_one_to_five(): void
    {
        config(['artemis.audition_intelligence.video_ai_enabled' => false]);
        $this->seed(JuanAuditionPresentationSeeder::class);

        $application = DB::table('applications')
            ->where('application_code', 'APP-DEMO-JUAN-AUD')
            ->first();

        $this->assertNotNull($application, 'Run JuanAuditionPresentationSeeder before this presentation test.');
        $this->assertSame('Pending', $application->status);
        $this->assertSame(1, (int) $application->current_stage);
        $this->assertSame(0, DB::table('audition_ratings')->where('application_id', $application->application_id)->count());
        $resultAlert = "OCA released the final audition result for {$application->application_code}.";

        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ])->assertRedirect('/student/dashboard');
        $this->get('/student/dashboard?tab=applications')
            ->assertOk()
            ->assertSee('APP-DEMO-JUAN-AUD');
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($resultAlert);

        $this->get('/logout');
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard?section=applications')
            ->assertOk()
            ->assertSee('APP-DEMO-JUAN-AUD')
            ->assertSee('Ready for Human Evaluation');

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'approve',
            'remarks' => 'Premature approval guard test.',
        ])->assertStatus(409);

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'advance',
            'remarks' => 'OCA opened the application for screening.',
        ])->assertOk()->assertJson(['status' => 'Under Review', 'stage' => 2]);

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'advance',
            'remarks' => 'OCA verified the submitted audition evidence.',
        ])->assertOk()->assertJson(['status' => 'Evaluation', 'stage' => 3]);

        $this->get('/logout');
        $this->post('/login', [
            'email' => 'trainer@batstate-u.edu.ph',
            'password' => 'trainer123',
        ])->assertRedirect('/trainer/dashboard');
        $this->get('/trainer/dashboard?tab=auditions')
            ->assertOk()
            ->assertSee('APP-DEMO-JUAN-AUD')
            ->assertSee('Stage 3 of 5');

        $this->post('/trainer/audition/rate', [
            'application_id' => $application->application_id,
            'decision' => 'Pass',
            'remarks' => 'The trainer confirmed the submitted evidence and completed the dance rubric.',
            'intelligence_review' => 'Confirmed',
            'rubric_timing' => 18,
            'rubric_technique' => 18,
            'rubric_coordination' => 18,
            'rubric_musicality' => 18,
            'rubric_stage_presence' => 18,
        ])->assertRedirect('/trainer/dashboard?tab=auditions')->assertSessionHas('flash.success');

        $this->assertDatabaseHas('audition_ratings', [
            'application_id' => $application->application_id,
            'decision' => 'Pass',
            'score' => 90,
            'intelligence_review' => 'Scored by trainer',
        ]);

        $this->get('/logout');
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'advance',
            'remarks' => 'Trainer evaluation received; forwarded to the OCA decision stage.',
        ])->assertOk()->assertJson(['status' => 'Evaluation', 'stage' => 4]);

        $this->postJson('/admin/applications/review', [
            'application_id' => $application->application_id,
            'action' => 'approve',
            'remarks' => 'OCA accepted the trainer recommendation and released the result.',
            'decision_reference' => 'DEMO-OCA-JUAN-AUD-2026-01',
            'decision_date' => '2026-10-03',
        ])->assertOk()->assertJson(['status' => 'Approved', 'stage' => 5]);

        $this->assertDatabaseHas('application_decision_records', [
            'application_id' => $application->application_id,
            'authority_role' => 'OCA Administrator',
            'reference_number' => 'DEMO-OCA-JUAN-AUD-2026-01',
            'outcome' => 'Accepted',
        ]);
        $this->assertDatabaseHas('application_status_history', [
            'application_id' => $application->application_id,
            'stage' => 5,
            'event_code' => ARTEMIS_AUDITION_RESULT_RELEASED,
        ]);

        $student = (array) DB::table('users')->where('user_id', $application->user_id)->first();
        unset($student['password'], $student['password_hash']);
        $progress = $this->withSession(['user' => $student])->getJson('/student/applications/progress')->assertOk();
        $released = collect($progress->json('applications'))->firstWhere('id', (int) $application->application_id);
        $this->assertSame('Accepted', $released['decisionRecord']['outcome']);
        $this->assertSame('DEMO-OCA-JUAN-AUD-2026-01', $released['decisionRecord']['referenceNumber']);
        $this->assertStringContainsString('OCA onboarding', $released['studentAction']);
        $this->assertSame('', $released['remarks']);
        $feed = $this->get('/notifications/audition-videos')->assertOk()
            ->assertHeader('X-Artemis-Notification-Scope', 'student:' . $application->user_id)
            ->assertSeeText($resultAlert)->assertSee('audition_result=' . $application->application_id);
        $this->assertSame(1, substr_count($feed->getContent(), $resultAlert));
        $this->get('/student/dashboard?tab=applications&audition_result=' . $application->application_id)
            ->assertOk()->assertSeeText($resultAlert)->assertDontSeeText('APP-DEMO-JUAN-AUD has been Approved!');
        $this->get('/logout');
        $this->post('/login', ['email' => 'maria.santos@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->get('/notifications/audition-videos')->assertOk()->assertDontSeeText($resultAlert);
    }
}
