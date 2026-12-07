<?php

/**
 * Explainable administrative-optimization helpers.
 *
 * These are internal service targets, not new policy deadlines. They turn the
 * timestamps ARTEMIS already records into queue-aging and turnaround signals
 * while leaving every final decision with the authorized human reviewer.
 */

const ARTEMIS_DECISION_SUPPORT_VERSION = 'ARTEMIS-RULES-2026.09';

const ARTEMIS_APPLICATION_SERVICE_TARGET_DAYS = [
    'Pending' => 2,
    'Under Review' => 3,
    'Evaluation' => 5,
];

/**
 * @param array<int, array{pass: bool|null}> $checks
 * @return array{known: int, unknown: int, passed: int, failed: int, total: int, evidenceCoverage: int, confidenceLabel: string}
 */
function summarize_decision_evidence(array $checks): array
{
    $total = count($checks);
    $known = 0;
    $passed = 0;
    $failed = 0;

    foreach ($checks as $check) {
        $pass = $check['pass'] ?? null;
        if ($pass === true) {
            $known++;
            $passed++;
        } elseif ($pass === false) {
            $known++;
            $failed++;
        }
    }

    $unknown = max(0, $total - $known);
    $coverage = $total > 0 ? (int) round(($known / $total) * 100) : 0;
    $label = match (true) {
        $total === 0 => 'Not available',
        $coverage >= 80 => 'High evidence coverage',
        $coverage >= 50 => 'Moderate evidence coverage',
        default => 'Limited evidence coverage',
    };

    return [
        'known' => $known,
        'unknown' => $unknown,
        'passed' => $passed,
        'failed' => $failed,
        'total' => $total,
        'evidenceCoverage' => $coverage,
        'confidenceLabel' => $label,
    ];
}

/** Difference between the strongest and next-best talent score. */
function talent_ranking_confidence(array $ranked): array
{
    if ($ranked === []) {
        return ['label' => 'No evidence', 'margin' => null, 'requiresHumanReview' => true];
    }

    if (count($ranked) === 1) {
        return ['label' => 'Single recorded discipline', 'margin' => null, 'requiresHumanReview' => true];
    }

    $margin = round((float) $ranked[0]['score'] - (float) $ranked[1]['score'], 1);
    $label = match (true) {
        $margin >= 2 => 'Strong differentiation',
        $margin >= 1 => 'Moderate differentiation',
        default => 'Tied or closely matched',
    };

    return [
        'label' => $label,
        'margin' => $margin,
        'requiresHumanReview' => $margin < 1,
    ];
}

/**
 * Retrospective validation of a deterministic recommendation against recorded
 * human decisions. Unknown recommendations are excluded from the confusion
 * matrix and reported as uncovered records; no result is presented as a
 * calibrated probability or as proof that the human decision was correct.
 *
 * @param array<int, array{systemVerdict:string, humanDecision:string}> $samples
 */
