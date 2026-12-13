<?php

namespace App\Http\Controllers;

use App\Services\BantogPracticeRoster;
use App\Services\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ports of events.php (public calendar page) and
 * actions/events/rsvp_action.php (student RSVP JSON endpoint).
 */
class EventsController extends Controller
{
    /** events.php */
    public function index()
    {
        $user = current_user();
        $pdo = getDB();

        $isStudent = $user !== null && $user['role'] === 'student';
        $navFirstName = $isStudent ? $user['first_name'] : '';
        $navFullName = $isStudent ? trim($user['first_name'] . ' ' . $user['last_name']) : '';
        $navInitials = $isStudent
            ? strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1))
            : '';
        $navPhotoUrl = null;
        $hasActiveRpagMembership = false;
        $culturalPrograms = \App\Services\CulturalPrograms::available($isStudent ? (int) $user['user_id'] : null);
        if ($isStudent) {
            $stmt = $pdo->prepare('SELECT photo_path, active_member FROM performer_profiles WHERE user_id = :id');
            $stmt->execute(['id' => $user['user_id']]);
            $profile = $stmt->fetch();
            $photoPath = $profile['photo_path'] ?? null;
            $navPhotoUrl = $photoPath ? APP_URL . '/' . $photoPath : null;
            $hasActiveRpagMembership = (int) ($profile['active_member'] ?? 0) === 1;
        }

        $events = $pdo->query(
            'SELECT e.*, t.name AS requires_type_name FROM events e
             LEFT JOIN application_types t ON t.type_id = e.requires_application_type_id
             ORDER BY e.event_date ASC, e.event_time ASC, e.event_id ASC'
        )->fetchAll();

        $today = now()->toDateString();
        $events = \App\Services\EventSchedule::ordered($events, $today);

        $countsByEvent = [];
        $counts = $pdo->query(
            "SELECT event_id, SUM(status IN ('Registered','Attended')) AS registered FROM event_attendance GROUP BY event_id"
        )->fetchAll();
        foreach ($counts as $row) {
            $countsByEvent[$row['event_id']] = (int) $row['registered'];
        }

        $myAttendance = [];
        $myApprovedTypeIds = [];
        if ($isStudent) {
            $stmt = $pdo->prepare('SELECT event_id, status FROM event_attendance WHERE user_id = :id');
            $stmt->execute(['id' => $user['user_id']]);
            foreach ($stmt->fetchAll() as $row) {
                $myAttendance[$row['event_id']] = $row['status'];
            }
            $myApprovedTypeIds = get_user_approved_application_type_ids($pdo, $user['user_id']);
        }

        $eventsData = [];
        foreach ($events as $ev) {
            if (!\App\Services\PublicFeedVisibility::event($ev)) continue;
            $ts = strtotime($ev['event_date']);
            $visual = \App\Services\EventVisuals::forEvent($ev);
            $practiceOpen = EventRegistration::canPractice($ev, true);
            $registrationReason = EventRegistration::closedReason($ev, $today);
            $deadline = ($practiceOpen || !$registrationReason) ? EventRegistration::registrationDeadline($ev) : null;
            $practiceRpagOnly = $practiceOpen && EventRegistration::practiceRequiresRpag($ev);
            $practiceAvailable = $isStudent && $practiceOpen && (!$practiceRpagOnly || $hasActiveRpagMembership);
            $practiceRegistered = $practiceAvailable && (
                $practiceRpagOnly && BantogPracticeRoster::isAvailable()
                    ? BantogPracticeRoster::isRegistered((int) $ev['event_id'], (int) $user['user_id'])
                    : session()->has(EventRegistration::practiceSessionKey((int) $user['user_id'], $ev['source_key']))
            );
            $eventsData[] = [
                'id' => (int) $ev['event_id'],
                'title' => $ev['title'],
                'startDate' => $ev['event_date'],
                'startTime' => $ev['event_time'] ?? '',
                'date' => format_date($ev['event_date'], 'F j, Y'),
                'endDate' => !empty($ev['event_end_date']) && $ev['event_end_date'] !== $ev['event_date'] ? format_date($ev['event_end_date'], 'F j, Y') : null,
                'sourceUrl' => EventRegistration::sourceUrl($ev),
                'sourceNote' => $ev['source_note'] ?? null,
                'registrationReason' => $registrationReason,
                'registrationDeadline' => $deadline ? format_date($deadline, 'F j, Y') : null,
                'externalJoinUrl' => EventRegistration::externalJoinUrl($ev, $today),
                'month' => date('F', $ts),
                'day' => (string) date('j', $ts),
                'time' => $ev['event_time'] ? date('g:i A', strtotime($ev['event_time'])) : '',
                'location' => $ev['location'] ?: '',
                'type' => $ev['event_type'] ?: 'Event',
                'status' => \App\Services\EventSchedule::needsCloseout($ev, $today) ? 'Completed' : $ev['status'],
                'description' => \App\Services\EventStudentSupport::description((string) ($ev['description'] ?? '')),
                'audience' => $ev['audience'] ?: 'All Students',
                'expectedAttendees' => $ev['expected_attendees'] === null ? null : (int) $ev['expected_attendees'],
                'registered' => $countsByEvent[$ev['event_id']] ?? 0,
                'image' => $visual['image'],
                'imageAlt' => $visual['alt'],
                'imageCredit' => $visual['credit'],
                'imageSource' => $visual['source'],
                'imageIsPoster' => $visual['poster'],
                'invitation' => $visual['invitation'],
                'color' => $ev['color_hex'] ?: '#B11226',
                'myStatus' => $myAttendance[$ev['event_id']] ?? null,
                'practiceAvailable' => $practiceAvailable,
                'practiceOpen' => $practiceOpen,
                'practiceRpagOnly' => $practiceRpagOnly,
                'practiceSource' => $practiceOpen ? $ev['source_key'] : null,
                'practiceRegistered' => $practiceRegistered,
                'requiresTravel' => (bool) $ev['requires_travel'],
                'requiresTypeName' => $ev['requires_type_name'],
                'eligible' => $ev['requires_application_type_id'] === null || isset($myApprovedTypeIds[(int) $ev['requires_application_type_id']]),
                'closingSoon' => !$registrationReason && ($deadline ?? $ev['event_date']) <= now()->addDays(3)->toDateString(),
                // Art. XII (Culture and Arts Competition Participation) — Representation
                // Guidelines (Sec. 47) and Code of Conduct (Sec. 49) acknowledgment gate,
                // plus the Post-Competition documentation (Sec. 48) once the event is done.
                'isCompetition' => stripos((string) $ev['event_type'], 'Competition') !== false,
                'competitionResult' => $ev['competition_result'],
                'studentSupport' => \App\Services\EventStudentSupport::forEvent($ev),
                'isSampleSchedule' => \App\Services\PublicFeedVisibility::isRescheduledSample($ev),
            ];
        }

        $eventTypes = array_values(array_unique(array_column($eventsData, 'type')));
        sort($eventTypes);
        $months = array_values(array_unique(array_column($eventsData, 'month')));

        $portalUrl = route('login');
        if ($user) {
            $portalUrl = route(dashboard_route_for_role($user['role']));
        }

        $pageTitle = 'Events';

        return view('pages.events', get_defined_vars());
    }

    /** actions/events/rsvp_action.php (JSON, role:student via route middleware) */
    public function rsvp(Request $request)
    {
        $input = $request->json()->all() ?: [];

        $eventId = (int) ($input['event_id'] ?? 0);
        $action = $input['action'] ?? '';
        if (!in_array($action, ['register', 'cancel'], true) || $eventId <= 0) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }

        return DB::transaction(fn () => $this->recordRsvp($request, $eventId, $action, $input), 3);
    }

    private function recordRsvp(Request $request, int $eventId, string $action, array $input)
    {
        $travelAcknowledged = !empty($input['travel_acknowledged']);
        $conductAcknowledged = !empty($input['conduct_acknowledged']);
        $user = current_user();
        $pdo = getDB();

        $stmt = $pdo->prepare(
            'SELECT e.*, (SELECT name FROM application_types WHERE type_id = e.requires_application_type_id) AS requires_type_name
             FROM events e WHERE e.event_id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();

        if (!$event || ($action === 'register' && !\App\Services\PublicFeedVisibility::event($event))) {
            return response()->json(['error' => 'Event not found.'], 404);
        }
        if (($input['practice'] ?? false) === true) {
            if (!EventRegistration::canPractice($event, true)) {
                return response()->json(['error' => 'Practice RSVP is unavailable for this event.'], 404);
            }
            if (EventRegistration::practiceRequiresRpag($event)
                && !DB::table('performer_profiles')->where('user_id', $user['user_id'])->where('active_member', 1)->exists()) {
                return response()->json(['error' => 'BANTOG Practice RSVP is open to active RPAG members.'], 403);
            }
            if (EventRegistration::practiceRequiresRpag($event) && BantogPracticeRoster::isAvailable()) {
                BantogPracticeRoster::setRegistered($eventId, (int) $user['user_id'], $action === 'register');

                return response()->json(['success' => true, 'registered' => $action === 'register']);
            }
            $practiceKey = EventRegistration::practiceSessionKey((int) $user['user_id'], $event['source_key']);
            if ($action === 'register') {
                $request->session()->put($practiceKey, true);
            } else {
                $request->session()->forget($practiceKey);
            }

            return response()->json(['success' => true, 'registered' => $action === 'register']);
        }
        if ($action === 'register' && ($closedReason = \App\Services\EventRegistration::closedReason($event))) {
            return response()->json(['error' => $closedReason], 409);
        }

        $stmt = $pdo->prepare('SELECT status FROM event_attendance WHERE event_id=:event_id AND user_id=:user_id FOR UPDATE');
        $stmt->execute(['event_id' => $eventId, 'user_id' => $user['user_id']]);
        $attendanceStatus = $stmt->fetchColumn();
        if (in_array($attendanceStatus, ['Attended', 'Absent'], true)) {
            return response()->json(['error' => 'OCA has finalized attendance for this event. The RSVP can no longer be changed.'], 409);
        }
        if ($action === 'cancel') {
            if ($attendanceStatus !== 'Registered') {
                return response()->json(['error' => 'Only an active RSVP can be cancelled. Finalized attendance cannot be changed by the student.'], 409);
            }
            if (!in_array($event['status'], ['Planning', 'Upcoming'], true) || $event['event_date'] < now()->toDateString()) {
                return response()->json(['error' => 'RSVP cancellation is closed because the event has already started or ended.'], 409);
            }
        }

        // "By Invitation" events are really "approved applicants of a specific type
        // only". Enforced server-side so it can't be skipped by calling this directly.
        if ($action === 'register' && $event['requires_application_type_id'] !== null) {
            $approvedTypeIds = get_user_approved_application_type_ids($pdo, $user['user_id']);
            if (!isset($approvedTypeIds[(int) $event['requires_application_type_id']])) {
                return response()->json(['error' => 'This event is limited to approved ' . $event['requires_type_name'] . ' applicants. Registration is not available unless your application has been approved.'], 403);
            }
        }

        // Off-campus events require the travel acknowledgment before the RSVP is
        // recorded — enforced server-side, same as the legacy gate.
        if ($action === 'register' && (int) $event['requires_travel'] === 1 && !$travelAcknowledged) {
            return response()->json(['error' => 'This event requires off-campus travel. Please acknowledge the travel terms to register.', 'requires_travel' => true], 409);
        }

        // Competition events require the Representation Guidelines / Code of Conduct
        // acknowledgment before the RSVP is recorded (Art. XII Sec. 47, 49).
        $isCompetition = stripos((string) $event['event_type'], 'Competition') !== false;
        if ($action === 'register' && $isCompetition && !$conductAcknowledged) {
            return response()->json(['error' => 'This is a competition event. Please acknowledge the Representation Guidelines and Code of Conduct to register.', 'requires_conduct' => true], 409);
        }

        if ($action === 'register') {
            if ($attendanceStatus === 'Registered') {
                return response()->json(['success' => true]);
            }
            $travelAcknowledgedAt = ((int) $event['requires_travel'] === 1) ? date('Y-m-d H:i:s') : null;
            $conductAcknowledgedAt = $isCompetition ? date('Y-m-d H:i:s') : null;
            // Re-registering after a prior cancel flips the same row back to Registered
            // instead of erroring on the (event_id, user_id) unique constraint.
            $stmt = $pdo->prepare(
                'INSERT INTO event_attendance (event_id, user_id, status, travel_acknowledged_at, conduct_acknowledged_at)
                 VALUES (:event_id, :user_id, "Registered", :ack, :conduct)
                 ON DUPLICATE KEY UPDATE status = "Registered", registered_at = CURRENT_TIMESTAMP, travel_acknowledged_at = :ack2, conduct_acknowledged_at = :conduct2'
            );
            $stmt->execute([
                'event_id' => $eventId, 'user_id' => $user['user_id'],
                'ack' => $travelAcknowledgedAt, 'ack2' => $travelAcknowledgedAt,
                'conduct' => $conductAcknowledgedAt, 'conduct2' => $conductAcknowledgedAt,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE event_attendance SET status = "Cancelled" WHERE event_id = :event_id AND user_id = :user_id'
            );
            $stmt->execute(['event_id' => $eventId, 'user_id' => $user['user_id']]);
        }

        return response()->json(['success' => true]);
    }
}
