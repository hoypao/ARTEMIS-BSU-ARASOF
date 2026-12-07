<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminDecisionSupportDashboardTest extends TestCase
{
    public function test_oca_dashboard_exposes_explainable_and_operational_decision_support(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ]);

        $response = $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Your review desk.')
            ->assertSee('Recent Applications')
            ->assertSee('Review queue')
            ->assertSee('Active RPAG members')
            ->assertSee('Evidence coverage', false)
            ->assertSee('Quality objective scorecard')
            ->assertSee('All current follow-ups')
            ->assertSee('RPAG participation')
            ->assertSee('Events &amp; attendance', false)
            ->assertSee('Applications over time')
            ->assertSee('Student Artist applications')
            ->assertSee('Audition calls and evaluation pipeline')
            ->assertSee('Trainer evaluation and service records')
            ->assertSee('Announcements')
            ->assertSee('Reports and analytics')
            ->assertSee('System settings')
            ->assertSee('OCA activity center')
            ->assertSee('Filtered by current module')
            ->assertSee('Application activity')
            ->assertSee('Audition call activity')
            ->assertSee('Trainer activity')
            ->assertSee('Reports summarize existing records and do not create separate notifications.')
            ->assertSee('Record accountable evidence')
            ->assertSee('Partnership Management')
            ->assertSee('Add partnership record')
            ->assertDontSee('Add prospective partner')
            ->assertSee('Admission Appeals')
            ->assertSee('Tutoring &amp; Mentoring', false)
            ->assertDontSee('family=Fraunces', false)
            ->assertSee('Administrative Optimization Monitor')
            ->assertSee('Resource Operations Monitor')
            ->assertSee('Internal monitoring target; not a policy deadline')
            ->assertSee('Explainable policy-rule inference')
            ->assertSee('ARTEMIS Decision Support Assistant')
            ->assertSee('viewAppAssistantBox')
            ->assertSee('Trainer / evaluator')
            ->assertSee('Choose an active evaluator. Check any schedule overlap.')
            ->assertSee('viewAppEvaluatorSelect')
            ->assertSee('Structured decision authority')
            ->assertSee('remarksDecisionReference')
            ->assertSee('Evaluator panel complete')
            ->assertSee('Screen remaining files')
            ->assertSee('No narrative note is required just to open the review.')
            ->assertSee('Retrospective Decision-Support Validation')
            ->assertSee('Human-review divergence')
            ->assertSee('Email delivery status')
            ->assertSee(ARTEMIS_DECISION_SUPPORT_VERSION)
            ->assertSee('Advisory only. Human review remains required');

        foreach (['applications', 'audition-calls', 'appeals', 'talent', 'trainers', 'academic', 'finance', 'events', 'announcements', 'partnerships', 'equipment', 'compliance', 'kpi', 'reports'] as $section) {
            $this->assertStringContainsString('data-section="' . $section . '"', $response->getContent());
        }
    }
}
