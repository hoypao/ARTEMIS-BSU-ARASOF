<?php
/**
 * Equipment & Materials Inventory / Procurement (Art. VII; Art. III Sec. 6.C —
 * the Property Custodian's duties). Constants + small pure helpers; the
 * actual reads/writes live in AdminOpsController::equipmentItems() and
 * ::procurementRequests(), same split as every other Support file here.
 */

const ARTEMIS_EQUIPMENT_CATEGORIES = ['Music', 'Dance', 'Theater', 'Film', 'Visual Arts', 'General'];

const ARTEMIS_EQUIPMENT_CONDITIONS = ['Good', 'Needs Repair', 'Damaged', 'Lost'];

const ARTEMIS_DEFENSE_EQUIPMENT_PREFIX = 'DEMO-ARASOF-EQ-';

const ARTEMIS_PROCUREMENT_STATUSES = ['Draft', 'PPMP Submitted', 'PR Prepared', 'Approved', 'Delivered', 'Cancelled'];

// Phase 2 (Sec. 20-C — cross-campus resource sharing; RLSDDP loss/damage reporting).
const ARTEMIS_CAMPUSES = ['ARASOF-Nasugbu', 'Alangilan', 'Pablo Borbon', 'Malvar', 'Lipa', 'Other'];

const ARTEMIS_SHARE_STATUSES = ['Requested', 'Approved', 'In Transit', 'Returned', 'Declined'];

const ARTEMIS_LOSS_REPORT_TYPES = ['Lost', 'Stolen', 'Damaged', 'Destroyed'];

const ARTEMIS_LOSS_REPORT_STATUSES = ['Reported', 'Under Investigation', 'Resolved'];

const ARTEMIS_PROCUREMENT_TRANSITIONS = [
    'Draft' => ['PPMP Submitted', 'Cancelled'],
    'PPMP Submitted' => ['PR Prepared', 'Cancelled'],
    'PR Prepared' => ['Approved', 'Cancelled'],
    'Approved' => ['Delivered', 'Cancelled'],
    'Delivered' => [],
    'Cancelled' => [],
];

const ARTEMIS_SHARE_TRANSITIONS = [
    'Requested' => ['Approved', 'Declined'],
    'Approved' => ['In Transit', 'Declined'],
    'In Transit' => ['Returned'],
    'Returned' => [],
    'Declined' => [],
];

const ARTEMIS_LOSS_REPORT_TRANSITIONS = [
    'Reported' => ['Under Investigation'],
    'Under Investigation' => ['Resolved'],
    'Resolved' => [],
];

/** A record may keep its current stage or move to one explicitly permitted next stage. */
function equipment_workflow_transition_allowed(array $transitions, string $current, string $next): bool
{
    return $current === $next || in_array($next, $transitions[$current] ?? [], true);
}

/**
 * Filing an RLSDDP report is what keeps the inventory's condition field
 * honest (Sec. 20-C.2 — damage/malfunction "must be reported immediately"),
 * so saving a loss report also updates its equipment_item's condition
 * automatically instead of requiring the same fact to be entered twice.
 * 'Damaged' maps straight across; 'Lost'/'Stolen'/'Destroyed' all collapse
 * to the closest existing condition_status value, 'Lost', since the
 * inventory's condition enum (Phase 1) only has four states.
 */
function equipment_condition_for_loss_report(string $reportType): string
{
    return $reportType === 'Damaged' ? 'Damaged' : 'Lost';
}

/**
 * Small summary strip for the top of the Equipment & Materials tab — counts
 * of on-hand items by condition. Pure function over an already-fetched
 * equipment_items result set (no PDO), same shape as how the view already
 * gets PARTNERS/APPEALS/etc. pre-aggregated in AdminDashboardController.
 *
 * @param array<int, array<string, mixed>> $items
 * @return array<string, int>
 */
function summarize_equipment_conditions(array $items): array
{
    $counts = array_fill_keys(ARTEMIS_EQUIPMENT_CONDITIONS, 0);
    foreach ($items as $item) {
        $condition = $item['condition_status'] ?? 'Good';
        if (isset($counts[$condition])) {
            $counts[$condition]++;
        }
    }
    return $counts;
}

/**
 * Operational signals from inventory, lending, incident, and procurement data.
 * This is descriptive analytics only: ARTEMIS does not call it forecasting
 * until enough maintenance-history observations exist to validate a forecast.
 *
 * @param array<int, array<string, mixed>> $items
 * @param array<int, array<string, mixed>> $shares
 * @param array<int, array<string, mixed>> $lossReports
 * @param array<int, array<string, mixed>> $procurements
 */
