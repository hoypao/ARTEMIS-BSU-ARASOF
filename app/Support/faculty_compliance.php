<?php
/**
 * Faculty Non-Compliance Pattern Flag (BatStateU-WI-OCA-09). The work
 * instruction's escalation rule — a first violation gets a written warning
 * from the College Dean, a repeated violation goes to a Grievance Board
 * chaired by the Head of HRMO — is encoded here so a repeat offender is
 * flagged automatically instead of relying on OCA staff to recall or
 * manually tally prior complaints against the same faculty member.
 */

function determine_escalation_level(PDO $pdo, string $facultyName, ?string $college = null): string
{
    $sql = "SELECT COUNT(*) FROM faculty_noncompliance_complaints
            WHERE LOWER(TRIM(faculty_name)) = LOWER(TRIM(:name))
              AND status <> 'Invalid - Closed'
              AND COALESCE(validity_decision, 'Pending') <> 'Invalid'";
    $params = ['name' => $facultyName];
    if ($college !== null) {
        $sql .= ' AND LOWER(TRIM(college)) = LOWER(TRIM(:college))';
        $params['college'] = $college;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $priorCount = (int) $stmt->fetchColumn();
    return $priorCount >= 1 ? 'Repeated Violation' : 'First Violation';
}

/**
 * Workflow states taken from BatStateU-WI-OCA-09. The Chancellor and HRMO
 * Grievance Board remain external actors: ARTEMIS records their referral and
 * outcome, but never represents a Dean or OCA user as having formed the board.
 *
 * @return list<string>
 */
function faculty_compliance_statuses(): array
{
    return [
        'Submitted',
        'OCA Review',
        'Endorsed to Dean',
        'Dean Review',
        'Invalid - Closed',
        'Under Investigation',
        'Written Warning Issued',
        'Referred to Chancellor',
        'Grievance Board',
        'Decision Communicated',
        'Resolved',
    ];
}

function faculty_compliance_is_complete(string $status): bool
{
    return in_array($status, ['Invalid - Closed', 'Written Warning Issued', 'Decision Communicated', 'Resolved'], true);
}

function faculty_compliance_is_dean_actionable(array $complaint): bool
{
    $status = $complaint['status'] ?? 'Submitted';

    // Submitted is retained here for pre-workflow records created before the
    // endorsement fields existed. New complaints become visible/actionable to
    // the Dean only after OCA endorsement.
    if (in_array($status, ['Submitted', 'Endorsed to Dean', 'Dean Review'], true)) {
        return true;
    }

    if ($status === 'Under Investigation') {
        return true;
    }

    return in_array($status, ['Referred to Chancellor', 'Grievance Board'], true);
}

/** Record an immutable case event for monitoring and accountability. */
function record_faculty_compliance_history(
    PDO $pdo,
    int $complaintId,
    ?int $actorId,
    string $action,
    ?string $fromStatus,
    string $toStatus,
    ?string $notes = null
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO faculty_noncompliance_history
            (complaint_id, actor_id, action, from_status, to_status, notes)
         VALUES (:complaint_id, :actor_id, :action, :from_status, :to_status, :notes)'
    );
    $stmt->execute([
        'complaint_id' => $complaintId,
        'actor_id' => $actorId,
        'action' => $action,
        'from_status' => $fromStatus,
        'to_status' => $toStatus,
        'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
    ]);
}

function escalation_recommended_action(string $level): string
{
    return $level === 'Repeated Violation'
        ? "Escalate to a Grievance Board chaired by the Head of HRMO, per the Chancellor's directive (WI-OCA-09; Art. V Sec. 16-A.2)."
        : 'Issue a written warning from the College Dean (WI-OCA-09; Art. V Sec. 16-A.1).';
}
