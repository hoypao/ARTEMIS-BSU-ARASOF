<?php

namespace App\Http\Controllers;

use App\Jobs\ReviewAcademicGradeReport;
use App\Services\AuditionOnboarding;
use App\Services\AuditionVideoNotifications;
use App\Services\EventRegistration;
use App\Services\GradeReportReader;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * Port of student_dashboard.php — loads this student's profile, talents, and
 * applications; the Blade view embeds them as JSON into JS globals exactly
 * like the legacy page. Route middleware `role:student` replaces require_role().
 */
class StudentDashboardController extends Controller
{
    private const APPLICATION_ICONS = [
            'audition_recruitment'            => 'mic-2',
            'stipend'                         => 'file-text',
            'pathfit_exemption'               => 'book-open',
            'bantog_recognition'              => 'award',
            'external_invitation'             => 'send',
        ];

    public function index(Request $request)
    {
        $sessionUser = current_user();
        $pdo = getDB();

        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $user = $stmt->fetch();

        // Check-in QR code (Art. XII event attendance) — a random, unguessable
        // token distinct from the sequential user_id, generated once and reused.
        // Staff scan this at the venue to mark real Attended status server-side.
        if (empty($user['qr_token'])) {
            $qrToken = bin2hex(random_bytes(24));
            $stmt = $pdo->prepare('UPDATE users SET qr_token = :token WHERE user_id = :id');
            $stmt->execute(['token' => $qrToken, 'id' => $sessionUser['user_id']]);
            $user['qr_token'] = $qrToken;
        }

        $stmt = $pdo->prepare('SELECT * FROM performer_profiles WHERE user_id = :id');
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $profile = $stmt->fetch() ?: null;
        $profilePhotoUrl = ($profile && !empty($profile['photo_path'])) ? APP_URL . '/' . $profile['photo_path'] : null;
        $hasActiveRpagMembership = !empty($profile['active_member']);
        // Academic or photo-only profiles can exist before an audition. Keep access to recorded membership history.
        $hasRpagRecord = $hasActiveRpagMembership
            || !empty($profile['membership_started_at'])
            || !empty($profile['membership_verified_at'])
            || !empty($profile['membership_certificate_reference']);
        $studentRoleLabel = $hasActiveRpagMembership ? 'Active Student Artist' : 'Student';
        $studentWorkspaceLabel = $hasActiveRpagMembership ? 'Student Artist' : 'Student';

        // Academic Support: grade monitoring + probation status (Art. V Sec. 15).
        $stmt = $pdo->prepare('SELECT * FROM academic_monitoring_reports WHERE user_id = :id ORDER BY submitted_at DESC');
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $academicReports = $stmt->fetchAll();
        $isOnProbation = $profile !== null && $profile['probation_status'] === 'Probation';

        $stmt = $pdo->prepare("SELECT * FROM student_mentorships WHERE student_user_id = :id AND status = 'Active' ORDER BY assigned_at DESC");
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $activeMentorships = $stmt->fetchAll();

        // Official RPAG development evidence is read-only for the Student
        // Artist. OCA remains the authority that records and verifies it.
        $auditionOnboarding = AuditionOnboarding::records()->where('a.user_id', $sessionUser['user_id'])->get();
        $participationRecords = [];
        $progressReviews = [];
        if ($profile) {
            $stmt = $pdo->prepare(
                "SELECT r.*, CONCAT_WS(' ', v.first_name, v.last_name) AS verified_by_name
                 FROM rpag_participation_records r
                 LEFT JOIN users v ON v.user_id = r.verified_by
                 WHERE r.profile_id = :profile_id
                 ORDER BY r.activity_date DESC, r.participation_id DESC"
            );
            $stmt->execute(['profile_id' => $profile['profile_id']]);
            $participationRecords = $stmt->fetchAll();

            $stmt = $pdo->prepare(
                "SELECT r.*, CONCAT_WS(' ', reviewer.first_name, reviewer.last_name) AS reviewed_by_name
                 FROM rpag_progress_reviews r
                 LEFT JOIN users reviewer ON reviewer.user_id = r.reviewed_by
                 WHERE r.profile_id = :profile_id
                 ORDER BY r.review_date DESC, r.review_id DESC"
            );
            $stmt->execute(['profile_id' => $profile['profile_id']]);
            $progressReviews = $stmt->fetchAll();
        }

        $stmt = $pdo->prepare(
            "SELECT a.*, e.title AS event_title
             FROM academic_accommodations a
             LEFT JOIN events e ON e.event_id = a.event_id
             WHERE a.student_user_id = :id
               AND NOT EXISTS (SELECT 1 FROM excuse_letter_requests r WHERE r.accommodation_id = a.accommodation_id
                               AND r.adviser_decision IN ('Pending', 'Returned'))
             ORDER BY a.competition_date DESC, a.accommodation_id DESC"
        );
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $academicAccommodations = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT r.*,e.title AS event_title,e.event_date,e.event_time,e.location
             FROM excuse_letter_requests r JOIN events e ON e.event_id=r.event_id
             WHERE r.student_user_id=:id ORDER BY r.created_at DESC,r.request_id DESC"
        );
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $excuseLetterRequests = $stmt->fetchAll();

