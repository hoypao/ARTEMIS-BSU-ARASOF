<?php

const ARTEMIS_AUDITION_VIDEO_CORRECTION_REQUESTED = 'audition_video_correction_requested';
const ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED = 'audition_replacement_submitted';
const ARTEMIS_AUDITION_REPLACEMENT_READY = 'audition_replacement_ready';
const ARTEMIS_AUDITION_RESULT_RELEASED = 'audition_result_released';

const ARTEMIS_AUDITION_CALL_TRANSITIONS = [
    'Draft' => ['Endorsed for Approval'],
    'Endorsed for Approval' => ['Approved', 'Rejected'],
    'Approved' => ['Published'],
    'Published' => ['Closed'],
    'Rejected' => ['Draft'],
    'Closed' => [],
];

function audition_call_can_transition(string $from, string $to): bool
{
    return in_array($to, ARTEMIS_AUDITION_CALL_TRANSITIONS[$from] ?? [], true);
}

function audition_call_accepts_registration(array $call, ?int $at = null): bool
{
    if (($call['status'] ?? null) !== 'Published') {
        return false;
    }

    $at ??= now()->getTimestamp();
    $opens = !empty($call['registration_opens_at']) ? strtotime($call['registration_opens_at']) : null;
    $closes = !empty($call['registration_closes_at']) ? strtotime($call['registration_closes_at']) : null;

    return ($opens === null || $opens <= $at) && ($closes === null || $closes >= $at);
}

/** Resolve an evaluator clash by moving an empty call on its original date. */
function audition_replacement_time(array $call, string $time, array $busyTimes, int $now): ?string
{
    $current = $call['audition_at'] ?? null;
    if (!$current || !audition_call_accepts_registration($call, $now)
        || strtotime($current) <= $now || !in_array($current, $busyTimes, true)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) {
        return null;
    }

    $target = substr($current, 0, 10).' '.$time.':00';
    if (in_array($target, $busyTimes, true) || strtotime($target) <= $now
        || (!empty($call['registration_closes_at']) && $target <= $call['registration_closes_at'])) {
        return null;
    }

    return $target;
}

/** Only an immediately available call at the same time can take over registration. */
function audition_can_replace_registration(array $next, array $previous, int $at): bool
{
    if ($next['status'] !== 'Approved' || empty($next['audition_at'])
        || $next['audition_at'] !== $previous['audition_at']
        || strtotime($next['audition_at']) <= $at
        || !audition_call_accepts_registration($previous, $at)
        || (!empty($previous['registration_opens_at']) && strtotime($previous['registration_opens_at']) >= $at)) {
        return false;
    }

    $next['status'] = 'Published';
    return audition_call_accepts_registration($next, $at);
}

/** Present the registered discipline and time together, even for calls with identical titles. */
function student_audition_label(array $call, ?string $categoryName): array
{
    $category = trim((string) $categoryName);
    $group = trim((string) $call['rpag_group']);
    $title = trim($call['title']);
    // Some directory names already include the performing group in parentheses.
    $suffix = " ($group)";
    if ($group !== '' && str_ends_with($category, $suffix)) {
        $category = substr($category, 0, -strlen($suffix));
    }
    if ($category !== '' && in_array(mb_strtolower($title), [mb_strtolower($category), mb_strtolower($category.' Audition')], true)) {
        $title = '';
    }
    $time = format_date($call['audition_at'], 'g:i A');
    $date = format_date($call['audition_at']);
    if ($group === $categoryName) {
        $group = '';
    }

    return [
        'category' => $category,
        'time' => $time,
        'date' => $date,
        'group' => $group,
        'title' => $title,
        'option' => implode(' · ', array_filter([$category ?: $title, $time, $call['call_code'], $date, $category ? $title : '', $group])),
    ];
}

