<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/** Executes the role-separated BatStateU-WI-OCA-09 complaint workflow. */
class FacultyComplianceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $actor = current_user();
        $pdo = getDB();

        if ($action === 'log') {
            return $this->logComplaint($input, $actor, $pdo);
        }

        $id = (int) ($input['complaint_id'] ?? 0);
        if ($id <= 0) {
            return response()->json(['error' => 'A valid complaint is required.'], 422);
        }

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM faculty_noncompliance_complaints WHERE complaint_id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $complaint = $stmt->fetch();
            if (!$complaint) {
                if ($ownsTransaction) $pdo->rollBack();
                return response()->json(['error' => 'Complaint not found.'], 404);
            }

            $isOca = $actor['role'] === 'admin';
            $isDean = $actor['role'] === 'college_dean';
            if (!$isOca && (!$isDean || $complaint['college'] !== ($actor['college'] ?? null))) {
                if ($ownsTransaction) $pdo->rollBack();
                return response()->json(['error' => 'This complaint is not assigned to your college.'], 403);
            }

            $ocaActions = ['start_review', 'endorse'];
            $deanActions = ['assess_validity', 'record_investigation', 'issue_warning', 'refer_chancellor', 'record_board', 'communicate_decision'];
            if ((in_array($action, $ocaActions, true) && !$isOca)
                || (in_array($action, $deanActions, true) && !$isDean)) {
                if ($ownsTransaction) $pdo->rollBack();
                return response()->json(['error' => 'This workflow action belongs to a different responsible office.'], 403);
            }

            [$toStatus, $historyAction, $historyNotes, $updates] = $this->resolveAction(
                $action,
                $input,
                $complaint,
                $isOca,
                $isDean
            );

            $fields = ['status = :status', 'updated_by = :updated_by', 'updated_at = NOW()'];
            $params = ['id' => $id, 'status' => $toStatus, 'updated_by' => $actor['user_id']];
            foreach ($updates as $column => $value) {
                if ($value === '__NOW__') {
                    $fields[] = $column . ' = NOW()';
                } else {
                    $fields[] = $column . ' = :' . $column;
                    $params[$column] = $value;
                }
            }

            $stmt = $pdo->prepare('UPDATE faculty_noncompliance_complaints SET ' . implode(', ', $fields) . ' WHERE complaint_id = :id');
            $stmt->execute($params);
            record_faculty_compliance_history(
                $pdo,
                $id,
                (int) $actor['user_id'],
                $historyAction,
                $complaint['status'],
                $toStatus,
                $historyNotes
            );
            if ($ownsTransaction) $pdo->commit();

            return response()->json(['success' => true, 'status' => $toStatus]);
        } catch (InvalidArgumentException $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function logComplaint(array $input, array $actor, \PDO $pdo): JsonResponse
    {
        if ($actor['role'] !== 'admin') {
            return response()->json(['error' => 'Only OCA may receive and log a formal complaint.'], 403);
        }

        $facultyName = trim($input['faculty_name'] ?? '');
        $college = trim($input['college'] ?? '');
        $rpagGroup = trim($input['rpag_group'] ?? '');
        $complainantName = trim($input['complainant_name'] ?? '');
        $description = trim($input['description'] ?? '');
        $evidenceReference = trim($input['evidence_reference'] ?? '');
        $witnessStatements = trim($input['witness_statements'] ?? '');

        if ($facultyName === '' || $college === '' || $complainantName === '' || $description === '') {
            return response()->json(['error' => 'Complainant, faculty name, college, and incident description are required.'], 422);
        }

        $level = determine_escalation_level($pdo, $facultyName);
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO faculty_noncompliance_complaints
                    (faculty_name, college, rpag_group, complainant_name, description,
                     evidence_reference, witness_statements, escalation_level, filed_by, updated_by, updated_at)
                 VALUES (:faculty, :college, :group_name, :complainant, :description,
                         :evidence, :witnesses, :level, :filer, :updater, NOW())'
            );
            $stmt->execute([
                'faculty' => $facultyName,
                'college' => $college,
                'group_name' => $rpagGroup !== '' ? $rpagGroup : null,
                'complainant' => $complainantName,
                'description' => $description,
                'evidence' => $evidenceReference !== '' ? $evidenceReference : null,
                'witnesses' => $witnessStatements !== '' ? $witnessStatements : null,
                'level' => $level,
                'filer' => $actor['user_id'],
                'updater' => $actor['user_id'],
            ]);
            $id = (int) $pdo->lastInsertId();
            record_faculty_compliance_history($pdo, $id, (int) $actor['user_id'], 'Formal complaint received by OCA', null, 'Submitted', $description);
            if ($ownsTransaction) $pdo->commit();
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'complaint_id' => $id,
            'escalation_level' => $level,
            'recommended_action' => escalation_recommended_action($level),
        ]);
    }

    /** @return array{string,string,?string,array<string,mixed>} */
    private function resolveAction(
        string $action,
        array $input,
        array $complaint,
        bool $isOca,
        bool $isDean
    ): array {
        $status = $complaint['status'];

        if ($action === 'start_review') {
            $notes = trim($input['oca_review_notes'] ?? '');
            $this->require($isOca && $status === 'Submitted' && $notes !== '', 'OCA review notes are required before starting review.');
            return ['OCA Review', 'Complaint reviewed by OCA', $notes, ['oca_review_notes' => $notes]];
        }

        if ($action === 'endorse') {
            $reference = trim($input['endorsement_reference'] ?? '');
            $this->require($isOca && $status === 'OCA Review' && $reference !== '', 'A reviewed complaint and BatStateU-EN-04 endorsement reference are required.');
            return ['Endorsed to Dean', 'Complaint endorsed to College Dean', $reference, ['endorsement_reference' => $reference, 'endorsed_at' => '__NOW__']];
        }

        if ($action === 'assess_validity') {
            $decision = $input['validity_decision'] ?? '';
            $notes = trim($input['validity_notes'] ?? '');
            $allowedStatus = in_array($status, ['Endorsed to Dean', 'Dean Review'], true)
                || ($status === 'Submitted' && empty($complaint['complainant_name']));
            $this->require($isDean && $allowedStatus && in_array($decision, ['Valid', 'Invalid'], true) && $notes !== '', 'Record a supported Valid or Invalid finding for this endorsed complaint.');
            $toStatus = $decision === 'Valid' ? 'Under Investigation' : 'Invalid - Closed';
            $updates = ['validity_decision' => $decision, 'validity_notes' => $notes, 'validity_decided_at' => '__NOW__'];
            if ($decision === 'Invalid') {
                $updates['oca_informed_at'] = '__NOW__';
            }
            return [$toStatus, $decision === 'Valid' ? 'Complaint confirmed valid by College Dean' : 'Complaint found invalid and closed by College Dean', $notes, $updates];
        }

        if ($action === 'record_investigation') {
            $findings = trim($input['investigation_findings'] ?? '');
            $level = $input['escalation_level'] ?? '';
            $validLevel = in_array($level, ['First Violation', 'Repeated Violation'], true);
            $this->require($isDean && $status === 'Under Investigation' && $complaint['validity_decision'] === 'Valid' && $findings !== '' && $validLevel, 'Complete the investigation findings and offense determination.');
            return ['Under Investigation', 'Dean investigation completed', $findings, ['investigation_findings' => $findings, 'investigated_at' => '__NOW__', 'escalation_level' => $level]];
        }

        if ($action === 'issue_warning') {
            $reference = trim($input['warning_reference'] ?? '');
            $ready = $status === 'Under Investigation' && !empty($complaint['investigation_findings']) && $complaint['escalation_level'] === 'First Violation';
            $this->require($isDean && $ready && $reference !== '', 'A completed first-offense investigation and written-warning reference are required.');
            return ['Written Warning Issued', 'First-offense written warning issued; OCA Head informed', $reference, ['warning_reference' => $reference, 'warning_issued_at' => '__NOW__', 'oca_informed_at' => '__NOW__']];
        }

        if ($action === 'refer_chancellor') {
            $reference = trim($input['chancellor_referral_reference'] ?? '');
            $ready = $status === 'Under Investigation' && !empty($complaint['investigation_findings']) && $complaint['escalation_level'] === 'Repeated Violation';
            $this->require($isDean && $ready && $reference !== '', 'A completed repeated-offense investigation and Chancellor referral reference are required.');
            return ['Referred to Chancellor', 'Initial findings referred to Chancellor', $reference, ['chancellor_referral_reference' => $reference, 'chancellor_referred_at' => '__NOW__']];
        }

        if ($action === 'record_board') {
            $details = trim($input['grievance_board_details'] ?? '');
            $this->require($isDean && $status === 'Referred to Chancellor' && $details !== '', 'Record the externally formed Chancellor and HRMO Grievance Board details.');
            return ['Grievance Board', 'Chancellor and HRMO Grievance Board formation recorded', $details, ['grievance_board_details' => $details]];
        }

        if ($action === 'communicate_decision') {
            $decision = trim($input['final_decision'] ?? '');
            $disciplinaryAction = trim($input['disciplinary_action'] ?? '');
            $this->require($isDean && $status === 'Grievance Board' && $decision !== '' && $disciplinaryAction !== '', 'The Grievance Board outcome and disciplinary action are required before communication.');
            return ['Decision Communicated', 'Decision and disciplinary action communicated; OCA Head informed', $decision . "\n" . $disciplinaryAction, ['final_decision' => $decision, 'disciplinary_action' => $disciplinaryAction, 'decision_communicated_at' => '__NOW__', 'oca_informed_at' => '__NOW__']];
        }

        throw new InvalidArgumentException('Invalid workflow action.');
    }

    private function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new InvalidArgumentException($message);
        }
    }
}
