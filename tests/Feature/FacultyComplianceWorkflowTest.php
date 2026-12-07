<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacultyComplianceWorkflowTest extends TestCase
{
    public function test_oca_logs_reviews_and_endorses_a_case_without_a_dean_portal(): void
    {
        $faculty = 'Workflow Test Faculty ' . bin2hex(random_bytes(4));
        $college = 'Test Faculty College';

        try {
            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

            $first = $this->postJson('/admin/faculty-complaints', [
                'action' => 'log',
                'faculty_name' => $faculty,
                'college' => $college,
                'rpag_group' => 'Test RPAG',
                'complainant_name' => 'Test Student Artist',
                'description' => 'Test complaint for workflow verification.',
                'evidence_reference' => 'Test evidence reference',
                'witness_statements' => 'Test witness statement',
            ])->assertOk()->assertJsonPath('escalation_level', 'First Violation');
            $firstId = (int) $first->json('complaint_id');

            $this->postJson('/admin/faculty-complaints', [
                'action' => 'start_review', 'complaint_id' => $firstId,
                'oca_review_notes' => 'Complaint reviewed and clarification obtained from the student.',
            ])->assertOk()->assertJsonPath('status', 'OCA Review');
            $this->postJson('/admin/faculty-complaints', [
                'action' => 'endorse', 'complaint_id' => $firstId,
                'endorsement_reference' => 'EN-04-TEST-001',
            ])->assertOk()->assertJsonPath('status', 'Endorsed to Dean');

            $this->postJson('/admin/faculty-complaints', [
                'action' => 'issue_warning', 'complaint_id' => $firstId,
                'warning_reference' => 'WARN-TEST-001',
            ])->assertForbidden();
            $this->assertDatabaseHas('faculty_noncompliance_complaints', [
                'complaint_id' => $firstId, 'status' => 'Endorsed to Dean', 'college' => $college,
            ]);
            $this->assertSame(3, DB::table('faculty_noncompliance_history')->where('complaint_id', $firstId)->count());
        } finally {
            $ids = DB::table('faculty_noncompliance_complaints')->where('faculty_name', $faculty)->pluck('complaint_id');
            if ($ids->isNotEmpty()) {
                DB::table('faculty_noncompliance_history')->whereIn('complaint_id', $ids)->delete();
                DB::table('faculty_noncompliance_complaints')->whereIn('complaint_id', $ids)->delete();
            }
        }
    }
}
