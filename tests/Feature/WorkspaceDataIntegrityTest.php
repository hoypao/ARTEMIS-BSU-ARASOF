<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceDataIntegrityTest extends TestCase
{
    public function test_all_operational_sections_render_without_reintroducing_records(): void
    {
        $admin = DB::table('users')->where('role', 'admin')->where('status', 'active')->first();
        $this->assertNotNull($admin);
        $sessionUser = [
            'user_id' => (int) $admin->user_id, 'first_name' => $admin->first_name,
            'last_name' => $admin->last_name, 'email' => $admin->email, 'role' => $admin->role,
        ];
        $tables = ['users', 'applications', 'audition_calls', 'admission_appeals', 'events', 'equipment_items',
            'procurement_requests', 'partner_organizations', 'faculty_noncompliance_complaints',
            'qeo_measurements', 'excuse_letter_requests', 'stipend_disbursements'];
        $before = [];
        foreach ($tables as $table) $before[$table] = DB::table($table)->count();
        foreach (['applications', 'audition-calls', 'appeals', 'talent', 'trainers', 'academic', 'finance',
            'events', 'announcements', 'partnerships', 'equipment', 'compliance', 'kpi', 'reports'] as $section) {
            $this->withSession(['user' => $sessionUser])->get('/admin/dashboard?section='.$section)
                ->assertOk()->assertSee('data-section="'.$section.'"', false);
        }
        $snapshot = $this->withSession(['user' => $sessionUser])->getJson('/admin/dashboard/attention')->assertOk()->json();
        $this->assertSame($before['applications'], $snapshot['analytics']['total']);
        $this->assertSame($before['applications'], array_sum($snapshot['analytics']['statuses']));
        foreach ($before as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table.' changed during a read-only screen visit.');
        }
    }
}