        // A Student Artist may request an excuse only for a registered,
        // official ARTEMIS activity with the Manual's five-day notice window.
        $stmt = $pdo->prepare(
            "SELECT e.event_id,e.title,e.event_date,e.event_time,e.location
             FROM event_attendance ea JOIN events e ON e.event_id=ea.event_id
             WHERE ea.user_id=:id AND ea.status IN ('Registered','Attended')
               AND e.status IN ('Planning','Upcoming','Ongoing')
               AND e.event_date >= DATE_ADD(CURDATE(), INTERVAL 5 DAY)
             ORDER BY e.event_date,e.event_time"
        );
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $eligibleExcuseEvents = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT ea.*, e.title, e.event_date, e.event_time, e.location, e.event_type
             FROM event_attendance ea
             JOIN events e ON e.event_id = ea.event_id
             WHERE ea.user_id = :id
             ORDER BY e.event_date DESC, ea.attendance_id DESC"
        );
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $eventParticipation = $stmt->fetchAll();

        $talents = [];
        if ($profile) {
            $stmt = $pdo->prepare(
                'SELECT tc.name FROM performer_talents pt JOIN talent_categories tc ON tc.category_id = pt.category_id WHERE pt.profile_id = :pid'
            );
            $stmt->execute(['pid' => $profile['profile_id']]);
            $talents = array_column($stmt->fetchAll(), 'name');
        }

        [$applications, $documentsByApp, $statusHistoryByApp] = $this->loadApplications($pdo, (int) $sessionUser['user_id']);

        // Admission Appeal is a public prospective-applicant intake. Keep the
        // catalog row for historical records, but never offer it as a new
        // Student Artist application type.
        $applicationTypes = $pdo->query("SELECT * FROM application_types WHERE code <> 'appeal_admission' ORDER BY type_id")->fetchAll();
        foreach ($applicationTypes as &$applicationType) {
            if ($applicationType['code'] === 'external_invitation') {
                $applicationType['name'] = 'External Participation Request';
                $applicationType['description'] = 'Submit invitation evidence for OCA coordination and authorized endorsement.';
            }
        }
        unset($applicationType);
        $callQuery = $pdo->prepare("SELECT c.*, (SELECT MAX(h.changed_at) FROM audition_call_history h
                WHERE h.audition_call_id=c.audition_call_id AND h.to_status='Published' AND (h.from_status IS NULL OR h.from_status <> 'Published')) AS published_at
                FROM audition_calls c WHERE c.status='Published'
                AND (c.registration_closes_at IS NULL OR c.registration_closes_at >= :now)
                ORDER BY COALESCE(published_at, c.created_at) DESC, c.audition_call_id DESC");
        $callQuery->execute(['now' => now()->toDateTimeString()]);
        $visibleAuditionCalls = $callQuery->fetchAll();
        $callOrder = request()->query('call_order') === 'oldest' ? 'oldest' : 'newest';
        if ($callOrder === 'oldest') {
            $visibleAuditionCalls = array_reverse($visibleAuditionCalls);
        }
        $publishedAuditionCalls = array_values(array_filter($visibleAuditionCalls,
            fn (array $call) => audition_call_accepts_registration($call)
        ));
        $applicationsByCall = [];
        $auditionTimes = [];
        foreach ($applications as $application) {
            if (!$application['audition_call_id'] || $application['status'] === 'Rejected') continue;
            $applicationsByCall[$application['audition_call_id']] ??= $application;
            if ($application['audition_at']) $auditionTimes[$application['audition_at']] = true;
        }
        $typeIcons = self::APPLICATION_ICONS;
        $applicationPayload = $this->applicationPayload($applications, $documentsByApp);
        $talentCategories = $pdo->query('SELECT * FROM talent_categories ORDER BY name')->fetchAll();
        $categoriesById = array_column($talentCategories, 'name', 'category_id');
        $auditionLabels = [];
        foreach ($visibleAuditionCalls as $call) {
            $auditionLabels[$call['audition_call_id']] = student_audition_label(
                $call, $categoriesById[$call['talent_category_id']] ?? null
            );
        }

        // This student's own granted benefits (Stipend/PATHFit/BANTOG) — including
        // whether the Art. IX Sec. 34 end-of-semester completion report is still due.
        $stmt = $pdo->prepare('SELECT * FROM benefit_records WHERE user_id = :id ORDER BY granted_at DESC');
        $stmt->execute(['id' => $sessionUser['user_id']]);
        $benefits = $stmt->fetchAll();

        $stipendWorkflowByApplication = [];
        $stmt = $pdo->prepare(
            'SELECT s.* FROM stipend_disbursements s JOIN applications a ON a.application_id=s.application_id
             WHERE a.user_id=:id ORDER BY s.created_at DESC'
        );
        $stmt->execute(['id' => $sessionUser['user_id']]);
        foreach ($stmt->fetchAll() as $stipendWorkflow) {
            $stipendWorkflowByApplication[(int) $stipendWorkflow['application_id']] = $stipendWorkflow;
        }

        $studentTasks = [];
        foreach ($applications as $application) {
            if ($application['status'] === 'Incomplete' && $application['type_code'] !== 'appeal_admission') {
                $studentTasks[] = [
                    'icon' => 'file-warning', 'tone' => 'amber', 'title' => 'Submit requested corrections',
                    'detail' => $application['application_code'] . ' is waiting for corrected evidence.',
                    'tab' => 'applications', 'target' => 'application-evidence-' . $application['application_id'],
                ];
            } elseif ($application['type_code'] === 'pathfit_exemption'
                && (int) $application['current_stage'] === 2
                && !in_array($application['status'], ['Approved', 'Rejected'], true)) {
                $studentTasks[] = [
                    'icon' => 'clipboard-check', 'tone' => 'blue', 'title' => 'Complete PATHFit evidence',
                    'detail' => $application['application_code'] . ' needs its end-of-semester evidence.',
                    'tab' => 'applications',
                ];
            }
        }
        foreach ($benefits as $benefit) {
            if ($benefit['benefit_type'] === 'Stipend' && $benefit['status'] === 'Active' && empty($benefit['completion_submitted_at'])) {
                $studentTasks[] = [
                    'icon' => 'file-check-2', 'tone' => 'red', 'title' => 'Submit stipend completion report',
                    'detail' => 'Document the activities supported by your stipend.', 'tab' => 'support',
                    'target' => 'benefit-report-' . $benefit['benefit_id'],
                ];
            }
        }

        $verifiedParticipationCount = count(array_filter(
            $participationRecords,
            fn (array $record) => $record['verification_status'] === 'Verified'
        ));
        $pendingAcademicCount = count(array_filter(
            $academicReports,
            fn (array $report) => ($report['verification_status'] ?? 'Submitted') === 'Submitted'
        ));

        // Never expose trainer/staff notices to Student Artists. The audience is
        // an authorization/filtering field, not merely a label on the admin card.
        $ownedApplicationCodes = array_column($applications, 'application_code');
        $visibleAnnouncements = array_values(array_filter(
            $pdo->query("SELECT * FROM announcements WHERE audience IN ('All Students','Cultural Artists','Active Members')
                AND created_at <= CURRENT_TIMESTAMP ORDER BY created_at DESC, announcement_id DESC")->fetchAll(),
            fn ($notice) => \App\Services\PublicFeedVisibility::studentAnnouncement($notice, $ownedApplicationCodes, $hasActiveRpagMembership)
        ));
        $announcementOrder = request()->query('announcement_order') === 'oldest' ? 'oldest' : 'newest';
        $latestAnnouncements = array_slice($visibleAnnouncements, 0, 4);
        $announcements = $announcementOrder === 'oldest'
            ? array_slice(array_reverse($visibleAnnouncements), 0, 4)
            : $latestAnnouncements;
        $eventQuery = $pdo->prepare("SELECT * FROM events WHERE (status='Upcoming' AND event_date >= :today)
            OR (status='Ongoing' AND event_date<=:started_today AND COALESCE(event_end_date,event_date)>=:ongoing_today)
            ORDER BY (status='Ongoing') DESC, event_date ASC, event_time ASC, event_id ASC");
        $eventQuery->execute(['today'=>now()->toDateString(),'started_today'=>now()->toDateString(),'ongoing_today'=>now()->toDateString()]);
        $upcomingEvents = array_slice(array_values(array_filter($eventQuery->fetchAll(), [\App\Services\PublicFeedVisibility::class, 'event'])), 0, 3);
        $hasEventPractice = EventRegistration::practiceWindowIsOpen()
            && DB::table('events')->whereIn('source_key', EventRegistration::PRACTICE_SOURCES)->get()
                ->contains(fn ($event) => EventRegistration::canPractice((array) $event, $hasActiveRpagMembership));

        // Stat cards
        $statTotal = count($applications);
        $statPending = 0;
        $statApproved = 0;
        $statRejected = 0;
        $statusCounts = ['Approved' => 0, 'Pending' => 0, 'Under Review' => 0, 'Evaluation' => 0, 'Incomplete' => 0, 'Rejected' => 0];
        $typeCounts = [];
        foreach ($applications as $app) {
            if (in_array($app['status'], ['Pending', 'Under Review', 'Evaluation', 'Incomplete'], true)) {
                $statPending++;
            } elseif ($app['status'] === 'Approved') {
                $statApproved++;
            } elseif ($app['status'] === 'Rejected') {
                $statRejected++;
            }
            if (isset($statusCounts[$app['status']])) {
                $statusCounts[$app['status']]++;
            }
            $typeCounts[$app['type_name']] = ($typeCounts[$app['type_name']] ?? 0) + 1;
        }

        // Real notifications: this student's own application status changes merged
        // with announcements, sorted chronologically and capped — not fixed "latest
        // decided / latest urgent / latest announcement" slots that show up every
        // time regardless of whether anything new actually happened.
        $notifRaw = [];
        $stmt = $pdo->prepare(
            "SELECT h.history_id, h.status, h.changed_at, a.application_code
             FROM application_status_history h
             JOIN applications a ON a.application_id = h.application_id
             WHERE a.user_id = :id AND a.status <> 'Archived' AND h.stage > 1 AND (h.event_code IS NULL OR h.event_code NOT IN (:video_request, :audition_result))
             ORDER BY h.changed_at DESC, h.history_id DESC LIMIT 8"
        );
        $stmt->execute([
            'id' => $sessionUser['user_id'],
            'video_request' => ARTEMIS_AUDITION_VIDEO_CORRECTION_REQUESTED,
            'audition_result' => ARTEMIS_AUDITION_RESULT_RELEASED,
        ]);
        foreach ($stmt->fetchAll() as $h) {
            if ($h['status'] === 'Approved') {
                $color = '#22C55E'; $icon = 'check-circle'; $msg = $h['application_code'] . ' has been Approved!';
            } elseif ($h['status'] === 'Rejected') {
                $color = '#EF4444'; $icon = 'x-circle'; $msg = $h['application_code'] . ' has been Rejected.';
            } else {
                $color = '#7C3AED'; $icon = 'activity'; $msg = $h['application_code'] . ' advanced to ' . $h['status'];
            }
            $notifRaw[] = [
                'id' => 'application-history-' . (int) $h['history_id'],
                'category' => 'Application update',
                'ts' => strtotime($h['changed_at']),
                'time' => time_ago($h['changed_at']),
                'color' => $color,
                'icon' => $icon,
                'msg' => $msg,
                'appCode' => $h['application_code'],
            ];
        }
        foreach ($latestAnnouncements as $a) {
            $notifRaw[] = [
                'id' => 'announcement-' . (int) $a['announcement_id'],
                'category' => $a['is_urgent'] ? 'Urgent announcement' : 'Announcement',
                'ts' => strtotime($a['created_at']),
                'time' => time_ago($a['created_at']),
                'color' => $a['is_urgent'] ? '#EF4444' : '#3B82F6',
                'icon' => $a['is_urgent'] ? 'alert-circle' : 'bell',
                'msg' => $a['title'],
                'announcementId' => (int) $a['announcement_id'],
            ];
        }
        usort($notifRaw, fn ($a, $b) => $b['ts'] <=> $a['ts']);
        $notifications = array_merge(AuditionVideoNotifications::forStudent((int) $sessionUser['user_id']), array_slice($notifRaw, 0, 5));

        $initials = strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1));
        $fullName = $user['first_name'] . ' ' . $user['last_name'];

        $pageTitle = 'Student Dashboard';

        $trainingHistory = \App\Services\TrainingAttendance::history((int) $sessionUser['user_id']);
        $benefitChecklist = \App\Services\BenefitChecklist::forStudent(
            $profile, $academicReports, $participationRecords, $applications, $documentsByApp, $eligibleExcuseEvents
        );
        return view('pages.student_dashboard', get_defined_vars());
    }


    /** Read-only snapshot: only this student's records, with internal findings omitted. */
    public function progress()
    {
        [$applications, $documents] = $this->loadApplications(getDB(), (int) current_user()['user_id']);
        return response()->json([
            'studentId' => (int) current_user()['user_id'],
            'applications' => $this->applicationPayload($applications, $documents),
            'checkedAt' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function loadApplications(\PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT a.*, t.name AS type_name, t.code AS type_code, c.audition_at, c.rpag_group,
                    JSON_UNQUOTE(JSON_EXTRACT(ai.video_findings, \'$.sourceUrl\')) AS video_source_url,
                    JSON_UNQUOTE(JSON_EXTRACT(ai.presentation_findings, \'$.sourceUrl\')) AS photo_source_url,
                    dr.authority_role AS decision_authority_role,
                    dr.authority_name AS decision_authority_name,
                    dr.reference_number AS decision_reference_number,
                    dr.decision_date AS official_decision_date,
                    dr.outcome AS official_decision_outcome
             FROM applications a
             JOIN application_types t ON t.type_id = a.type_id
             LEFT JOIN audition_calls c ON c.audition_call_id = a.audition_call_id
             LEFT JOIN audition_intelligence_assessments ai ON ai.application_id = a.application_id
             LEFT JOIN application_decision_records dr ON dr.application_id = a.application_id
             WHERE a.user_id = :id AND a.status <> \'Archived\'
             ORDER BY a.submitted_at DESC, a.application_id DESC'
        );
        $stmt->execute(['id' => $userId]);
        $applications = $stmt->fetchAll();

        $documentsByApp = [];
        $statusHistoryByApp = [];
        if ($applications) {
            $ids = array_column($applications, 'application_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM application_documents WHERE application_id IN ($placeholders) AND superseded_at IS NULL ORDER BY uploaded_at");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $doc) {
                $documentsByApp[$doc['application_id']][] = $doc;
            }

            $stmt = $pdo->prepare(
                "SELECT h.stage, h.status, h.changed_at, h.history_id, h.application_id, h.remarks
                 FROM application_status_history h
                 WHERE h.application_id IN ($placeholders)
                 ORDER BY h.changed_at ASC, h.history_id ASC"
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $history) {
                $statusHistoryByApp[$history['application_id']][] = $history;
            }
        }

        foreach ($applications as &$application) {
            [$application['current_owner'], $application['next_action']] = $this->applicationOwnership($application);
            $application['student_progress'] = app(\App\Services\StudentApplicationProgress::class)->present($application, $statusHistoryByApp[$application['application_id']] ?? []);
            $application['remarks'] = $application['student_progress']['remarks'];
        }
        unset($application);


        return [$applications, $documentsByApp, $statusHistoryByApp];
    }

    private function applicationPayload(array $applications, array $documents): array
    {
        return array_map(function ($a) use ($documents) {
            $progress = $a['student_progress'];
            return [
                'id' => (int) $a['application_id'], 'code' => $a['application_code'],
                'type' => $a['type_code'] === 'appeal_admission' ? 'Historical Admission Record (Read-only)' : $a['type_name'],
                'typeCode' => $a['type_code'], 'icon' => self::APPLICATION_ICONS[$a['type_code']] ?? 'file-text',
                'group' => $a['rpag_group'],
                'videoSourceUrl' => $a['video_source_url'] ?? null,
                'photoSourceUrl' => $a['photo_source_url'] ?? null,
                'status' => $a['status'], 'stage' => $progress['stage'],
                'date' => format_date($a['submitted_at']), 'remarks' => $progress['remarks'],
                'owner' => $a['current_owner'], 'nextAction' => $a['next_action'],
                'studentAction' => $progress['studentAction'], 'actionRequired' => $progress['actionRequired'],
                'decisionRecord' => $progress['decisionRecord'], 'history' => $progress['history'],
                'steps' => \App\Services\StudentApplicationProgress::steps($a),
                'docs' => array_map(fn ($d) => [
                    'name' => $d['file_name'], 'type' => $d['document_type'],
                    'url' => route('applications.documents.view', ['documentId' => $d['document_id']]),
                ], $documents[$a['application_id']] ?? []),
            ];
        }, $applications);
    }

    /** @return array{0:string,1:string} */
    private function applicationOwnership(array $application): array
    {
        if (in_array($application['status'], ['Approved', 'Rejected'], true)) {
            return ['Completed', 'Open the record to review the final decision.'];
        }
        if ($application['status'] === 'Incomplete') {
            return ['Student Artist', 'Submit the correction or evidence requested by OCA.'];
        }

        $type = $application['type_code'];
        $stage = (int) $application['current_stage'];
        if ($type === 'pathfit_exemption') {
            return match ($stage) {
                1 => ['OCA Administrator', 'OCA is checking membership and initial qualification.'],
                2 => ['Student Artist', 'Submit the required final PATHFit evidence.'],
                3, 4 => ['OCA Administrator', 'OCA is reviewing the final evidence and recording its decision.'],
                default => ['OCA Administrator', 'OCA is recording and releasing the confirmed result.'],
            };
        }
        if ($type === 'audition_recruitment') {
            return match ($stage) {
                1, 2 => ['OCA Administrator', 'OCA is screening the application and assigning the authorized evaluation.'],
                3 => ['Trainer / Evaluator', 'The assigned evaluator is recording the audition result.'],
                default => ['OCA Administrator', 'OCA is recording the decision and releasing the audition result.'],
            };
        }
        if ($type === 'stipend') {
            return $stage >= 3
                ? ['OCA / Authorized Approvers', 'The stipend recommendation is under authorized review.']
                : ['OCA Administrator', 'OCA is validating eligibility and documentary evidence.'];
        }
        if ($type === 'bantog_recognition') {
            return $stage >= 3
                ? ['Authorized Evaluators', 'The recognition evidence is under documented evaluation.']
                : ['OCA Administrator', 'OCA is screening the recognition evidence.'];
        }
        if ($type === 'external_invitation') {
            return ['OCA Administrator', 'OCA is coordinating the invitation, authority, and participation record.'];
        }

        return ['OCA Administrator', 'OCA is processing the next controlled workflow step.'];
    }

    /** Profile photo upload (multipart POST) — shown on this dashboard, the Profile tab, and the public home page's nav avatar. */
    public function uploadPhoto(Request $request)
    {
        $user = current_user();
        $back = redirect()->route('student.dashboard', ['tab' => 'profile']);

        if (empty($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
            flash_set('error', 'Please choose a photo to upload.');
            return $back;
        }
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            flash_set('error', 'Failed to upload the photo. Please try again.');
            return $back;
        }
        if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
            flash_set('error', 'Photo must be 5MB or smaller.');
            return $back;
        }
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            flash_set('error', 'Photo must be a JPG, PNG, or WEBP image.');
            return $back;
        }
        if (!upload_content_type_ok($_FILES['photo']['tmp_name'], $ext)) {
            flash_set('error', 'That file does not look like a valid image.');
            return $back;
        }

        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT profile_id, photo_path FROM performer_profiles WHERE user_id = :uid');
        $stmt->execute(['uid' => $user['user_id']]);
        $existing = $stmt->fetch();

        $destDir = ARTEMIS_PROFILE_PHOTO_PATH . '/' . $user['user_id'];
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        // Random filename on disk — avoids path traversal / collisions from user-supplied filenames.
        $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $destDir . '/' . $safeName;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destPath)) {
            flash_set('error', 'Something went wrong saving your photo. Please try again.');
            return $back;
        }
        $relativePath = 'uploads/profile_photos/' . $user['user_id'] . '/' . $safeName;

        if ($existing) {
            // Only clean up files we manage ourselves — never touch a path outside our upload folder.
            if ($existing['photo_path'] && str_starts_with($existing['photo_path'], 'uploads/profile_photos/')) {
                $oldFile = public_path($existing['photo_path']);
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }
            $stmt = $pdo->prepare('UPDATE performer_profiles SET photo_path = :path WHERE profile_id = :id');
            $stmt->execute(['path' => $relativePath, 'id' => $existing['profile_id']]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO performer_profiles (user_id, photo_path) VALUES (:uid, :path)');
            $stmt->execute(['uid' => $user['user_id'], 'path' => $relativePath]);
        }

        flash_set('success', 'Profile photo updated successfully.');
        return $back;
    }

    /**
     * End-of-semester Stipend completion report (Art. IX Sec. 34) — documentation
     * (written feedback, optional photo/video file) of the activities the stipend
     * supported and how it contributed to the student's artistic development.
     */
    public function submitBenefitReport(Request $request)
    {
        $user = current_user();
        $back = redirect()->route('student.dashboard', ['tab' => 'support']);

        $benefitId = (int) $request->input('benefit_id', 0);
        $report = trim((string) $request->input('completion_report', ''));

        if ($benefitId <= 0 || $report === '') {
            flash_set('error', 'Please describe how the stipend contributed to your training or performances.');
            return $back;
        }

        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM benefit_records WHERE benefit_id = :id AND user_id = :uid AND benefit_type = 'Stipend'");
        $stmt->execute(['id' => $benefitId, 'uid' => $user['user_id']]);
        $benefit = $stmt->fetch();

        if (!$benefit) {
            flash_set('error', 'Benefit record not found.');
            return $back;
        }

        $filePath = null;
        if (!empty($_FILES['completion_file']) && $_FILES['completion_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['completion_file']['error'] !== UPLOAD_ERR_OK) {
                flash_set('error', 'Failed to upload the attached file. Please try again.');
                return $back;
            }
            if ($_FILES['completion_file']['size'] > 20 * 1024 * 1024) {
                flash_set('error', 'Attached file must be 20MB or smaller.');
                return $back;
            }
            $ext = strtolower(pathinfo($_FILES['completion_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'mp4', 'mov'], true)) {
                flash_set('error', 'Attachment must be a PDF, image (jpg, png), or video (mp4, mov).');
                return $back;
            }
            if (!upload_content_type_ok($_FILES['completion_file']['tmp_name'], $ext)) {
                flash_set('error', 'That attachment does not look like a valid PDF, image, or video file.');
                return $back;
            }
            $destDir = artemis_upload_root() . '/' . $user['user_id'] . '/benefit-reports';
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }
            $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['completion_file']['tmp_name'], $destDir . '/' . $safeName)) {
                flash_set('error', 'Something went wrong saving your attachment. Please try again.');
                return $back;
            }
            $filePath = 'uploads/documents/' . $user['user_id'] . '/benefit-reports/' . $safeName;
        }

        $stmt = $pdo->prepare(
            'UPDATE benefit_records SET completion_report = :report, completion_file_path = COALESCE(:file, completion_file_path), completion_submitted_at = NOW() WHERE benefit_id = :id'
        );
        $stmt->execute(['report' => $report, 'file' => $filePath, 'id' => $benefitId]);

        flash_set('success', 'Completion report submitted. Thank you!');
        return $back;
    }

    /** Private access to a Student Artist's stipend completion attachment. */
    public function viewBenefitCompletionFile(int $benefitId)
    {
        $viewer = current_user();
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT benefit_id,user_id,completion_file_path FROM benefit_records WHERE benefit_id=:id');
        $stmt->execute(['id' => $benefitId]);
        $benefit = $stmt->fetch();
        if (!$benefit || !$benefit['completion_file_path']) abort(404);

        $authorized = $viewer['role'] === 'admin'
            || ($viewer['role'] === 'student' && (int) $benefit['user_id'] === (int) $viewer['user_id']);
        if (!$authorized) abort(403);

        $path = resolve_artemis_document_path($benefit['completion_file_path']);
        if ($path === null) abort(404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return response()->file($path, artemis_private_document_headers('stipend-completion-report-' . $benefitId . ($extension ? '.' . $extension : '')));
    }

    public function previewAcademicReport(Request $request, GradeReportReader $reader)
    {
        $file = $request->file('grade_document');
        if (!$file instanceof UploadedFile) {
            return response()->json(['message' => 'Attach your Report of Grades.'], 422);
        }

        try {
            $review = $reader->read($file, $this->gradeReportStudent());
        } catch (DomainException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }

        return response()->json($review)->header('Cache-Control', 'private, no-store');
    }

    private function gradeReportStudent(): array
    {
        return (array) DB::table('users')->where('user_id', current_user()['user_id'])
            ->first(['id_number', 'first_name', 'last_name']);
    }

    /**
     * Twice-a-semester grade evidence for OCA review (Art. V Sec. 15-C.1.a,
     * 15-C.3). The Student Artist's declaration is evidence, not an official
     * finding. OCA must verify the attachment before probation or clearance is
     * recorded.
     */
    public function submitAcademicReport(Request $request, GradeReportReader $reader)
    {
        $user = current_user();
        $back = redirect()->route('student.dashboard', ['tab' => 'support']);

        $term = $request->input('term', '');
        $academicYearInput = $request->input('academic_year', '');
        $academicYear = is_string($academicYearInput) ? trim($academicYearInput) : '';
        $semester = $request->input('semester', '');
        $hasFailingGrade = !empty($request->input('has_failing_grade'));
        $gwaInput = $request->input('gwa', '');
        $gwa = is_string($gwaInput) ? trim($gwaInput) : '';
        $notesInput = $request->input('notes', '');
        $notes = is_string($notesInput) ? trim($notesInput) : '';
        $gradeDocument = $request->file('grade_document');

        if (!in_array($term, ['Midterm', 'Final'], true)
            || !preg_match('/^20\d{2}-20\d{2}$/', $academicYear)
            || !in_array($semester, ['1st', '2nd', 'Summer'], true)) {
            flash_set('error', 'Please select the term and semester, then use an academic year such as 2026-2027.');
            return $back;
        }
        if ($gwa !== '' && (!is_numeric($gwa) || (float) $gwa < 1 || (float) $gwa > 5)) {
            flash_set('error', 'GWA must be between 1.00 and 5.00.');
            return $back;
        }
        if (!$gradeDocument instanceof UploadedFile) {
            flash_set('error', 'Attach the official grade report or faculty grade evidence.');
            return $back;
        }

        try {
            $review = $reader->read($gradeDocument, $this->gradeReportStudent());
        } catch (DomainException $error) {
            flash_set('error', $error->getMessage());
            return $back;
        }

        $import = collect($review['periods'])->first(fn ($period) =>
            $period['academicYear'] === $academicYear && $period['semester'] === $semester);
        if ($review['periods'] && !$import) {
            flash_set('error', 'Select a semester and academic year listed on the uploaded report.');
            return $back;
        }
        $gwa = $import['gwa'] ?? $gwa;
        $gradeImport = $import ?? (isset($review['message']) ? ['checks' => [$review['message']]] : null);

        $pdo = getDB();
        $duplicate = $pdo->prepare(
            'SELECT report_id, grade_document_path, verification_status FROM academic_monitoring_reports
             WHERE user_id = :uid AND term = :term AND academic_year = :year AND semester = :semester'
        );
        $duplicate->execute([
            'uid' => $user['user_id'], 'term' => $term, 'year' => $academicYear, 'semester' => $semester,
        ]);
        $existingReport = $duplicate->fetch();
        if ($existingReport && ($existingReport['verification_status'] ?? 'Submitted') !== 'Returned') {
            flash_set('error', 'A grade report for this term, academic year, and semester is already on file.');
            return $back;
        }

            $destDir = artemis_upload_root() . '/' . $user['user_id'] . '/academic-reports';
        if (!is_dir($destDir) && !mkdir($destDir, 0775, true) && !is_dir($destDir)) {
            flash_set('error', 'The private grade-evidence folder could not be prepared. Please contact the administrator.');
            return $back;
        }
        $safeName = bin2hex(random_bytes(16)) . '.' . strtolower($gradeDocument->getClientOriginalExtension());
        try {
            $gradeDocument->move($destDir, $safeName);
        } catch (\Throwable $e) {
            error_log('submitAcademicReport file: ' . $e->getMessage());
            flash_set('error', 'The grade evidence could not be saved. Please try again.');
            return $back;
        }
        $relativePath = 'uploads/documents/' . $user['user_id'] . '/academic-reports/' . $safeName;
        $savedPath = $destDir . '/' . $safeName;

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }
        try {
            $digest = hash_file('sha256', $savedPath);
            if ($digest === false) throw new \RuntimeException('Grade evidence could not be fingerprinted.');
            $params = [
                'uid' => $user['user_id'], 'term' => $term, 'year' => $academicYear, 'semester' => $semester,
                'failing' => $hasFailingGrade ? 1 : 0, 'gwa' => $gwa !== '' ? $gwa : null,
                'notes' => $notes !== '' ? $notes : null, 'document' => $relativePath,
                'digest' => $digest, 'document_check' => $review['status'],
                'grade_import' => $gradeImport ? json_encode($gradeImport, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            ];
            if ($existingReport) {
                $stmt = $pdo->prepare(
                    "UPDATE academic_monitoring_reports SET has_failing_grade = :failing, gwa = :gwa,
                     notes = :notes, grade_document_path = :document, verification_status = 'Submitted',
                     grade_document_sha256 = :digest, grade_document_check = :document_check,
                     grade_import = :grade_import, grade_source_reference = NULL,
                     grade_ai_status = 'pending', grade_ai_findings = NULL,
                     verification_notes = NULL, verified_by = NULL, verified_at = NULL, submitted_at = NOW()
                     WHERE report_id = :report_id AND user_id = :uid AND verification_status = 'Returned'"
                );
                $params['report_id'] = (int) $existingReport['report_id'];
                unset($params['term'], $params['year'], $params['semester']);
                $stmt->execute($params);
                if ($stmt->rowCount() === 0) {
                    throw new \RuntimeException('Returned report could not be resubmitted.');
                }
                $reportId = (int) $existingReport['report_id'];
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO academic_monitoring_reports
                        (user_id, term, academic_year, semester, has_failing_grade, gwa, notes,
                         grade_document_path, verification_status, grade_document_sha256, grade_document_check, grade_import, grade_ai_status)
                     VALUES (:uid, :term, :year, :semester, :failing, :gwa, :notes, :document, 'Submitted',
                         :digest, :document_check, :grade_import, 'pending')"
                );
                $stmt->execute($params);
                $reportId = (int) $pdo->lastInsertId();
            }

            // The database queue shares this connection, so the upload and its review commit together.
            Queue::connection(ReviewAcademicGradeReport::QUEUE)->push(new ReviewAcademicGradeReport($reportId, $relativePath));

            if ($ownsTransaction) {
                $pdo->commit();
            }
        } catch (\Exception $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (is_file($savedPath)) {
                unlink($savedPath);
            }
            error_log('submitAcademicReport: ' . $e->getMessage());
            flash_set('error', 'Something went wrong while submitting your report. Please try again.');
            return $back;
        }

        if ($existingReport && !empty($existingReport['grade_document_path'])) {
            $oldPath = resolve_artemis_document_path($existingReport['grade_document_path']);
            if ($oldPath !== null && is_file($oldPath) && $oldPath !== $savedPath) {
                unlink($oldPath);
            }
        }

        flash_set('success', 'Grade evidence submitted for OCA verification. Your official academic standing does not change until an authorized review is recorded.');
        return $back;
    }

    /** Private grade evidence: owner, OCA Administrator, or College Dean only. */
    public function viewAcademicReportDocument(int $reportId)
    {
        $viewer = current_user();
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT report_id, user_id, grade_document_path FROM academic_monitoring_reports WHERE report_id = :id'
        );
        $stmt->execute(['id' => $reportId]);
        $report = $stmt->fetch();
        if (!$report || empty($report['grade_document_path'])) abort(404);

        $authorized = in_array($viewer['role'], ['admin', 'college_dean'], true)
            || ($viewer['role'] === 'student' && (int) $viewer['user_id'] === (int) $report['user_id']);
        if (!$authorized) abort(403);

        $path = resolve_artemis_document_path($report['grade_document_path']);
        if ($path === null) abort(404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return response()->file(
            $path,
            artemis_private_document_headers('academic-grade-evidence-' . $reportId . ($extension ? '.' . $extension : ''))
        );
    }
}
