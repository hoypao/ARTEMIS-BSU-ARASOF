<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AuditionCallController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.dashboard', ['section' => 'audition-calls']);
    }

    public function save(Request $request)
    {
        $pdo = getDB();
        $admin = current_user();
        $id = (int) $request->input('audition_call_id', 0);
        $title = trim((string) $request->input('title', ''));
        $group = trim((string) $request->input('rpag_group', ''));
        $categoryId = (int) $request->input('talent_category_id', 0);
        $requestNote = trim((string) $request->input('request_note', ''));
        $approvalReference = trim((string) $request->input('approval_reference', ''));
        $opens = $this->dateOrNull($request->input('registration_opens_at'));
        $closes = $this->dateOrNull($request->input('registration_closes_at'));
        $auditionAt = $this->dateOrNull($request->input('audition_at'));
        $venue = trim((string) $request->input('venue', ''));
        $publicationNote = trim((string) $request->input('publication_note', ''));
        $criteria = trim((string) $request->input('selection_criteria', ''));
        if (mb_strlen($criteria) > 3000) return $this->backWithError('Keep the published audition criteria within 3,000 characters.');
        $completionRule = trim((string) $request->input('evaluation_completion_rule', 'all_assigned'));
        $minimumEvaluatorCount = (int) $request->input('minimum_evaluator_count', 1);

        $category = $pdo->prepare('SELECT name FROM talent_categories WHERE category_id = :id');
        $category->execute(['id' => $categoryId]);
        if ($title === '' || $group === '' || !$category->fetchColumn()) {
            return $this->backWithError('Call title, RPAG/group, and a valid Talent / Discipline are required.');
        }
        if (($opens && $closes && $opens > $closes) || ($closes && $auditionAt && $closes > $auditionAt)) {
            return $this->backWithError('Registration dates must be chronological and close no later than the audition schedule.');
        }
        if (!in_array($completionRule, ['all_assigned', 'minimum_count'], true)) {
            return $this->backWithError('Select a valid evaluator completion rule.');
        }
        if ($completionRule === 'minimum_count' && ($minimumEvaluatorCount < 1 || $minimumEvaluatorCount > 20)) {
            return $this->backWithError('Minimum evaluator count must be between 1 and 20.');
        }
        $minimumEvaluatorCount = $completionRule === 'minimum_count' ? $minimumEvaluatorCount : null;

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT status FROM audition_calls WHERE audition_call_id = :id');
            $stmt->execute(['id' => $id]);
            $status = $stmt->fetchColumn();
            if (!$status) {
                return $this->backWithError('Audition call not found.');
            }
            if (!in_array($status, ['Draft', 'Approved'], true)) {
                return $this->backWithError('Only Draft or Approved calls may be edited.');
            }
            $stmt = $pdo->prepare(
                'UPDATE audition_calls SET title=:title, rpag_group=:rpag_group, talent_category_id=:category_id, request_note=:request_note,
                 approval_reference=:approval_reference, registration_opens_at=:opens, registration_closes_at=:closes,
                 audition_at=:audition_at, venue=:venue, publication_note=:publication_note,
                 selection_criteria=IF(:criteria_supplied, :criteria, selection_criteria),
                 evaluation_completion_rule=:completion_rule, minimum_evaluator_count=:minimum_count WHERE audition_call_id=:id'
            );
            $stmt->execute([
                'title' => $title, 'opens' => $opens, 'closes' => $closes, 'venue' => $venue ?: null,
                'rpag_group' => $group, 'request_note' => $requestNote ?: null,
                'category_id' => $categoryId,
                'approval_reference' => $approvalReference ?: null, 'audition_at' => $auditionAt,
                'publication_note' => $publicationNote ?: null, 'completion_rule' => $completionRule,
                'minimum_count' => $minimumEvaluatorCount, 'id' => $id,
                'criteria_supplied' => (int) $request->has('selection_criteria'), 'criteria' => $criteria ?: null,
            ]);
            flash_set('success', 'Audition call updated.');
        } else {
            $code = $this->nextCode($pdo);
            $stmt = $pdo->prepare(
                'INSERT INTO audition_calls (call_code,title,rpag_group,talent_category_id,request_note,approval_reference,registration_opens_at,
                 registration_closes_at,audition_at,venue,publication_note,evaluation_completion_rule,minimum_evaluator_count,selection_criteria,created_by)
                 VALUES (:code,:title,:rpag_group,:category_id,:request_note,:approval_reference,:opens,:closes,:audition_at,:venue,:publication_note,
                         :completion_rule,:minimum_count,:criteria,:created_by)'
            );
            $stmt->execute([
                'code' => $code, 'title' => $title, 'rpag_group' => $group, 'request_note' => $requestNote ?: null,
                'category_id' => $categoryId,
                'approval_reference' => $approvalReference ?: null, 'opens' => $opens, 'closes' => $closes,
                'audition_at' => $auditionAt, 'venue' => $venue ?: null, 'publication_note' => $publicationNote ?: null,
                'completion_rule' => $completionRule, 'minimum_count' => $minimumEvaluatorCount,
                'created_by' => $admin['user_id'], 'criteria' => $criteria ?: null,
            ]);
            $id = (int) $pdo->lastInsertId();
            $history = $pdo->prepare('INSERT INTO audition_call_history (audition_call_id,to_status,note,changed_by) VALUES (:id,"Draft",:note,:uid)');
            $history->execute(['id' => $id, 'note' => 'Audition call created.', 'uid' => $admin['user_id']]);
            flash_set('success', "Audition call {$code} created as Draft.");
        }

        return $this->backToDashboard();
    }

    public function transition(Request $request)
    {
        $pdo = getDB();
        $admin = current_user();
        $id = (int) $request->input('audition_call_id', 0);
        $to = trim((string) $request->input('to_status', ''));
        $note = trim((string) $request->input('note', ''));
        $stmt = $pdo->prepare('SELECT * FROM audition_calls WHERE audition_call_id = :id');
        $stmt->execute(['id' => $id]);
        $call = $stmt->fetch();

        if (!$call || !audition_call_can_transition($call['status'], $to)) {
            return $this->backWithError('That audition-call transition is not allowed.');
        }
        if ($note === '') {
            return $this->backWithError('An audit note or documentary reference is required for every transition.');
        }
        $decisionReference = null;
        if (in_array($to, ['Approved', 'Published'], true) && trim((string) ($call['approval_reference'] ?? '')) === '') {
            $decisionReference = trim((string) $request->input('approval_reference', ''));
            if ($decisionReference === '' || mb_strlen($decisionReference) > 180) {
                return $this->backWithError('Record the OCA decision reference (up to 180 characters) before approving or publishing the audition call.');
            }
        }
        if ($to === 'Published') {
            if (!$call['registration_opens_at'] || !$call['registration_closes_at'] || !$call['audition_at'] || !$call['venue']) {
                return $this->backWithError('Registration dates, audition schedule, and venue are required before publication.');
            }
            $assigned = $pdo->prepare('SELECT COUNT(*) FROM audition_call_evaluators WHERE audition_call_id = :id');
            $assigned->execute(['id' => $id]);
            if ((int) $assigned->fetchColumn() < 1) {
                return $this->backWithError('Assign at least one active trainer/evaluator before publication.');
            }
        }

        $replaceId = $request->input('replace_registration_id');
        if ($request->filled('replace_registration_id') && ($to !== 'Published'
            || !filter_var($replaceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            || (int) $replaceId === $id)) {
            return $this->backWithError('Choose an open registration at the same audition time.');
        }

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            if ($request->filled('replace_registration_id')) {
                $lock = $pdo->prepare('SELECT * FROM audition_calls WHERE audition_call_id IN (?, ?) ORDER BY audition_call_id FOR UPDATE');
                $lock->execute([$id, (int) $replaceId]);
                $locked = array_column($lock->fetchAll(), null, 'audition_call_id');
                $prior = $locked[(int) $replaceId] ?? null;
                $now = now()->getTimestamp();
                if (!$prior || ($locked[$id] ?? null) !== $call || !audition_can_replace_registration($call, $prior, $now)) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return $this->backWithError('Registration or schedule changed. Refresh the calls and check both times.');
                }

                // The deadline is inclusive. Keep Published status so trainers can still evaluate.
                $cutoff = date('Y-m-d H:i:s', $now - 1);
                $end = $pdo->prepare('UPDATE audition_calls SET registration_closes_at = ? WHERE audition_call_id = ?');
                $end->execute([$cutoff, $prior['audition_call_id']]);
                if ($end->rowCount() !== 1) {
                    throw new \RuntimeException('Could not end the previous registration.');
                }
                $original = $prior['registration_closes_at'] ?? 'none';
                $note .= " Ended registration for {$prior['call_code']} at {$cutoff} (previous deadline {$original}). Evaluations remain open.";
            }
            $stmt = $pdo->prepare(
                'UPDATE audition_calls SET status = :status,
                 approval_reference = CASE
                     WHEN TRIM(COALESCE(approval_reference, \'\')) = \'\' THEN COALESCE(:reference, approval_reference)
                     ELSE approval_reference
                 END
                 WHERE audition_call_id = :id AND status = :previous'
            );
            $stmt->execute(['status' => $to, 'reference' => $decisionReference, 'id' => $id, 'previous' => $call['status']]);
            if ($stmt->rowCount() === 0) {
                if ($ownsTransaction) $pdo->rollBack();
                return $this->backWithError('The audition call changed. Reload and review its current status.');
            }
            $stmt = $pdo->prepare('INSERT INTO audition_call_history (audition_call_id,from_status,to_status,note,changed_by) VALUES (:id,:from,:to,:note,:uid)');
            $stmt->execute(['id' => $id, 'from' => $call['status'], 'to' => $to, 'note' => $note, 'uid' => $admin['user_id']]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        flash_set('success', "Audition call moved to {$to}.");
        return $this->backToDashboard();
    }

    public function reschedule(Request $request)
    {
        $input = $request->validate([
            'audition_call_id' => 'required|integer|min:1',
            'original_at' => 'required|date_format:Y-m-d H:i:s',
            'new_time' => 'required|date_format:H:i',
        ]);
        $id = (int) $input['audition_call_id'];
        $adminId = current_user()['user_id'];

        $error = DB::transaction(function () use ($id, $input, $adminId) {
            $query = DB::table('audition_calls')->where('audition_call_id', $id);
            $call = (clone $query)->lockForUpdate()->first();
            if (!$call || $call->audition_at !== $input['original_at']) {
                return 'The schedule changed. Refresh the audition list.';
            }
            // Include archived applications. Never move a slot with prior submissions.
            if (DB::table('applications')->where('audition_call_id', $id)->lockForUpdate()->first(['application_id'])) {
                return 'This audition already has submissions. Its schedule was left unchanged.';
            }

            $busy = DB::table('audition_call_evaluators as assigned')
                ->join('audition_call_evaluators as other', 'other.trainer_id', '=', 'assigned.trainer_id')
                ->join('audition_calls as c', 'c.audition_call_id', '=', 'other.audition_call_id')
                ->where('assigned.audition_call_id', $id)->where('c.audition_call_id', '<>', $id)
                ->whereNotIn('c.status', ['Closed', 'Rejected'])
                ->whereDate('c.audition_at', substr($input['original_at'], 0, 10))
                ->lockForUpdate()->pluck('c.audition_at')->all();
            $target = audition_replacement_time((array) $call, $input['new_time'], $busy, now()->getTimestamp());
            if (!$target) {
                return 'Check the current overlap and choose a free time after registration ends.';
            }

            $query->update(['audition_at' => $target]);
            DB::table('audition_call_history')->insert([
                'audition_call_id' => $id, 'from_status' => 'Published', 'to_status' => 'Published',
                'changed_by' => $adminId,
                'note' => "Evaluator overlap resolved. Schedule changed from {$call->audition_at} to {$target} PHT.",
            ]);
            return null;
        }, 3);
        if ($error) {
            return $this->backWithError($error);
        }
        flash_set('success', 'Audition time updated. The registration deadline is unchanged.');
        return $this->backToDashboard();
    }

    public function assignEvaluator(Request $request)
    {
        $pdo = getDB();
        $admin = current_user();
        $callId = (int) $request->input('audition_call_id', 0);
        $trainerId = (int) $request->input('trainer_id', 0);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM audition_calls WHERE audition_call_id=:call AND status <> 'Closed'");
        $stmt->execute(['call' => $callId]);
        $trainer = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id=:trainer AND role='trainer' AND status='active'");
        $trainer->execute(['trainer' => $trainerId]);
        if (!(int) $stmt->fetchColumn() || !(int) $trainer->fetchColumn()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Select a valid open audition call and active trainer/evaluator.'], 422);
            }
            return $this->backWithError('Select a valid open call and active trainer.');
        }
        $availability = collect(audition_trainer_availability($pdo, $callId))->firstWhere('trainerId', $trainerId);
        $conflictCallCodes = $availability['conflictCallCodes'] ?? [];
        $stmt = $pdo->prepare(
            'INSERT INTO audition_call_evaluators (audition_call_id,trainer_id,assigned_by) VALUES (:call,:trainer,:admin)
             ON DUPLICATE KEY UPDATE assigned_by=VALUES(assigned_by), assigned_at=CURRENT_TIMESTAMP'
        );
        $stmt->execute(['call' => $callId, 'trainer' => $trainerId, 'admin' => $admin['user_id']]);

        if ($request->expectsJson()) {
            $trainer = $pdo->prepare("SELECT user_id, CONCAT(first_name, ' ', last_name) AS trainer_name FROM users WHERE user_id=:trainer");
            $trainer->execute(['trainer' => $trainerId]);
            $assignedTrainer = $trainer->fetch();

            return response()->json([
                'success' => true,
                'assignment' => [
                    'trainerId' => (int) $assignedTrainer['user_id'],
                    'trainerName' => $assignedTrainer['trainer_name'],
                    'hasScheduleConflict' => count($conflictCallCodes) > 0,
                    'conflictCallCodes' => $conflictCallCodes,
                ],
                'advisory' => $conflictCallCodes
                    ? 'Assigned with a possible ARTEMIS schedule overlap: ' . implode(', ', $conflictCallCodes) . '. OCA remains responsible for confirming availability.'
                    : null,
            ]);
        }

        flash_set('success', $conflictCallCodes
            ? 'Evaluator assignment saved. Possible schedule overlap recorded for OCA review.'
            : 'Evaluator assignment saved.');
        return $this->backToDashboard();
    }

    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    private function nextCode(\PDO $pdo): string
    {
        $prefix = 'AUD-' . date('Y') . '-';
        $stmt = $pdo->prepare('SELECT MAX(CAST(SUBSTRING(call_code, 10) AS UNSIGNED)) FROM audition_calls WHERE call_code LIKE :prefix');
        $stmt->execute(['prefix' => $prefix . '%']);
        return $prefix . str_pad((string) (((int) $stmt->fetchColumn()) + 1), 3, '0', STR_PAD_LEFT);
    }

    private function backWithError(string $message)
    {
        flash_set('error', $message);
        return $this->backToDashboard();
    }

    private function backToDashboard()
    {
        return redirect()->route('admin.dashboard', ['section' => 'audition-calls']);
    }
}