function summarize_decision_validation(array $samples): array
{
    $matrix = ['truePositive' => 0, 'falsePositive' => 0, 'trueNegative' => 0, 'falseNegative' => 0];
    $uncovered = 0;

    foreach ($samples as $sample) {
        $system = $sample['systemVerdict'] ?? 'Needs Verification';
        $human = $sample['humanDecision'] ?? '';
        if (!in_array($human, ['Approved', 'Rejected'], true)
            || !in_array($system, ['Eligible', 'Not Eligible'], true)) {
            $uncovered++;
            continue;
        }

        if ($system === 'Eligible' && $human === 'Approved') $matrix['truePositive']++;
        elseif ($system === 'Eligible' && $human === 'Rejected') $matrix['falsePositive']++;
        elseif ($system === 'Not Eligible' && $human === 'Rejected') $matrix['trueNegative']++;
        else $matrix['falseNegative']++;
    }

    $evaluated = array_sum($matrix);
    $total = count($samples);
    $agreement = $matrix['truePositive'] + $matrix['trueNegative'];
    $predictedPositive = $matrix['truePositive'] + $matrix['falsePositive'];
    $actualPositive = $matrix['truePositive'] + $matrix['falseNegative'];
    $percent = static fn (int $numerator, int $denominator): ?float => $denominator > 0
        ? round(($numerator / $denominator) * 100, 1)
        : null;

    return [
        'rulesetVersion' => ARTEMIS_DECISION_SUPPORT_VERSION,
        'labeledDecisionCount' => $total,
        'evaluatedCount' => $evaluated,
        'uncoveredCount' => $uncovered,
        'coverage' => $percent($evaluated, $total),
        'agreement' => $percent($agreement, $evaluated),
        'precision' => $percent($matrix['truePositive'], $predictedPositive),
        'recall' => $percent($matrix['truePositive'], $actualPositive),
        'humanOverrideCount' => $matrix['falsePositive'] + $matrix['falseNegative'],
        'matrix' => $matrix,
        'validationState' => $evaluated >= 30 ? 'Baseline sample available' : 'Preliminary; more labeled decisions required',
        'method' => 'Retrospective comparison of versioned rule recommendations with recorded OCA final decisions',
        'limitation' => 'Agreement is not approval probability, causal accuracy, or a substitute for policy and human review.',
    ];
}

/**
 * @param array<string, mixed> $application
 * @param array<int, array<string, mixed>> $history
 * @return array<string, mixed>
 */
function application_workflow_insight(array $application, array $history = [], ?\DateTimeImmutable $now = null, ?array $serviceTargets = null): array
{
    $now ??= new \DateTimeImmutable('now');
    $serviceTargets ??= ARTEMIS_APPLICATION_SERVICE_TARGET_DAYS;
    $submitted = artemis_workflow_date($application['submitted_at'] ?? null) ?? $now;
    $status = (string) ($application['status'] ?? 'Pending');
    $terminal = in_array($status, ['Approved', 'Rejected'], true);

    $stageStarted = artemis_workflow_date($application['updated_at'] ?? null) ?? $submitted;
    for ($i = count($history) - 1; $i >= 0; $i--) {
        $item = $history[$i];
        if (($item['status'] ?? null) === $status || (int) ($item['stage'] ?? 0) === (int) ($application['current_stage'] ?? 0)) {
            $stageStarted = artemis_workflow_date($item['changed_at'] ?? null) ?? $stageStarted;
            break;
        }
    }

    $ageDays = artemis_elapsed_days($submitted, $now);
    $stageAgeDays = artemis_elapsed_days($stageStarted, $now);
    $decided = artemis_workflow_date($application['decided_at'] ?? null);
    $turnaroundDays = $terminal && $decided ? artemis_elapsed_days($submitted, $decided) : null;
    $targetDays = isset($serviceTargets[$status]) ? max(1, (int) $serviceTargets[$status]) : null;
    $dueAt = $targetDays !== null ? $stageStarted->modify('+' . $targetDays . ' days') : null;
    $overdueDays = !$terminal && $dueAt && $now > $dueAt ? artemis_elapsed_days($dueAt, $now) : 0;
    $daysRemaining = !$terminal && $dueAt && $now <= $dueAt ? max(0, (int) $now->diff($dueAt)->format('%a')) : null;

    $urgency = match (true) {
        $terminal => 'Resolved',
        $targetDays === null => 'No target',
        $overdueDays > 0 => 'Overdue',
        $daysRemaining !== null && $daysRemaining <= 1 => 'Due soon',
        default => 'On track',
    };

    return [
        'ageDays' => $ageDays,
        'stageAgeDays' => $stageAgeDays,
        'stageStartedAt' => $stageStarted->format('Y-m-d H:i:s'),
        'serviceTargetDays' => $targetDays,
        'dueAt' => $dueAt?->format('Y-m-d H:i:s'),
        'daysRemaining' => $daysRemaining,
        'overdueDays' => $overdueDays,
        'urgency' => $urgency,
        'turnaroundDays' => $turnaroundDays,
        'targetBasis' => 'Internal monitoring target; not a policy deadline',
    ];
}

