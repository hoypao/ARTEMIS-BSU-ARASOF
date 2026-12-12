<?php

use Illuminate\Support\Facades\Schema;

function qeo_evidence_verification_available(): bool
{
    return Schema::hasColumns('qeo_measurements', ['verification_status', 'verified_by', 'verified_at']);
}

/**
 * Live QEO tracker for all 13 objectives in BatStateU-QEO-OCA-03.
 * System-owned records are calculated directly. Objectives 9-13 require an
 * evidence record so missing surveys/incident logs never appear as good zeros.
 */
function compute_qeo_kpis(PDO $pdo, ?bool $verificationAvailable = null): array
{
    $verificationAvailable ??= qeo_evidence_verification_available();
    $asOf = now('Asia/Manila')->toImmutable();
    $year = $asOf->year;
    $paceFraction = $asOf->dayOfYear / $asOf->daysInYear;
    $period = [
        'start' => $asOf->startOfYear()->toDateString(),
        'end' => $asOf->addDay()->toDateString(),
    ];
    $closedMonths = $asOf->month - 1;
    $monthStart = $asOf->startOfMonth()->toDateString();

    $defs = [
        'stipend' => ['objective' => 1, 'label' => 'Stipend Recipients', 'citation' => 'QEO Obj. 1 (Semi-Annual) / Art. IX Sec. 29', 'target' => 20, 'mode' => 'count', 'sql' => "SELECT COUNT(DISTINCT a.user_id) FROM stipend_disbursements d JOIN applications a ON a.application_id=d.application_id WHERE d.status='Released' AND NULLIF(TRIM(d.payment_reference),'') IS NOT NULL AND d.payment_date>=:start AND d.payment_date<:end"],
        'pathfit' => ['objective' => 2, 'label' => 'PATHFit Exemptions Granted', 'citation' => 'QEO Obj. 2 (Semi-Annual) / Art. X Sec. 38', 'target' => 20, 'mode' => 'count', 'sql' => "SELECT COUNT(*) FROM benefit_records WHERE benefit_type='PATHFit Exemption' AND granted_at>=:start AND granted_at<:end"],
        'bantog' => ['objective' => 3, 'label' => 'BANTOG Recognitions Granted', 'citation' => 'QEO Obj. 3 (Annual) / Art. VIII Sec. 26', 'target' => 30, 'mode' => 'count', 'sql' => "SELECT COUNT(DISTINCT user_id) FROM benefit_records WHERE benefit_type='BANTOG Recognition' AND status<>'Revoked' AND granted_at>=:start AND granted_at<:end"],
        'equipment' => ['objective' => 4, 'label' => 'Equipment & Materials Procurement Rate', 'citation' => 'QEO Obj. 4 (Annual) / Art. VII Sec. 20', 'target' => 100, 'mode' => 'percentage', 'sql' => "SELECT 100 * SUM(CASE WHEN status='Delivered' AND NULLIF(TRIM(delivery_reference),'') IS NOT NULL THEN quantity ELSE 0 END) / NULLIF(SUM(quantity),0) FROM procurement_requests WHERE status NOT IN ('Draft','Cancelled') AND NULLIF(TRIM(ppmp_reference),'') IS NOT NULL AND requested_at>=:start AND requested_at<:end"],
        'trainers' => ['objective' => 5, 'label' => 'Trainers / Resource Persons Engaged', 'citation' => 'QEO Obj. 5 (Annual) / Art. VI Sec. 17-18', 'target' => 15, 'mode' => 'count', 'sql' => "SELECT COUNT(DISTINCT professional_name) FROM (SELECT CAST(LOWER(TRIM(CONCAT(u.first_name,' ',u.last_name))) AS BINARY) professional_name,e.start_date engaged_at FROM trainer_service_engagements e JOIN users u ON u.user_id=e.trainer_user_id WHERE e.status IN ('Approved','Active','Completed') UNION ALL SELECT CAST(LOWER(TRIM(person_name)) AS BINARY),activity_date FROM activity_honoraria WHERE role='Resource Person') q WHERE engaged_at>=:start AND engaged_at<:end"],
        'competitions' => ['objective' => 6, 'label' => 'Cultural Competitions Participated', 'citation' => 'QEO Obj. 6 (Annual)', 'target' => 10, 'mode' => 'count', 'sql' => "SELECT COUNT(*) FROM events WHERE status='Completed' AND event_type LIKE '%Competition%' AND COALESCE(event_end_date,event_date)>=:start AND COALESCE(event_end_date,event_date)<:end"],
        'seminars' => ['objective' => 7, 'label' => 'Culture & Arts Seminars/Workshops Conducted', 'citation' => 'QEO Obj. 7 (Annual)', 'target' => 2, 'mode' => 'count', 'sql' => "SELECT COUNT(*) FROM events WHERE status='Completed' AND (event_type LIKE '%Seminar%' OR event_type LIKE '%Workshop%') AND COALESCE(event_end_date,event_date)>=:start AND COALESCE(event_end_date,event_date)<:end"],
        'conferences' => ['objective' => 8, 'label' => 'Culture & Arts Conferences Participated', 'citation' => 'QEO Obj. 8 (Annual)', 'target' => 1, 'mode' => 'count', 'sql' => "SELECT COUNT(*) FROM events WHERE status='Completed' AND event_type LIKE '%Conference%' AND COALESCE(event_end_date,event_date)>=:start AND COALESCE(event_end_date,event_date)<:end"],
        'winning_categories' => ['objective' => 9, 'label' => 'Winning Categories', 'citation' => 'QEO Obj. 9 (Annual)', 'target' => 75, 'mode' => 'evidence_percentage'],
        'delegate_safety' => ['objective' => 10, 'label' => 'Delegates Without Accident', 'citation' => 'QEO Obj. 10 (Annual)', 'target' => 100, 'mode' => 'evidence_percentage'],
        'satisfaction' => ['objective' => 11, 'label' => 'Stakeholder Satisfaction', 'citation' => 'QEO Obj. 11 (Semi-Annual)', 'target' => 98, 'mode' => 'evidence_percentage'],
        'complaints' => ['objective' => 12, 'label' => 'Valid Customer Complaints', 'citation' => 'QEO Obj. 12 (Monthly)', 'target' => 0, 'mode' => 'evidence_zero'],
        'privacy_breaches' => ['objective' => 13, 'label' => 'Data-Privacy Breaches', 'citation' => 'QEO Obj. 13 (Monthly)', 'target' => 0, 'mode' => 'evidence_zero'],
    ];

    $verification = [
        1 => [1, 'Semi-Annual', 'Endorsement letter', 'Verify stipend releases against the endorsed recipients.'],
        2 => [1, 'Semi-Annual', 'Endorsement letter', 'Verify the retained exemption records against endorsed approvals.'],
        3 => [1, 'Annual', 'Endorsement letter and certificate of recognition', 'Include faculty and employees from the official BANTOG register when reviewing this portal count.'],
        4 => [2, 'Annual', 'Approved Project Procurement Management Plan (PPMP) and Inspection and Acceptance Report', 'Record required quantities from the PPMP in Equipment & Materials. Record accepted deliveries using the inspection report reference and verify the accepted quantities against the request.'],
        5 => [2, 'Annual', 'Accomplishment report and certificate of appreciation', 'Verify professional artists against the engagement and activity records.'],
        6 => [2, 'Annual', 'Invitation letter and accomplishment report', 'Confirm OCA participation and the competition classification for each recorded event.'],
        7 => [3, 'Annual', 'Approved letter, accomplishment report, and attendance sheets or training certificates', 'Confirm that OCA conducted each activity.'],
        8 => [3, 'Annual', 'Attendance sheets', 'Confirm OCA attendance and the language, culture, or arts topic for each conference.'],
        9 => [3, 'Annual', 'OCA accomplishment report with competition results', 'Record categories won and total categories joined for the same reporting period. Confirm the working formula with OCA before formal reporting.'],
        10 => [3, 'Annual', 'Official delegate list and supporting safety or incident summary', 'Record total delegates and delegates without an accident. Confirm the accident-free numerator with OCA before formal reporting.'],
        11 => [4, 'Semi-Annual', 'Customer Satisfaction Measurement results', 'Record the count of ratings of satisfactory or higher and the total valid responses for the same survey period.'],
        12 => [4, 'Monthly', 'Monthly OCA customer complaint register, with formal written complaints or NCAR where applicable', 'Record each validated complaint count once. Use the last day of the month and its register reference to confirm zero complaints.'],
        13 => [6, 'Monthly', 'Monthly privacy incident register, with formal written complaints or incident reports where applicable', 'Record each confirmed breach count once. Use the last day of the month and its register reference to confirm zero breaches.'],
    ];

    // Imported reference targets are distinct from measured accomplishments.
    // Keep the retained PATHFit definition unchanged while that module is on hold.
    $referenceQuery = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $referenceQuery->execute(['oca_policy_reference_data']);
    $reference = json_decode((string) ($referenceQuery->fetchColumn() ?: ''), true);
    foreach (is_array($reference['qeo_target_reference'] ?? null) ? $reference['qeo_target_reference'] : [] as $target) {
        if ($year !== 2026 || !is_array($target) || !empty($target['import_hold'])
            || ($target['period'] ?? '') !== 'January-December '.$year
            || ($target['source_id'] ?? '') !== 'qeo2026') {
            continue;
        }
        foreach ($defs as &$def) {
            if ($def['objective'] === 2 || $def['objective'] !== ($target['objective'] ?? null)) {
                continue;
            }
            $value = $target['target'] ?? null;
            $frequency = $target['monitoring_frequency'] ?? '';
            $percentage = str_contains($def['mode'], 'percentage');
            $valid = is_numeric($value) && is_finite((float) $value)
                && ($def['mode'] === 'evidence_zero' ? (float) $value === 0.0 : (float) $value > 0)
                && (!$percentage || (float) $value <= 100);
            if ($valid && in_array($frequency, ['Annual', 'Semi-Annual', 'Monthly'], true)) {
                $def['target'] = (float) $value;
                $def['monitoring_frequency'] = $frequency;
                $def['target_source'] = 'BatStateU-QEO-OCA-03 (2026), page '.(int) ($target['pdf_page'] ?? 0);
            }
        }
        unset($def);
    }

    $metrics = [];
    foreach ($defs as $key => $def) {
        [$page, $frequency, $documents, $verificationNote] = $verification[$def['objective']];
        $def += [
            'monitoring_frequency' => $frequency,
            'target_source' => $year === 2026 ? "BatStateU-QEO-OCA-03 (2026), Rev. 05, page $page" : 'Configured target',
        ];
        $def['verification_documents'] = $documents;
        $def['verification_note'] = $verificationNote;
        $actual = null;
        $hasEvidence = true;
        $coveredMonths = null;
        $missingMonths = [];
        if (isset($def['sql'])) {
            $stmt = $pdo->prepare($def['sql']);
            $stmt->execute($period);
            $raw = $stmt->fetchColumn();
            $hasEvidence = $raw !== false && $raw !== null;
            $actual = $hasEvidence ? (float) $raw : null;
        } else {
            $evidenceQuery = 'SELECT COUNT(*) evidence_count, SUM(numerator) numerator, SUM(denominator) denominator,
                GROUP_CONCAT(DISTINCT CASE WHEN measurement_date<:month_start AND measurement_date=LAST_DAY(measurement_date)
                    THEN MONTH(measurement_date) END) documented_months
                FROM qeo_measurements WHERE objective_number=:objective AND measurement_date>=:start AND measurement_date<:end';
            if ($verificationAvailable) {
                $evidenceQuery .= " AND verification_status IN ('Verified', 'Legacy')";
            }
            $stmt = $pdo->prepare($evidenceQuery);
            $stmt->execute($period + ['objective' => $def['objective'], 'month_start' => $monthStart]);
            $record = $stmt->fetch();
            if ($def['mode'] === 'evidence_zero') {
                $documentedMonths = $record['documented_months'] === null ? [] : explode(',', $record['documented_months']);
                $coveredMonths = count($documentedMonths);
                if ($closedMonths > 0) {
                    foreach (array_diff(range(1, $closedMonths), $documentedMonths) as $missingMonth) {
                        $missingMonths[] = $asOf->startOfYear()->addMonths($missingMonth - 1)->format('M');
                    }
                }
            }
            $hasEvidence = (int) ($record['evidence_count'] ?? 0) > 0;
            if ($hasEvidence && $def['mode'] === 'evidence_percentage') {
                $denominator = (int) ($record['denominator'] ?? 0);
                $actual = $denominator > 0 ? (float) (100 * (int) $record['numerator'] / $denominator) : null;
                $hasEvidence = $actual !== null;
            } elseif ($hasEvidence) {
                $actual = (float) $record['numerator'];
            }
        }

        if (!$hasEvidence) {
            $status = 'Awaiting Evidence';
            $pctOfTarget = 0;
            $projected = null;
            $expectedByNow = $def['target'] === 0 ? 0 : round($def['target'] * $paceFraction, 1);
        } elseif ($def['mode'] === 'evidence_zero') {
            $status = $actual > 0 ? 'Action Required' : ($closedMonths > 0 && $coveredMonths >= $closedMonths ? 'On Target' : 'Awaiting Evidence');
            $pctOfTarget = $status === 'On Target' ? 100 : 0;
            $projected = $actual;
            $expectedByNow = 0;
        } elseif (str_contains($def['mode'], 'percentage')) {
            $status = $actual >= $def['target'] ? 'On/Ahead of Target' : ($actual >= $def['target'] * .75 ? 'Slightly Behind' : 'Behind Target');
            $pctOfTarget = min(100, round($actual / $def['target'] * 100, 1));
            $projected = $actual;
            $expectedByNow = $def['target'];
        } else {
            $expectedByNow = round($def['target'] * $paceFraction, 1);
            $status = match (true) {
                $actual >= $def['target'] => 'On/Ahead of Target',
                $actual >= $expectedByNow => 'On/Ahead of Pace',
                $actual >= $expectedByNow * .75 => 'Slightly Behind',
                default => 'Behind Pace',
            };
            $pctOfTarget = round($actual / $def['target'] * 100, 1);
            $projected = $paceFraction > 0 ? round($actual / $paceFraction) : $actual;
        }

        $metrics[$key] = $def + ['actual' => $actual, 'hasEvidence' => $hasEvidence, 'pctOfTarget' => $pctOfTarget, 'projectedYearEnd' => $projected, 'expectedByNow' => $expectedByNow, 'status' => $status, 'unit' => str_contains($def['mode'], 'percentage') ? '%' : '', 'covered_months' => $coveredMonths, 'closed_months' => $coveredMonths === null ? null : $closedMonths, 'missing_months' => $missingMonths];
    }

    return ['year' => $year, 'as_of' => $asOf->toDateString(), 'paceFraction' => round($paceFraction * 100, 1), 'metrics' => $metrics];
}
