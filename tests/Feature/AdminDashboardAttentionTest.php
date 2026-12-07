<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardAttentionTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAdmin(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123'])->assertRedirect();
    }

    public function test_attention_is_admin_only_and_not_cached(): void
    {
        $this->getJson('/admin/dashboard/attention')->assertRedirect('/login');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123'])->assertRedirect();
        $this->getJson('/admin/dashboard/attention')->assertRedirect('/student/dashboard');
        $this->get('/logout');
        $this->loginAdmin();
        $response = $this->getJson('/admin/dashboard/attention')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_attention_reports_positive_areas_and_prioritizes_urgent_work(): void
    {
        $this->loginAdmin();
        $data = $this->getJson('/admin/dashboard/attention')->assertOk()->assertJsonStructure([
            'areaCount', 'openApplications', 'overdueApplications', 'updatedAt', 'kpis',
            'analytics' => ['total', 'statuses', 'monthly', 'types'],
            'priorities' => [['label', 'value', 'note', 'section', 'icon', 'tone']],
        ])->json();
        $this->assertSame(count($data['priorities']), $data['areaCount']);
        $ranks = ['critical' => 0, 'warning' => 1, 'info' => 2];
        $previous = -1;
        foreach ($data['priorities'] as $priority) {
            $this->assertGreaterThan(0, $priority['value']);
            $this->assertGreaterThanOrEqual($previous, $ranks[$priority['tone']]);
            $previous = $ranks[$priority['tone']];
        }
        $this->assertCount(6, $data['kpis']);
        $this->assertSame($data['analytics']['total'], array_sum($data['analytics']['statuses']));
        $this->assertSame($data['analytics']['total'], array_sum(array_column($data['analytics']['types'], 'count')));
        $this->assertCount(7, $data['analytics']['monthly']);
        $this->assertArrayNotHasKey('applications', $data);
        $this->get('/admin/dashboard')->assertOk()->assertSee('overviewInitialData')->assertSee('overviewRefresh');
    }

    public function test_attention_changes_after_equipment_condition_changes_and_returns_after_resolution(): void
    {
        $this->loginAdmin();
        $itemId = DB::table('equipment_items')->where('condition_status', 'Good')->value('equipment_id');
        $this->assertNotNull($itemId);
        $equipmentCount = function (): int {
            $data = $this->getJson('/admin/dashboard/attention')->assertOk()->json();
            foreach ($data['priorities'] as $priority) {
                if ($priority['section'] === 'equipment') return (int) $priority['value'];
            }
            return 0;
        };
        $before = $equipmentCount();
        DB::table('equipment_items')->where('equipment_id', $itemId)->update(['condition_status' => 'Needs Repair']);
        $this->assertSame($before + 1, $equipmentCount());
        DB::table('equipment_items')->where('equipment_id', $itemId)->update(['condition_status' => 'Good']);
        $this->assertSame($before, $equipmentCount());
    }
    public function test_open_application_count_drops_when_an_application_is_resolved(): void
    {
        $this->loginAdmin();
        $application = DB::table('applications')->whereIn('status', ['Pending', 'Under Review', 'Evaluation', 'Incomplete'])->first();
        $this->assertNotNull($application);
        $beforeSnapshot = $this->getJson('/admin/dashboard/attention')->assertOk()->json();
        $before = $beforeSnapshot['openApplications'];
        DB::table('applications')->where('application_id', $application->application_id)->update(['status' => 'Approved', 'current_stage' => 5]);
        $afterSnapshot = $this->getJson('/admin/dashboard/attention')->assertOk()->json();
        $this->assertSame($before - 1, $afterSnapshot['openApplications']);
        $this->assertSame($beforeSnapshot['analytics']['statuses']['Approved'] + 1, $afterSnapshot['analytics']['statuses']['Approved']);
        $this->assertSame($beforeSnapshot['analytics']['total'], $afterSnapshot['analytics']['total']);
    }

}
