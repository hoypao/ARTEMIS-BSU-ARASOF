<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

/** Records OCA's review and disposition of faculty compliance cases. */
class FacultyComplianceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $actor = current_user();
        if (($actor['role'] ?? null) !== 'admin') {
            return response()->json(['error' => 'Only OCA may review or decide faculty compliance cases.'], 403);
        }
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

            [$toStatus, $historyAction, $historyNotes, $updates] = $this->resolveAction($action, $input, $complaint);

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
        $validation = Validator::make($input, [
            'faculty_name' => 'required|string|max:150',
            'college' => 'required|string|max:150',
            'rpag_group' => 'nullable|string|max:150',
            'complainant_name' => 'required|string|max:150',
            'description' => 'required|string',
            'evidence_reference' => 'nullable|string',
            'witness_statements' => 'nullable|string',
        ], [], ['college' => 'faculty college', 'rpag_group' => 'RPAG group', 'description' => 'incident description']);
        if ($validation->fails()) {
            return response()->json(['error' => $validation->errors()->first()], 422);
        }

        $facultyName = trim($input['faculty_name']);
        $college = trim($input['college']);
        $rpagGroup = trim($input['rpag_group'] ?? '');
        $complainantName = trim($input['complainant_name']);
        $description = trim($input['description']);
        $evidenceReference = trim($input['evidence_reference'] ?? '');
        $witnessStatements = trim($input['witness_statements'] ?? '');

        $level = determine_escalation_level($pdo, $facultyName, $college);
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
            'recommended_action' => $level === 'Repeated Violation'
                ? 'OCA reviews the previous reports and documents its decision.'
                : 'OCA reviews the report and documents its decision.',
        ]);
    }

    /** @return array{string,string,?string,array<string,mixed>} */
    private function resolveAction(string $action, array $input, array $complaint): array
    {
        $status = $complaint['status'];

        if ($action === 'start_review') {
            $notes = trim((string) ($input['oca_review_notes'] ?? ''));
            $this->require($status === 'Submitted' && $notes !== '', 'Record the OCA review notes for this submitted case.');
            return ['OCA Review', 'Complaint reviewed by OCA', $notes, ['oca_review_notes' => $notes]];
        }

        if ($action === 'decide') {
            $outcome = $input['outcome'] ?? '';
            $basis = trim((string) ($input['decision_basis'] ?? ''));
            $this->require(
                $status !== 'Submitted' && !faculty_compliance_is_complete($status)
                    && in_array($outcome, ['Resolved', 'Invalid - Closed'], true) && $basis !== '',
                'Review the case and record the OCA outcome and decision basis.'
            );
            return [$outcome, 'OCA recorded the case outcome', $basis, ['final_decision' => $basis]];
        }

        throw new InvalidArgumentException('Unknown OCA workflow action.');
    }

    private function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new InvalidArgumentException($message);
        }
    }
}