function summarize_resource_operations(
    array $items,
    array $shares,
    array $lossReports,
    array $procurements,
    ?\DateTimeImmutable $today = null,
    array $maintenanceRecords = []
): array {
    $today ??= new \DateTimeImmutable('today');
    $attentionItems = array_values(array_filter(
        $items,
        fn (array $item): bool => ($item['condition_status'] ?? 'Good') !== 'Good'
    ));
    $activeShares = array_values(array_filter(
        $shares,
        fn (array $share): bool => in_array($share['status'] ?? '', ['Approved', 'In Transit'], true)
    ));
    $overdueShares = array_values(array_filter($activeShares, static function (array $share) use ($today): bool {
        $end = artemis_workflow_date($share['requested_end_date'] ?? null);
        return $end !== null && $end < $today;
    }));
    $openLossReports = array_values(array_filter(
        $lossReports,
        fn (array $report): bool => ($report['status'] ?? '') !== 'Resolved'
    ));
    $activeProcurements = array_values(array_filter(
        $procurements,
        fn (array $request): bool => !in_array($request['status'] ?? '', ['Delivered', 'Cancelled'], true)
    ));

    $requestCounts = [];
    foreach ($shares as $share) {
        $id = (int) ($share['equipment_id'] ?? 0);
        if ($id > 0) {
            $requestCounts[$id] = ($requestCounts[$id] ?? 0) + 1;
        }
    }
    arsort($requestCounts);
    $requestedItemIds = array_keys($requestCounts);
    $mostRequestedId = $requestedItemIds[0] ?? null;
    $itemNames = [];
    foreach ($items as $item) {
        $itemNames[(int) ($item['equipment_id'] ?? 0)] = (string) ($item['item_name'] ?? 'Unknown item');
    }

    // A cadence projection is enabled only after at least three real dated
    // maintenance observations exist for the same item. This is deliberately
    // a historical scheduling aid, not a failure prediction.
    $maintenanceDates = [];
    foreach ($maintenanceRecords as $record) {
        $equipmentId = (int) ($record['equipment_id'] ?? 0);
        $date = artemis_workflow_date($record['maintenance_date'] ?? null);
        if ($equipmentId > 0 && $date) {
            $maintenanceDates[$equipmentId][$date->format('Y-m-d')] = $date;
        }
    }
    $maintenanceForecasts = [];
    foreach ($maintenanceDates as $equipmentId => $datesByDay) {
        $dates = array_values($datesByDay);
        usort($dates, fn (\DateTimeImmutable $a, \DateTimeImmutable $b): int => $a <=> $b);
        if (count($dates) < 3) continue;

        $intervals = [];
        for ($i = 1; $i < count($dates); $i++) {
            $days = artemis_elapsed_days($dates[$i - 1], $dates[$i]);
            if ($days > 0) $intervals[] = $days;
        }
        if (count($intervals) < 2) continue;

        $averageDays = max(1, (int) round(array_sum($intervals) / count($intervals)));
        $nextDate = end($dates)->modify('+' . $averageDays . ' days');
        while ($nextDate < $today) $nextDate = $nextDate->modify('+' . $averageDays . ' days');
        $spread = max($intervals) - min($intervals);
        $consistency = $spread <= max(7, $averageDays * .2) ? 'Consistent recorded cadence' : 'Variable recorded cadence';
        $maintenanceForecasts[] = [
            'equipmentId' => $equipmentId,
            'name' => $itemNames[$equipmentId] ?? 'Unknown item',
            'observations' => count($dates),
            'averageIntervalDays' => $averageDays,
            'nextSuggestedReviewDate' => $nextDate->format('Y-m-d'),
            'confidenceLabel' => $consistency,
            'requiresHumanReview' => true,
        ];
    }
    usort($maintenanceForecasts, fn (array $a, array $b): int => $a['nextSuggestedReviewDate'] <=> $b['nextSuggestedReviewDate']);
    $forecastAvailable = $maintenanceForecasts !== [];

    return [
        'inventoryCount' => count($items),
        'attentionCount' => count($attentionItems),
        'activeShareCount' => count($activeShares),
        'overdueShareCount' => count($overdueShares),
        'openLossReportCount' => count($openLossReports),
        'activeProcurementCount' => count($activeProcurements),
        'utilizationCoverage' => count($items) > 0 ? (int) round((count($requestedItemIds) / count($items)) * 100) : 0,
        'mostRequestedItem' => $mostRequestedId === null ? null : [
            'equipmentId' => $mostRequestedId,
            'name' => $itemNames[$mostRequestedId] ?? 'Unknown item',
            'requestCount' => $requestCounts[$mostRequestedId],
        ],
        'method' => 'Descriptive operational analytics from recorded ARTEMIS transactions',
        'forecastAvailable' => $forecastAvailable,
        'maintenanceForecasts' => $maintenanceForecasts,
        'forecastLimitation' => $forecastAvailable
            ? 'Advisory cadence projection from recorded maintenance dates; not a failure prediction.'
            : 'Maintenance cadence projection requires at least three dated records for the same item.',
    ];
}
