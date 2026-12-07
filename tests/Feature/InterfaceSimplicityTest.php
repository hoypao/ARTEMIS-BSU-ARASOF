<?php

namespace Tests\Feature;

use Tests\TestCase;

class InterfaceSimplicityTest extends TestCase
{
    public function test_student_application_uses_profile_summary_and_hides_optional_context_by_default(): void
    {
        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ])->assertRedirect();

        $html = $this->get('/student/dashboard?tab=applications')->assertOk()->getContent();

        $this->assertStringContainsString('student-application-profile-summary', $html);
        $this->assertStringContainsString('Add an optional note', $html);
        $this->assertStringContainsString('Attach another file', $html);
        $this->assertStringContainsString('Choose a service to see what you need to submit.', $html);
        $this->assertStringContainsString('Continue to evidence', $html);
        $this->assertSame(1, preg_match('/<dialog\b[^>]*id="studentApplicationDialog"[^>]*>.*id="applyTypeModal".*id="applyFormModal".*<\/dialog>/s', $html));
        $this->assertMatchesRegularExpression('/<form\b[^>]*action="[^"]*\/applications\/apply"[^>]*>.*id="applyDetailsScreen".*id="applyEvidenceScreen".*<\/form>/s', $html);
        $this->assertStringNotContainsString('Reason / Description', $html);
    }

    public function test_admin_sidebar_has_one_panel_for_every_primary_module(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect();

        $html = $this->get('/admin/dashboard')->assertOk()->getContent();

        preg_match_all('/<button\b(?=[^>]*\bclass="[^"]*\badmin-nav-btn\b)(?=[^>]*\bdata-section="([^"]+)")[^>]*>/', $html, $navMatches);
        preg_match_all('/class="admin-section[^\"]*"[^>]*data-section="([^"]+)"/', $html, $panelMatches);

        $this->assertNotEmpty($navMatches[1]);
        $this->assertSame($navMatches[1], array_values(array_unique($navMatches[1])), 'Primary sidebar module keys must not be duplicated.');
        foreach ($navMatches[1] as $section) {
            $this->assertSame(1, count(array_keys($panelMatches[1], $section, true)), "{$section} must map to exactly one workspace panel.");
        }

        $this->assertStringContainsString('Public event summary', $html);
        $this->assertStringContainsString('What happened?', $html);
        $this->assertStringNotContainsString('Controlled workflow', $html);
        $this->assertStringNotContainsString('Controlled stipend workflow', $html);
        $this->assertStringNotContainsString('admin-workflow-guide', $html);
    }
}
