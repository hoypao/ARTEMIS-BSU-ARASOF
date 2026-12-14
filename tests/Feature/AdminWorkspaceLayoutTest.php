<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminWorkspaceLayoutTest extends TestCase
{
    public function test_admin_events_use_a_canonical_path_and_test_routes_are_retired(): void
    {
        $this->get('/admin/events/test')->assertNotFound();

        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123'])->assertRedirect();
        $this->get('/admin/dashboard?section=events')->assertRedirect(route('admin.events.index'));
        $this->get('/admin/events')->assertOk()->assertSee('RSVP &amp; Attendance', false);
        $this->get('/admin/events/test')->assertNotFound();
        $this->get('/admin/applications/practice-documents/1')->assertNotFound();
        $this->withSession(['local_test_student' => true])->get('/admin/dashboard')
            ->assertRedirect(route('login'))->assertSessionMissing('user');
    }

    public function test_admin_features_are_grouped_without_duplicate_modules_or_misplaced_controls(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123'])->assertRedirect();
        $html = $this->get('/admin/dashboard')->assertOk()->getContent();
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new \DOMXPath($dom);
        $keys = [];
        foreach (config('admin_workspace.groups') as $group) {
            foreach ($group['items'] as $module) {
                $keys[] = $module['key'];
                $nodes = $xpath->query('//nav[contains(@class,"admin-sidebar-nav")]//button[@data-section="' . $module['key'] . '" and @data-group="' . $group['label'] . '"]');
                $this->assertSame(1, $nodes->length);
            }
        }
        $this->assertContains('training', $keys);
        $this->assertCount(18, $keys);
        $this->assertCount(18, array_unique($keys));
        $this->assertSame(1, $xpath->query('//div[@data-section="applications"]//input[@id="evaluatorNameInput"]')->length);
        $this->assertSame(0, $xpath->query('//div[@data-section="reports"]//input[@id="evaluatorNameInput"]')->length);
        $this->assertSame(0, $xpath->query('//div[@data-section="dashboard"]//*[@id="stipendSnapshotTitle"]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-section="kpi"]//*[@id="stipendSnapshotTitle"]')->length);
        $this->assertSame(1, $xpath->query('//div[@data-section="finance"]//*[@id="stipendBudget"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="applicationReviewEvidence"]//video[@id="viewAppVideo" and @controls]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="applicationReviewEvidence"]//*[@id="viewAppIntelligenceBox"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="applicationReviewDecision"]//*[@id="viewAdvanceBtn"]')->length);
        $this->assertStringNotContainsString('Suggested RPAG Placement (Art.', $html);
    }
}
