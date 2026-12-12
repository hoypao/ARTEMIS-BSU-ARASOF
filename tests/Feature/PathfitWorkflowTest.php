<?php

namespace Tests\Feature;

use Tests\TestCase;

class PathfitWorkflowTest extends TestCase
{
    public function test_pathfit_unknown_final_evidence_needs_verification(): void
    {
        $initial = array_map(fn ($key) => ARTEMIS_DOCUMENT_CATALOG[$key], ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS);
        $result = evaluate_application_eligibility('pathfit_exemption', null, $initial);

        $this->assertSame('Needs Verification', $result['verdict']);
        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('still requires OCA verification', generate_pathfit_justification('Test Student', null, $result));
    }

    public function test_complete_pathfit_evidence_is_ready_for_human_review(): void
    {
        $keys = array_merge(ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS, ARTEMIS_PATHFIT_FINAL_DOCUMENT_KEYS);
        $documents = array_map(fn ($key) => ARTEMIS_DOCUMENT_CATALOG[$key], $keys);
        $result = evaluate_application_eligibility('pathfit_exemption', null, $documents);

        $this->assertSame('Eligible', $result['verdict']);
        $this->assertTrue($result['eligible']);
        $justification = generate_pathfit_justification('Test Student', null, $result);
        $this->assertStringContainsString('OCA verifies alignment', $justification);
        $this->assertStringNotContainsString('faculty verification', $justification);
    }

    public function test_pathfit_decision_requires_both_evidence_phases_and_a_recorded_basis(): void
    {
        $pdo = getDB();
        $applicationId = 0;
        try {
            $studentId = (int) $pdo->query("SELECT user_id FROM users WHERE role='student' LIMIT 1")->fetchColumn();
            $typeId = (int) $pdo->query("SELECT type_id FROM application_types WHERE code='pathfit_exemption'")->fetchColumn();
            $code = 'TST-' . strtoupper(substr(uniqid(), -12));
            $stmt = $pdo->prepare("INSERT INTO applications (application_code,user_id,type_id,status,current_stage) VALUES (:code,:student,:type,'Pending',1)");
            $stmt->execute(['code' => $code, 'student' => $studentId, 'type' => $typeId]);
            $applicationId = (int) $pdo->lastInsertId();

            $docStmt = $pdo->prepare("INSERT INTO application_documents (application_id,document_type,file_name,file_path,file_type) VALUES (:app,:type,'test.pdf',:path,'pdf')");
            foreach (ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS as $key) {
                $docStmt->execute(['app' => $applicationId, 'type' => ARTEMIS_DOCUMENT_CATALOG[$key], 'path' => 'uploads/documents/tests/' . $code . '/initial-' . $key . '.pdf']);
            }

            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'pathfit_qualify', 'remarks' => 'Initial evidence reviewed.'])
                ->assertOk()->assertJsonPath('stage', 2);
            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'approve', 'remarks' => 'Too early'])
                ->assertUnprocessable();

            foreach (ARTEMIS_PATHFIT_FINAL_DOCUMENT_KEYS as $key) {
                $docStmt->execute(['app' => $applicationId, 'type' => ARTEMIS_DOCUMENT_CATALOG[$key], 'path' => 'uploads/documents/tests/' . $code . '/final-' . $key . '.pdf']);
            }
            $pdo->prepare("UPDATE applications SET status='Evaluation',current_stage=3 WHERE application_id=:id")->execute(['id' => $applicationId]);

            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'pathfit_request_evidence', 'remarks' => 'Submit a clearer rehearsal participation record.'])
                ->assertOk()->assertJsonPath('stage', 2);
            $pdo->prepare("UPDATE applications SET status='Evaluation',current_stage=3 WHERE application_id=:id")->execute(['id' => $applicationId]);

            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'approve', 'remarks' => ''])
                ->assertUnprocessable();
            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'approve', 'remarks' => 'Final evidence verified against PATHFit objectives.'])
                ->assertOk()->assertJsonPath('status', 'Approved');

            $stmt = $pdo->prepare("SELECT grade FROM benefit_records WHERE application_id=:id AND benefit_type='PATHFit Exemption'");
            $stmt->execute(['id' => $applicationId]);
            $this->assertSame('1.00', (string) $stmt->fetchColumn());

            $this->postJson('/applications/review', ['application_id' => $applicationId, 'action' => 'pathfit_transmit_grade', 'remarks' => 'Registrar transmittal TEST-001'])
                ->assertOk()->assertJsonPath('transmittalStatus', 'Transmitted');
            $stmt = $pdo->prepare('SELECT pathfit_grade_transmittal_status FROM applications WHERE application_id=:id');
            $stmt->execute(['id' => $applicationId]);
            $this->assertSame('Transmitted', $stmt->fetchColumn());
        } finally {
            if ($applicationId > 0) {
                $pdo->prepare('DELETE FROM benefit_records WHERE application_id=:id')->execute(['id' => $applicationId]);
                $pdo->prepare('DELETE FROM applications WHERE application_id=:id')->execute(['id' => $applicationId]);
            }
        }
    }
}
