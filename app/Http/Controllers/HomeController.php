<?php

namespace App\Http\Controllers;

use App\Services\EventRegistration;

/**
 * Port of index.php (public landing page + logged-in-student variant).
 * Query/aggregation logic is verbatim from the legacy preamble.
 */
class HomeController extends Controller
{
    public function index()
    {
        $pdo = getDB();

        // Auth state for the logged-in-student variant of this page — everything
        // below stays 100% unchanged for logged-out visitors and logged-in admins.
        $sessionUser = is_logged_in() ? current_user() : null;
        $isStudent = $sessionUser !== null && $sessionUser['role'] === 'student';
        $navFirstName = $isStudent ? $sessionUser['first_name'] : '';
        $navFullName = $isStudent ? trim($sessionUser['first_name'] . ' ' . $sessionUser['last_name']) : '';
        $navInitials = $isStudent
            ? strtoupper(mb_substr($sessionUser['first_name'], 0, 1) . mb_substr($sessionUser['last_name'], 0, 1))
            : '';
        $navPhotoUrl = null;
        if ($isStudent) {
            $stmt = $pdo->prepare('SELECT photo_path FROM performer_profiles WHERE user_id = :id');
            $stmt->execute(['id' => $sessionUser['user_id']]);
            $photoPath = $stmt->fetchColumn();
            $navPhotoUrl = $photoPath ? APP_URL . '/' . $photoPath : null;
        }

        $publicNotices = array_values(array_filter(
            $pdo->query("SELECT * FROM announcements WHERE audience = 'All Students' AND created_at <= CURRENT_TIMESTAMP ORDER BY created_at DESC, announcement_id DESC")->fetchAll(),
            [\App\Services\PublicFeedVisibility::class, 'announcement']
        ));
        $announcements=[];
        $studentGuides=[];
        foreach ($publicNotices as $notice) {
            $guide=\App\Services\PublicNoticeGuide::fromAnnouncement($notice);
            if ($guide!==null) $studentGuides[]=$guide;
            else $announcements[]=$notice;
        }
        $announcements=array_slice($announcements,0,3);
        $studentGuides=array_slice($studentGuides,0,3);
        $eventQuery = $pdo->prepare(
            "SELECT e.*, t.name AS requires_type_name FROM events e
             LEFT JOIN application_types t ON t.type_id = e.requires_application_type_id
             WHERE (e.status = 'Upcoming' AND e.event_date >= :today)
                OR (e.status = 'Ongoing' AND e.event_date <= :started_today AND COALESCE(e.event_end_date,e.event_date) >= :ongoing_today)
             ORDER BY (e.status = 'Ongoing') DESC, e.event_date ASC, e.event_time ASC, e.event_id ASC"
        );
        $eventQuery->execute(['today' => now()->toDateString(), 'started_today'=>now()->toDateString(), 'ongoing_today'=>now()->toDateString()]);
        $upcomingEvents = array_values(array_filter($eventQuery->fetchAll(), [\App\Services\PublicFeedVisibility::class, 'event']));

        $myEventStatus = [];
        if ($isStudent) {
            $stmt = $pdo->prepare('SELECT event_id, status FROM event_attendance WHERE user_id = :id');
            $stmt->execute(['id' => $sessionUser['user_id']]);
            foreach ($stmt->fetchAll() as $row) {
                $myEventStatus[$row['event_id']] = $row['status'];
            }

        }
        if ($isStudent) {
            $upcomingEvents = array_slice($upcomingEvents, 0, 3);
        } else {
            $scheduled = array_filter($upcomingEvents, fn ($event) => $event['status'] === 'Upcoming');
            $ongoing = array_filter($upcomingEvents, fn ($event) => $event['status'] === 'Ongoing');
            $upcomingEvents = array_merge(array_slice($scheduled, 0, 3), array_slice($ongoing, 0, 2));
        }

        $recentQuery=$pdo->prepare("SELECT e.*, t.name AS requires_type_name FROM events e LEFT JOIN application_types t ON t.type_id=e.requires_application_type_id WHERE e.status='Completed' AND COALESCE(e.event_end_date,e.event_date)<:today ORDER BY COALESCE(e.event_end_date,e.event_date) DESC, e.event_id DESC");
        $recentQuery->execute(['today'=>now()->toDateString()]);
        $recentEvents=array_slice(array_values(array_filter($recentQuery->fetchAll(),[\App\Services\PublicFeedVisibility::class,'event'])),0,3);

        $servicePortal = $isStudent ? '/student/dashboard?tab=applications' : '/login';
        $services = [
            ['icon' => 'mic-2', 'title' => 'Audition & Recruitment', 'audience' => 'For aspiring student artists', 'desc' => 'Explore an open audition and take your first step toward joining a Resident Performing Arts Group.', 'action' => 'Explore auditions', 'path' => $isStudent ? '/student/dashboard?tab=applications&focus=audition-calls' : '/login?section=auditions'],
            ['icon' => 'wallet', 'title' => 'Student Stipend', 'audience' => 'For eligible RPAG members', 'desc' => 'Support for qualified training and performances, subject to eligibility, approval, and available funds.', 'action' => 'Apply for a stipend', 'path' => $servicePortal],
            ['icon' => 'activity', 'title' => 'PATHFit Exemption', 'audience' => 'For members enrolled in PATHFit', 'desc' => 'Contact OCA about new requests. Previous applications and granted benefits are still available in your workspace.', 'action' => $isStudent ? 'View benefits' : 'Sign in to view benefits', 'path' => $isStudent ? '/student/dashboard?tab=support' : '/login'],
            ['icon' => 'award', 'title' => 'BANTOG Recognition', 'audience' => 'For student achievers in the arts', 'desc' => 'Submit your artistic achievements and supporting records for official recognition and evaluation.', 'action' => 'Apply for recognition', 'path' => $servicePortal],
            ['icon' => 'send', 'title' => 'External Participation', 'audience' => 'For invited RPAG participants', 'desc' => 'Send your invitation and activity details for OCA coordination and endorsement.', 'action' => 'Submit a request', 'path' => $servicePortal],
        ];

        $myApprovedTypeIds = $isStudent ? get_user_approved_application_type_ids($pdo, $sessionUser['user_id']) : [];
        $culturalPrograms = \App\Services\CulturalPrograms::available();

        $eventsForJs = array_map(function ($ev) use ($myEventStatus, $myApprovedTypeIds) {
            $practiceOpen = EventRegistration::canPractice($ev, true);
            $reason = EventRegistration::closedReason($ev);
            $deadline = ($practiceOpen || !$reason) ? EventRegistration::registrationDeadline($ev) : null;
            $status = $myEventStatus[$ev['event_id']] ?? null;
            $requiresTypeId = $ev['requires_application_type_id'] !== null ? (int) $ev['requires_application_type_id'] : null;
            return [
                'id' => (int) $ev['event_id'],
                'title' => $ev['title'],
                'date' => \App\Services\EventSchedule::dateLabel($ev),
                'status' => $ev['status'],
                'registrationReason' => $reason,
                'practiceOpen' => $practiceOpen,
                'registrationDeadline' => $deadline ? format_date($deadline, 'F j, Y') : null,
                'registrationMode' => $ev['registration_mode'] ?? 'internal',
                'sourceUrl' => \App\Services\EventRegistration::sourceUrl($ev),
                'location' => $ev['location'] ?: '',
                'color' => $ev['color_hex'] ?: '#B11226',
                'desc' => ($ev['source_key'] ?? '') === 'pssfns3-2026'
                    ? 'A national symposium on small-scale fisheries, with scientific presentations, arts sessions, creative works, and student competitions.'
                    : \App\Services\EventStudentSupport::description((string) ($ev['description'] ?? '')),
                'registered' => in_array($status, ['Registered', 'Attended'], true),
                'closingSoon' => !$reason && ($deadline ?? $ev['event_date']) <= now()->addDays(3)->toDateString(),
                'requiresTravel' => (bool) $ev['requires_travel'],
                'requiresTypeName' => $ev['requires_type_name'],
                'eligible' => $requiresTypeId === null || isset($myApprovedTypeIds[$requiresTypeId]),
            ];
        }, array_merge($upcomingEvents,$recentEvents));

        $landingGallery = app(\App\Services\LandingGallery::class);
        $aboutGalleryPhotos = $landingGallery->publicItems();
        $pageTitle = 'Home';

        return view('pages.home', get_defined_vars());
    }
}