/** Read one panel's evidence counts or the panels currently with trainers or OCA. */
function audition_evaluation_panels(\PDO $pdo, ?int $applicationId = null): array
{
    $scope = $applicationId === null
        ? "t.code = 'audition_recruitment' AND a.current_stage IN (3, 4) AND a.status = 'Evaluation' AND a.audition_call_id IS NOT NULL
            AND EXISTS (SELECT 1 FROM users student WHERE student.user_id = a.user_id AND student.graduation_archived_at IS NULL)"
        : 'a.application_id = :application_id';
    $stmt = $pdo->prepare(
        "SELECT a.application_id, a.application_code, a.audition_video_revision, a.audition_call_id,
                c.evaluation_completion_rule AS completion_rule,
                c.minimum_evaluator_count,
                COUNT(e.trainer_id) AS assigned_count,
                COUNT(r.rating_id) AS completed_count,
                MAX(r.rated_at) AS last_rated_at,
                MAX(v.document_id) AS current_video_id, MAX(i.video_duration_seconds) AS video_seconds,
                MAX(i.video_findings) AS video_findings, MAX(i.updated_at) AS ai_updated_at
         FROM applications a
         JOIN application_types t ON t.type_id = a.type_id
         LEFT JOIN audition_intelligence_assessments i ON i.application_id = a.application_id
             AND i.consent_at IS NOT NULL AND i.video_status = 'AI Scored'
         LEFT JOIN application_documents v ON v.document_id = i.dance_video_document_id
             AND v.application_id = a.application_id AND v.superseded_at IS NULL
         LEFT JOIN audition_calls c ON c.audition_call_id = a.audition_call_id
         LEFT JOIN audition_call_evaluators e ON e.audition_call_id = c.audition_call_id
         LEFT JOIN audition_ratings r ON r.application_id = a.application_id
             AND r.trainer_id = e.trainer_id AND r.video_revision = a.audition_video_revision
             AND r.decision IN ('Pass', 'Fail')
         WHERE $scope
         GROUP BY a.application_id, a.application_code, a.audition_video_revision, a.audition_call_id,
                  c.evaluation_completion_rule, c.minimum_evaluator_count"
    );
    $stmt->execute($applicationId === null ? [] : ['application_id' => $applicationId]);
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $f = json_decode($row['video_findings'] ?? '', true);
        $row['automatic_score'] = is_array($f) ? \App\Services\AuditionScore::automaticRating(
            $f, (float) $row['video_seconds'], (int) $row['audition_video_revision'], (int) $row['current_video_id']
        ) : null;
        unset($row['video_findings']);
    }
    return $rows;
}

/** @return array{complete:bool,rule:string,ruleLabel:string,assignedCount:int,completedCount:int,requiredCount:int,missingCount:int,message:string} */
function audition_evaluation_panel_state(array $row): array
{
    $rule = in_array($row['completion_rule'] ?? '', ['all_assigned', 'minimum_count'], true)
        ? $row['completion_rule']
        : 'all_assigned';
    $assigned = (int) ($row['assigned_count'] ?? 0);
    $completed = (int) ($row['completed_count'] ?? 0);
    if (!empty($row['audition_call_id']) && isset($row['automatic_score'])) {
        return [
            'complete' => true, 'rule' => 'automatic_dance', 'ruleLabel' => 'Dance · 5 criteria × 20 points',
            'assignedCount' => $assigned, 'completedCount' => $completed, 'requiredCount' => 0, 'missingCount' => 0,
            'automaticScore' => $row['automatic_score'],
            'message' => 'AI rating complete ('.$row['automatic_score'].'/100). OCA records the final decision.',
        ];
    }
    $required = $rule === 'minimum_count'
        ? max(1, (int) ($row['minimum_evaluator_count'] ?? 1))
        : $assigned;
    $complete = !empty($row['audition_call_id'])
        && $assigned > 0
        && $assigned >= $required
        && $completed >= $required;
    $missing = max(0, $required - $completed);
    $ruleLabel = $rule === 'minimum_count'
        ? "Minimum {$required} completed evaluations"
        : 'All assigned evaluators must complete';

    if (empty($row['audition_call_id'])) {
        $message = 'Link the application to an audition call before evaluation.';
    } elseif ($assigned === 0) {
        $message = 'Assign at least one trainer/evaluator before evaluation.';
    } elseif ($assigned < $required) {
        $message = "Assign at least {$required} evaluators for this call's completion rule.";
    } elseif (!$complete) {
        $message = $required === 1
            ? 'At least one assigned trainer/evaluator rating is required before the OCA decision.'
            : "Waiting for {$missing} more assigned evaluator" . ($missing === 1 ? '' : 's') . ' to submit a result.';
    } else {
        $message = "Panel complete: {$completed} of {$required} required evaluations recorded.";
    }

    return [
        'complete' => $complete,
        'rule' => $rule,
        'ruleLabel' => $ruleLabel,
        'assignedCount' => $assigned,
        'completedCount' => $completed,
        'requiredCount' => $required,
        'missingCount' => $missing,
        'message' => $message,
    ];
}