/** @param array<int, array<string, mixed>> $insights */
function summarize_workflow_optimization(array $insights): array
{
    $open = array_values(array_filter($insights, fn (array $item): bool => $item['urgency'] !== 'Resolved'));
    $resolved = array_values(array_filter($insights, fn (array $item): bool => $item['turnaroundDays'] !== null));
    $overdue = array_values(array_filter($open, fn (array $item): bool => $item['urgency'] === 'Overdue'));
    $dueSoon = array_values(array_filter($open, fn (array $item): bool => $item['urgency'] === 'Due soon'));

    $turnarounds = array_map(fn (array $item): int => (int) $item['turnaroundDays'], $resolved);
    $averageTurnaround = $turnarounds === [] ? null : round(array_sum($turnarounds) / count($turnarounds), 1);

    $stageTotals = [];
    foreach ($open as $item) {
        $status = (string) ($item['status'] ?? 'Unknown');
        $stageTotals[$status] = ($stageTotals[$status] ?? 0) + (int) $item['stageAgeDays'];
    }
    arsort($stageTotals);

    usort($open, fn (array $a, array $b): int => $b['stageAgeDays'] <=> $a['stageAgeDays']);

    return [
        'openCount' => count($open),
        'overdueCount' => count($overdue),
        'dueSoonCount' => count($dueSoon),
        'resolvedCount' => count($resolved),
        'averageTurnaroundDays' => $averageTurnaround,
        'oldestOpen' => $open[0] ?? null,
        'bottleneckStatus' => $stageTotals === [] ? null : array_key_first($stageTotals),
        'rulesetVersion' => ARTEMIS_DECISION_SUPPORT_VERSION,
    ];
}

function artemis_workflow_date(mixed $value): ?\DateTimeImmutable
{
    if ($value instanceof \DateTimeImmutable) {
        return $value;
    }
    if ($value instanceof \DateTimeInterface) {
        return new \DateTimeImmutable($value->format('c'));
    }
    if (!is_string($value) || trim($value) === '') {
        return null;
    }

    try {
        return new \DateTimeImmutable($value);
    } catch (\Throwable) {
        return null;
    }
}

function artemis_elapsed_days(\DateTimeImmutable $from, \DateTimeImmutable $to): int
{
    if ($to <= $from) {
        return 0;
    }

    return (int) floor(($to->getTimestamp() - $from->getTimestamp()) / 86400);
}

/**
 * Detect exact venue/date/time collisions without claiming a conflict when the
 * event location is unknown. Events without a time are grouped as potential
 * same-day collisions and remain for OCA confirmation.
 *
 * @param array<int, array<string, mixed>> $events
 * @return array<int, array<string, mixed>>
 */
function detect_event_schedule_conflicts(array $events): array
{
    $groups = [];
    foreach ($events as $event) {
        if (($event['status'] ?? '') === 'Cancelled') {
            continue;
        }
        $date = trim((string) ($event['event_date'] ?? ''));
        $location = mb_strtolower(trim((string) ($event['location'] ?? '')));
        if ($date === '' || $location === '') {
            continue;
        }
        $time = trim((string) ($event['event_time'] ?? ''));
        $key = $date . '|' . $time . '|' . $location;
        $groups[$key][] = $event;
    }

    $conflicts = [];
    foreach ($groups as $eventsAtSlot) {
        if (count($eventsAtSlot) < 2) {
            continue;
        }
        $first = $eventsAtSlot[0];
        $conflicts[] = [
            'date' => $first['event_date'],
            'time' => $first['event_time'] ?: null,
            'location' => $first['location'],
            'eventIds' => array_map(fn (array $event): int => (int) ($event['event_id'] ?? 0), $eventsAtSlot),
            'titles' => array_map(fn (array $event): string => (string) ($event['title'] ?? 'Untitled event'), $eventsAtSlot),
            'requiresHumanReview' => true,
        ];
    }

    return $conflicts;
}
