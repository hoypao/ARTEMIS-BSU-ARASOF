<?php

namespace App\Services;

/** Student-visible workflow data. Audit remarks and draft decisions stay server-side. */
class StudentApplicationProgress
{
    public static function stages(string $type): array
    {
        $stages = application_progress_stages($type);
        $stages[0] = $type === 'pathfit_exemption' ? 'Request Submitted' : 'Application Submitted';
        if ($type === 'audition_recruitment') {
            $stages[3] = 'Final Review';
        }
        return $stages;
    }


    /** Visual state only; this never advances an application or grants a benefit. */
    public static function steps(array $application): array
    {
        $labels = self::stages($application['type_code']);
        $stage = max(1, min(count($labels), (int) $application['current_stage']));
        $released = $application['status'] === 'Approved'
            && ($application['type_code'] !== 'audition_recruitment' || $stage === count($labels));
        $steps = [];
        foreach ($labels as $index => $label) {
            $number = $index + 1;
            $state = $number < $stage || ($released && $number <= $stage) ? 'complete'
                : ($number === $stage ? match ($application['status']) {
                    'Rejected' => 'closed', 'Incomplete' => 'action',
                    default => $application['type_code'] === 'pathfit_exemption' && $stage === 2 ? 'action' : 'current',
                } : 'upcoming');
            $steps[] = ['number' => $number, 'label' => $label, 'state' => $state];
        }
        return $steps;
    }

    public function present(array $application, array $history): array
    {
        $type = $application['type_code'];
        $stages = self::stages($type);
        $stage = max(1, min(count($stages), (int) $application['current_stage']));
        $final = in_array($application['status'], ['Approved', 'Rejected'], true);
        $audition = $type === 'audition_recruitment';
        $released = $final && (!$audition || $stage === count($stages));
        $actionRequired = !$final && ($application['status'] === 'Incomplete' || ($type === 'pathfit_exemption' && $stage === 2));
        $remarks = '';
        // Only explicit evidence-request events contain student-facing instructions.
        foreach ($history as $entry) {
            $note = (string) ($entry['remarks'] ?? '');
            $prefix = $application['status'] === 'Incomplete' ? 'Corrections requested by OCA: '
                : ($type === 'pathfit_exemption' && $stage === 2 ? 'Additional evidence requested: ' : null);
            if ($prefix !== null && str_starts_with($note, $prefix)) {
                $remarks = trim(substr($note, strlen($prefix)));
            }
        }
        $events = [[
            'stage' => 1, 'label' => $stages[0], 'status' => 'Submitted',
            'date' => format_date($application['submitted_at'], 'M j, Y g:i A'),
        ]];
        $previous = '1|Pending';
        foreach ($history as $entry) {
            // Only state changes are public. Same-stage audit notes and scores are omitted.
            $key = $entry['stage'] . '|' . $entry['status'];
            if ($key === $previous) {
                continue;
            }
            $previous = $key;
            $eventStage = max(1, min(count($stages), (int) $entry['stage']));
            $events[] = [
                'stage' => $eventStage, 'label' => $stages[$eventStage - 1],
                'status' => $entry['status'], 'date' => format_date($entry['changed_at'], 'M j, Y g:i A'),
            ];
        }
        $status = $application['status'];
        $outcome = $application['official_decision_outcome'] ?? null;
        $decisionReference = trim((string) ($application['decision_reference_number'] ?? ''));
        $expectedOutcome = $audition ? match ($status) {
            'Approved' => 'Accepted',
            'Rejected' => 'Not Accepted',
            default => $status,
        } : $status;
        $studentAction = match (true) {
            $actionRequired => 'Action required: submit the requested evidence below.',
            $released && $audition && $status === 'Approved' => 'Accepted. Open My RPAG to check your OCA onboarding, including orientation, performer profile, and membership certificate.',
            $released && $audition => 'Not accepted for this audition. Check Audition calls for other opportunities.',
            $released => 'Your result is available. Review the official decision below.',
            default => 'No action needed. Please wait for the next update.',
        };

        return [
            'stage' => $stage, 'history' => $events, 'remarks' => $remarks,
            'actionRequired' => $actionRequired,
            'studentAction' => $studentAction,
            'decisionRecord' => $released && in_array($outcome, [$expectedOutcome, $status], true) && $decisionReference !== '' ? [
                'authorityRole' => $application['decision_authority_role'],
                'referenceNumber' => $decisionReference,
                'decisionDate' => $application['official_decision_date'],
                'outcome' => $expectedOutcome,
            ] : null,
        ];
    }
}
