<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacultyComplianceWorkflowTest extends TestCase
{
    public function test_oca_logs_reviews_and_closes_a_case_without_a_dean_decision(): void
    {
        $faculty = 'Workflow Test Faculty ' . bin2hex(random_bytes(4));
        $college = 'Test Faculty College';
        $longFacultyName = str_pad($faculty, 151, 'X');

        try {
            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

            $intake = [
                'action' => 'log',
                'faculty_name' => $faculty,
                'college' => $college,
                'rpag_group' => 'Test RPAG',
                'complainant_name' => 'Test Student Artist',
                'description' => 'Test complaint for workflow verification.',
                'evidence_reference' => 'Test evidence reference',
                'witness_statements' => 'Test witness statement',
            ];
            $this->postJson('/admin/faculty-complaints', array_replace($intake, ['faculty_name' => $longFacultyName]))
                ->assertUnprocessable();
            $this->assertDatabaseMissing('faculty_noncompliance_complaints', ['faculty_name' => substr($longFacultyName, 0, 150)]);

            $first = $this->postJson('/admin/faculty-complaints', $intake)
                ->assertOk()->assertJsonPath('escalation_level', 'First Violation');
            $firstId = (int) $first->json('complaint_id');

            $this->postJson('/admin/faculty-complaints', [
                'action' => 'start_review', 'complaint_id' => $firstId,
                'oca_review_notes' => 'Complaint reviewed and clarification obtained from the student.',
            ])->assertOk()->assertJsonPath('status', 'OCA Review');
            $decision = [
                'action' => 'decide',
                'complaint_id' => $firstId,
                'outcome' => 'Resolved',
                'decision_basis' => 'The OCA reviewer verified the records and recorded the agreed follow-up.',
            ];
            $this->postJson('/admin/faculty-complaints', array_replace($decision, ['decision_basis' => '']))
                ->assertUnprocessable();
            $this->postJson('/admin/faculty-complaints', $decision)->assertOk()->assertJsonPath('status', 'Resolved');
            $this->postJson('/admin/faculty-complaints', $decision)->assertUnprocessable();

            $this->assertDatabaseHas('faculty_noncompliance_complaints', [
                'complaint_id' => $firstId, 'status' => 'Resolved', 'final_decision' => $decision['decision_basis'],
            ]);
            $this->assertSame(3, DB::table('faculty_noncompliance_history')->where('complaint_id', $firstId)->count());

            $otherCollege = array_replace($intake, ['college' => 'Another Test Faculty College']);
            $otherId = $this->postJson('/admin/faculty-complaints', $otherCollege)
                ->assertOk()->assertJsonPath('escalation_level', 'First Violation')->json('complaint_id');
            $this->postJson('/admin/faculty-complaints', [
                'action' => 'start_review', 'complaint_id' => $otherId, 'oca_review_notes' => 'OCA verified the report.',
            ])->assertOk();
            $this->postJson('/admin/faculty-complaints', [
                'action' => 'decide', 'complaint_id' => $otherId, 'outcome' => 'Invalid - Closed',
                'decision_basis' => 'The report was dismissed after reviewing the evidence.',
            ])->assertOk();
            $this->postJson('/admin/faculty-complaints', $otherCollege)
                ->assertOk()->assertJsonPath('escalation_level', 'First Violation');
            $this->postJson('/admin/faculty-complaints', $intake)
                ->assertOk()->assertJsonPath('escalation_level', 'Repeated Violation');
        } finally {
            $ids = DB::table('faculty_noncompliance_complaints')
                ->whereIn('faculty_name', [$faculty, substr($longFacultyName, 0, 150)])->pluck('complaint_id');
            if ($ids->isNotEmpty()) {
                DB::table('faculty_noncompliance_history')->whereIn('complaint_id', $ids)->delete();
                DB::table('faculty_noncompliance_complaints')->whereIn('complaint_id', $ids)->delete();
            }
        }
    }
}
