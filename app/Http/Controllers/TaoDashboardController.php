<?php

namespace App\Http\Controllers;

/** Read-only archive for historical TAO involvement in prospective appeals. */
class TaoDashboardController extends Controller
{
    public function index()
    {
        $reviewer = current_user();
        $pdo = getDB();

        // TAO no longer owns an active queue. Keeping this empty also prevents
        // active OCA records and private evidence from being shipped to the page.
        $appeals = [];
        $evaluationCount = 0;
        $forApprovalCount = 0;

        // Decided appeals are read-only history, shown in their own sub-view
        // rather than only as a number. Not stage-filtered: once a ruling is
        // recorded there is no stage left to scope by, and this office needs to
        // be able to look up what it decided.
        $decidedAppeals = $pdo->query(
            "SELECT aa.* FROM admission_appeals aa
             INNER JOIN users reviewer ON reviewer.user_id = aa.reviewed_by
             WHERE aa.status IN ('Approved','Rejected')
               AND reviewer.role = 'tao_central'
             ORDER BY aa.decided_at DESC, aa.appeal_id DESC
             LIMIT 100"
        )->fetchAll();

        $appealHistoryByAppeal = [];
        foreach ($pdo->query('SELECT * FROM admission_appeal_history ORDER BY changed_at, history_id')->fetchAll() as $history) {
            $appealHistoryByAppeal[$history['appeal_id']][] = $history;
        }

        $decidedThisYear = 0;
        foreach ($decidedAppeals as $d) {
            if ($d['decided_at'] !== null && (int) date('Y', strtotime($d['decided_at'])) === (int) date('Y')) {
                $decidedThisYear++;
            }
        }

        // Historical decisions recorded by the former TAO workflow only.
        $activity = $pdo->query(
            "SELECT appeal_id, full_name, discipline, status, submitted_at, decided_at,
                    COALESCE(decided_at, submitted_at) AS activity_at
             FROM admission_appeals aa
             WHERE status IN ('Approved','Rejected') AND EXISTS (
                    SELECT 1 FROM users reviewer
                    WHERE reviewer.user_id = aa.reviewed_by AND reviewer.role = 'tao_central'
                )
             ORDER BY activity_at DESC, appeal_id DESC
             LIMIT 8"
        )->fetchAll();

        // The appeal cards render client-side, so the shared 5-circle tracker is
        // pre-rendered once per stage and handed to JS as a lookup rather than
        // reimplemented there — same approach the admin dashboard uses.
        $appealTrackerHtml = [];
        foreach (range(1, count(ARTEMIS_APPEAL_CHAIN) + 1) as $stage) {
            $appealTrackerHtml[$stage] = admin_progress_tracker_html($stage, 'appeal_admission');
        }

        $fullName = trim($reviewer['first_name'] . ' ' . $reviewer['last_name']);
        $initials = strtoupper(mb_substr($reviewer['first_name'], 0, 1) . mb_substr($reviewer['last_name'], 0, 1));

        $pageTitle = 'TAO Legacy Appeal Archive';

        return view('pages.tao_dashboard', get_defined_vars());
    }
}
