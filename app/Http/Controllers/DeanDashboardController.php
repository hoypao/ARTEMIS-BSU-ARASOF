<?php

namespace App\Http\Controllers;

/**
 * College Dean dashboard — WI-OCA-09 (Art. V Sec. 16-A.1) assigns the
 * College Dean (not OCA) the written-warning step for a faculty member's
 * first non-compliance violation against a student-artist. A Dean only sees
 * complaints filed against faculty in their own college
 * (faculty_noncompliance_complaints.college, matched against users.college)
 * and can act only on First Violation complaints — a Repeated Violation
 * auto-escalates to a Grievance Board chaired by HRMO instead (Art. V Sec.
 * 16-A.2), outside the Dean's authority, so those ren  der read-only here.
 */
class DeanDashboardController extends Controller
{
    public function index()
    {
        $dean = current_user();
        $pdo = getDB();

        $stmt = $pdo->prepare(
            "SELECT * FROM faculty_noncompliance_complaints
             WHERE college = :college
               AND (status NOT IN ('Submitted', 'OCA Review') OR complainant_name IS NULL)
             ORDER BY created_at DESC"
        );
        $stmt->execute(['college' => $dean['college'] ?? null]);
        $complaints = $stmt->fetchAll();

        $historyByComplaint = [];
        if ($complaints) {
            $ids = array_column($complaints, 'complaint_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $historyStmt = $pdo->prepare(
                "SELECT h.*, CONCAT(u.first_name, ' ', u.last_name) AS actor_name
                 FROM faculty_noncompliance_history h
                 LEFT JOIN users u ON u.user_id = h.    actor_id
                 WHERE h.complaint_id IN ($placeholders)
                 ORDER BY h.created_at DESC, h.history_id DESC"
            );
            $historyStmt->execute($ids);
            foreach ($historyStmt->fetchAll() as $event) {
                $historyByComplaint[(int) $event['complaint_id']][] = $event;
            }
        }

        foreach ($complaints as &$c) {
            $c['recommended_action'] = escalation_recommended_action($c['escalation_level']);
            $c['dean_actionable'] = faculty_compliance_is_dean_actionable($c);
            $c['complete'] = faculty_compliance_is_complete($c['status']);
            $c['history'] = $historyByComplaint[(int) $c['complaint_id']] ?? [];
            $c['notification_message'] = match ($c['status']) {
                'Submitted', 'Endorsed to Dean', 'Dean Review' => 'Confirm the validity of the complaint against ' . $c['faculty_name'] . '.',
                'Under Investigation' => empty($c['investigation_findings'])
                    ? 'Complete the investigation for ' . $c['faculty_name'] . '.'
                    : ($c['escalation_level'] === 'First Violation'
                        ? 'Issue the first-offense written warning for ' . $c['faculty_name'] . '.'
                        : 'Refer the repeated-offense findings for ' . $c['faculty_name'] . ' to the Chancellor.'),
                'Referred to Chancellor' => 'Record the Grievance Board formation for ' . $c['faculty_name'] . ' when received.',
                'Grievance Board' => 'Communicate the Grievance Board outcome for ' . $c['faculty_name'] . '.',
                default => null,
            };
        }
        unset($c);

        $deanActionCount = 0;
        $externalReviewCount = 0;
        $completedCount = 0;
        foreach ($complaints as $c) {
            if ($c['dean_actionable']) {
                $deanActionCount++;
            }
            if (in_array($c['status'], ['Referred to Chancellor', 'Grievance Board'], true)) {
                $externalReviewCount++;
            }
            if ($c['complete']) {
                $completedCount++;
            }
        }
        $deanNotifications = array_values(array_filter(
            $complaints,
            static fn (array $complaint): bool => $complaint['dean_actionable'] && $complaint['notification_message'] !== null
        ));

        $fullName = trim($dean['first_name'] . ' ' . $dean['last_name']);
        $initials = strtoupper(mb_substr($dean['first_name'], 0, 1) . mb_substr($dean['last_name'], 0, 1));

        $pageTitle = 'College Dean Dashboard';

        return view('pages.dean_dashboard', get_defined_vars());
    }
}