/** Completion gate shared by the OCA review and result release actions. */
function audition_evaluation_completion(\PDO $pdo, int $applicationId): array
{
    return audition_evaluation_panel_state(audition_evaluation_panels($pdo, $applicationId)[0] ?? []);
}

/**
 * Return active trainers with advisory overlap information derived from
 * recorded audition-call schedules. An overlap never blocks OCA assignment;
 * it only helps the office confirm the trainer's actual availability.
 *
 * This is deliberately an operational conflict check, not a claim about the
 * trainer's complete personal calendar. ARTEMIS only reports what its own
 * records can verify.
 *
 * @return array<int, array<string, mixed>>
 */
function audition_trainer_availability(\PDO $pdo, int $callId): array
{
    $stmt = $pdo->prepare('SELECT audition_call_id, audition_at FROM audition_calls WHERE audition_call_id = :id');
    $stmt->execute(['id' => $callId]);
    $call = $stmt->fetch();
    if (!$call) return [];

    $stmt = $pdo->prepare(
        "SELECT u.user_id, u.first_name, u.last_name,
                EXISTS(
                    SELECT 1 FROM audition_call_evaluators current_assignment
                    WHERE current_assignment.audition_call_id = :assigned_call
                      AND current_assignment.trainer_id = u.user_id
                ) AS assigned_to_call,
                GROUP_CONCAT(DISTINCT conflict_call.call_code ORDER BY conflict_call.call_code SEPARATOR ', ') AS conflict_call_codes
         FROM users u
         LEFT JOIN audition_call_evaluators conflict_assignment
           ON conflict_assignment.trainer_id = u.user_id
          AND conflict_assignment.audition_call_id <> :conflict_call
         LEFT JOIN audition_calls conflict_call
           ON conflict_call.audition_call_id = conflict_assignment.audition_call_id
          AND conflict_call.status NOT IN ('Closed', 'Rejected')
          AND :audition_at IS NOT NULL
          AND conflict_call.audition_at = :audition_at_match
         WHERE u.role = 'trainer' AND u.status = 'active'
         GROUP BY u.user_id, u.first_name, u.last_name
         ORDER BY u.last_name, u.first_name"
    );
    $stmt->execute([
        'assigned_call' => $callId,
        'conflict_call' => $callId,
        'audition_at' => $call['audition_at'],
        'audition_at_match' => $call['audition_at'],
    ]);

    return array_map(function (array $trainer) use ($call): array {
        $conflicts = $trainer['conflict_call_codes']
            ? array_values(array_filter(array_map('trim', explode(',', $trainer['conflict_call_codes']))))
            : [];
        return [
            'trainerId' => (int) $trainer['user_id'],
            'trainerName' => trim($trainer['first_name'] . ' ' . $trainer['last_name']),
            'assigned' => (bool) $trainer['assigned_to_call'],
            'scheduleRecorded' => !empty($call['audition_at']),
            'available' => !empty($call['audition_at']) && !$conflicts,
            'conflictCallCodes' => $conflicts,
        ];
    }, $stmt->fetchAll());
}

/** Policy-neutral integrity guard for an evaluator's existing recommendation. */
function audition_rating_lock_reason(array $application): ?string
{
    if (($application['status'] ?? null) === 'Archived') {
        return 'Archived auditions are read-only.';
    }
    if (($application['status'] ?? null) === 'Incomplete') {
        return 'Waiting for the student to submit the requested correction.';
    }
    if (in_array($application['status'] ?? null, ['Approved', 'Rejected'], true)) {
        return 'This application already has a released final result. Its evaluator record is locked for audit integrity.';
    }
    if (isset($application['current_stage']) && (int) $application['current_stage'] < 3) {
        return 'Waiting for OCA to move this application to Trainer Evaluation.';
    }
    if (isset($application['current_stage']) && (int) $application['current_stage'] > 3) {
        return 'Trainer Evaluation is complete. The recorded recommendation is now with OCA for decision and release.';
    }
    if (($application['audition_call_id'] ?? null) !== null && ($application['call_status'] ?? null) !== 'Published') {
        return 'Ratings may only be recorded while the linked audition call is Published.';
    }
    return null;
}
