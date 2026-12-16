<?php

namespace App\Http\Controllers;

use App\Services\BantogPracticeRoster;
use App\Services\EventRegistration;
use App\Services\EventSchedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Ports of the admin JSON action endpoints:
 * actions/events/event_action.php        -> events()
 * actions/events/mark_attendance_action.php -> attendance()
 * actions/misc/announcement_action.php   -> announcements()
 * actions/misc/faculty_complaint_action.php -> facultyComplaints()
 * actions/misc/trainer_evaluation_action.php -> trainerEvaluations()
 * All behind route middleware `role:admin`; CSRF via middleware.
 */
class AdminOpsController extends Controller
{
    public function eventPracticeRoster(int $eventId)
    {
        abort_unless(BantogPracticeRoster::isAvailable() && DB::table('events')
            ->where('event_id', $eventId)->where('source_key', EventRegistration::BANTOG_PRACTICE_SOURCE)->exists(), 404);

        return response()->json(['participants' => BantogPracticeRoster::participants($eventId)])
            ->header('Cache-Control', 'private, no-store');
    }

    /** event_action.php — create/update ("save", upsert on event_id) or delete. */
    public function events(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'delete') {
            $eventId = (int) ($input['event_id'] ?? 0);
            if ($eventId <= 0) {
                return response()->json(['error' => 'Invalid event.'], 400);
            }
            $stmt = $pdo->prepare(
                'SELECT e.status,
                    (SELECT COUNT(*) FROM event_attendance ea WHERE ea.event_id=e.event_id) attendance_count,
                    (SELECT COUNT(*) FROM event_checkin_attempts ca WHERE ca.event_id=e.event_id) checkin_count
                 FROM events e WHERE e.event_id=:id'
            );
            $stmt->execute(['id' => $eventId]);
            $event = $stmt->fetch();
            if (!$event) {
                return response()->json(['error' => 'Event not found.'], 404);
            }
            if (in_array($event['status'], ['Ongoing', 'Completed', 'Cancelled'], true)
                || (int) $event['attendance_count'] > 0
                || (int) $event['checkin_count'] > 0) {
                return response()->json([
                    'error' => 'This event already has operational history and cannot be deleted. Set its status to Cancelled when applicable so the audit record is preserved.',
                ], 409);
            }
            $stmt = $pdo->prepare('DELETE FROM events WHERE event_id = :id');
            $stmt->execute(['id' => $eventId]);
            return response()->json(['success' => true]);
        }

        if ($action === 'save') {
            $eventId = (int) ($input['event_id'] ?? 0);
            $title = trim($input['title'] ?? '');
            $eventType = trim($input['event_type'] ?? '') !== '' ? trim($input['event_type']) : 'Cultural Night';
            if (strcasecmp($eventType, 'Training') === 0) {
                return response()->json(['error' => 'Use Create event and select a training group to build a private roster.'], 422);
            }
            $date = trim($input['date'] ?? '');
            $time = trim((string) ($input['time'] ?? ''));
            $location = trim($input['location'] ?? '');
            $description = trim((string) ($input['description'] ?? ''));
            $audience = trim((string) ($input['audience'] ?? ''));
            $attendeesRaw = $input['attendees'] ?? 0;
            $attendees = filter_var($attendeesRaw === '' ? 0 : $attendeesRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $status = $input['status'] ?? 'Planning';
            $publishAt = null;
            $publication = trim((string) ($input['publish_at'] ?? ''));
            if ($publication !== '') {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $publication);
                if (!$parsed || $parsed->format('Y-m-d\TH:i') !== $publication) {
                    return response()->json(['error' => 'Choose a valid publication date and time.'], 422);
                }
                $publishAt = $parsed->format('Y-m-d H:i:s');
            }
            $requiresTravel = !empty($input['requires_travel']) ? 1 : 0;
            $requiresTypeCode = trim($input['requires_type_code'] ?? '');
            // Post-Competition documentation (Art. XII Sec. 48) — only meaningful once decided/held.
            $competitionResult = trim($input['competition_result'] ?? '');

            $allowedStatus = ['Planning', 'Upcoming', 'Ongoing', 'Completed', 'Cancelled'];
            if ($title === '' || $date === '' || !in_array($status, $allowedStatus, true) || $attendees === false) {
                return response()->json(['error' => 'Please fill in the event title, date, and a valid status.'], 422);
            }
            $ts = strtotime($date);
            if (!$ts) {
                return response()->json(['error' => 'Could not understand that date.'], 422);
            }
            $eventDate = date('Y-m-d', $ts);
            $eventTime = null;
            if ($time !== '') {
                $timeStamp = strtotime($time);
                if ($timeStamp === false) {
                    return response()->json(['error' => 'Could not understand the event time.'], 422);
                }
                $eventTime = date('H:i:s', $timeStamp);
            }
            $isCompetition = stripos($eventType, 'Competition') !== false;
            if ($status === 'Completed' && $isCompetition && $competitionResult === '') {
                return response()->json(['error' => 'A completed competition requires its post-competition result or report reference.'], 422);
            }
            $colors = ['#B11226', '#D4AF37']; // alternating brand colors for new events on the calendar view

            $requiresTypeId = null;
            if ($requiresTypeCode !== '') {
                $stmt = $pdo->prepare('SELECT type_id FROM application_types WHERE code = :code');
                $stmt->execute(['code' => $requiresTypeCode]);
                $requiresTypeId = $stmt->fetchColumn() ?: null;
                if ($requiresTypeId === null) {
                    return response()->json(['error' => 'The selected application requirement is not valid.'], 422);
                }
            }

            if ($eventId > 0) {
                $stmt = $pdo->prepare('SELECT status, publish_at, created_at FROM events WHERE event_id=:id');
                $stmt->execute(['id' => $eventId]);
                $existing = $stmt->fetch();
                if (!$existing) {
                    return response()->json(['error' => 'Event not found.'], 404);
                }
                $existingStatus = $existing['status'];
                if (!array_key_exists('publish_at', $input)) {
                    $publishAt = $existing['publish_at'];
                }
                if ($publishAt === null && $status !== 'Planning' && ($existingStatus === 'Planning' || $existing['publish_at'] !== null)) {
                    $publishAt = now()->toDateTimeString();
                }
                $allowedTransitions = [
                    'Planning' => ['Planning', 'Upcoming', 'Cancelled'],
                    'Upcoming' => ['Upcoming', 'Ongoing', 'Cancelled'],
                    'Ongoing' => ['Ongoing', 'Completed', 'Cancelled'],
                    'Completed' => ['Completed'],
                    'Cancelled' => ['Cancelled'],
                ];
                if (!in_array($status, $allowedTransitions[$existingStatus] ?? [$existingStatus], true)) {
                    return response()->json([
                        'error' => 'That status change is outside the controlled event lifecycle. Move events from Planning to Upcoming, then Ongoing, and finally Completed; cancellation is available before completion.',
                    ], 409);
                }
                if ($status === 'Cancelled') {
                    $previousPublication = $existing['publish_at'];
                    if ($existingStatus === 'Cancelled') {
                        $publishAt = $previousPublication;
                    } else {
                        $wasPublic = $existingStatus !== 'Planning'
                            && ($previousPublication === null || $previousPublication <= now()->toDateTimeString());
                        $publishAt = $wasPublic ? ($previousPublication ?? $existing['created_at']) : null;
                    }
                }
                $stmt = $pdo->prepare(
                    'UPDATE events SET title = :title, description = :description, audience = :audience, event_type = :event_type,
                     event_date = :event_date, event_time = :event_time, publish_at = :publish_at, location = :location,
                     expected_attendees = :attendees, status = :status, requires_travel = :requires_travel,
                     requires_application_type_id = :requires_type_id, competition_result = :competition_result WHERE event_id = :id'
                );
                $stmt->execute([
                    'title' => $title, 'description' => $description !== '' ? $description : null, 'audience' => $audience !== '' ? $audience : null,
                    'event_type' => $eventType, 'event_date' => $eventDate, 'event_time' => $eventTime, 'location' => $location,
                    'attendees' => $attendees, 'status' => $status, 'requires_travel' => $requiresTravel,
                    'requires_type_id' => $requiresTypeId, 'competition_result' => $competitionResult !== '' ? $competitionResult : null, 'id' => $eventId, 'publish_at' => $publishAt,
                ]);
            } else {
                if ($status === 'Cancelled') {
                    $publishAt = null;
                } elseif ($status === 'Upcoming') {
                    $publishAt ??= now()->toDateTimeString();
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO events (title, description, audience, event_type, event_date, event_time, publish_at, location, expected_attendees, status, requires_travel, requires_application_type_id, competition_result, color_hex, created_by)
                     VALUES (:title, :description, :audience, :event_type, :event_date, :event_time, :publish_at, :location, :attendees, :status, :requires_travel, :requires_type_id, :competition_result, :color, :created_by)'
                );
                $stmt->execute([
                    'title' => $title, 'description' => $description !== '' ? $description : null, 'audience' => $audience !== '' ? $audience : null,
                    'event_type' => $eventType, 'event_date' => $eventDate, 'event_time' => $eventTime, 'location' => $location,
                    'attendees' => $attendees, 'status' => $status, 'requires_travel' => $requiresTravel,
                    'requires_type_id' => $requiresTypeId,
                    'competition_result' => $competitionResult !== '' ? $competitionResult : null,
                    'color' => $colors[array_rand($colors)], 'created_by' => $admin['user_id'],
                    'publish_at' => $publishAt,
                ]);
                $eventId = (int) $pdo->lastInsertId();
            }

            return response()->json(['success' => true, 'event_id' => $eventId, 'publish_at' => $publishAt]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** mark_attendance_action.php — mark a registered attendee Attended/Absent. */
    public function attendance(Request $request)
    {
        $input = $request->json()->all() ?: [];

        $attendanceId = (int) ($input['attendance_id'] ?? 0);
        $status = $input['status'] ?? '';
        $notes = trim((string) ($input['notes'] ?? ''));

        if ($attendanceId <= 0 || !in_array($status, ['Attended', 'Absent'], true)) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }

        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT ea.status attendance_status, e.status event_status
             FROM event_attendance ea JOIN events e ON e.event_id=ea.event_id
             WHERE ea.attendance_id=:id'
        );
        $stmt->execute(['id' => $attendanceId]);
        $attendance = $stmt->fetch();
        if (!$attendance) {
            return response()->json(['error' => 'Attendance record not found.'], 404);
        }
        if ($attendance['attendance_status'] === 'Cancelled') {
            return response()->json(['error' => 'A cancelled RSVP cannot be marked attended or absent.'], 409);
        }
        if (in_array($attendance['event_status'], ['Planning', 'Cancelled'], true)) {
            return response()->json(['error' => 'Attendance cannot be finalized while the event is planning or cancelled.'], 409);
        }

        $stmt = $pdo->prepare(
            'UPDATE event_attendance SET status = :status, marked_at = NOW(), notes = COALESCE(:notes, notes) WHERE attendance_id = :id'
        );
        $stmt->execute(['status' => $status, 'notes' => $notes !== '' ? $notes : null, 'id' => $attendanceId]);

        return response()->json(['success' => true]);
    }

    /**
     * QR check-in — a staff member scans a student's Event Check-In QR (their
     * unguessable users.qr_token) at the venue. A valid RSVP and every
     * event-specific eligibility/acknowledgment gate remain mandatory.
     */
    public function checkin(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $eventId = (int) ($input['event_id'] ?? 0);
        $token = trim($input['token'] ?? '');
        $mode = $input['mode'] ?? 'in';

        if ($eventId <= 0 || $token === '' || !in_array($mode, ['in', 'out'], true)) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }

        return DB::transaction(fn () => $this->scanEventAttendance($eventId, $token, $mode), 3);
    }

    private function scanEventAttendance(int $eventId, string $token, string $mode)
    {
        $admin = current_user();
        $pdo = getDB();
        $today = now('Asia/Manila')->toDateString();
        $stmt = $pdo->prepare('SELECT status, event_date, event_end_date, event_type, requires_travel, requires_application_type_id FROM events WHERE event_id = :id FOR UPDATE');
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();
        if (!$event) {
            $this->recordCheckinAttempt($pdo, null, null, (int) $admin['user_id'], $token, 'Rejected', 'Event not found.');
            return response()->json(['error' => 'Event not found.'], 404);
        }
        if (!EventSchedule::isAttendanceDate($event, $today)) {
            $message = $today < $event['event_date']
                ? 'QR attendance opens on the scheduled event date.'
                : 'This event is no longer open for check-in.';
            $this->recordCheckinAttempt($pdo, $eventId, null, (int) $admin['user_id'], $token, 'Rejected', $message);
            return response()->json(['error' => $message], 409);
        }

        $stmt = $pdo->prepare(
            "SELECT user_id, first_name, last_name, id_number, course FROM users WHERE qr_token = :token AND role = 'student' AND status = 'active' AND graduation_archived_at IS NULL"
        );
        $stmt->execute(['token' => $token]);
        $student = $stmt->fetch();
        if (!$student) {
            $this->recordCheckinAttempt($pdo, $eventId, null, (int) $admin['user_id'], $token, 'Rejected', 'QR code not recognized.');
            return response()->json(['error' => 'QR code not recognized.'], 404);
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM event_attendance WHERE event_id = :event_id AND user_id = :user_id FOR UPDATE'
        );
        $stmt->execute(['event_id' => $eventId, 'user_id' => $student['user_id']]);
        $attendance = $stmt->fetch();
        if (!$attendance || !in_array($attendance['status'], ['Registered', 'Attended'], true)) {
            $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Rejected', 'A valid RSVP is required before QR check-in.');
            return response()->json(['error' => 'A valid RSVP is required before QR check-in.'], 409);
        }
        if ($mode === 'in' && $attendance['status'] === 'Attended'
            && (!$attendance['marked_at'] || substr($attendance['marked_at'], 0, 10) >= $event['event_date'])) {
            $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Duplicate', 'Student is already checked in.');
            return response()->json(['error' => 'This student is already checked in.', 'attendanceId' => (int) $attendance['attendance_id']], 409);
        }
        if ((int) $event['requires_travel'] === 1 && empty($attendance['travel_acknowledged_at'])) {
            $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Rejected', 'Travel acknowledgment is missing.');
            return response()->json(['error' => 'Travel acknowledgment is required before check-in.'], 409);
        }
        if (stripos((string) $event['event_type'], 'Competition') !== false && empty($attendance['conduct_acknowledged_at'])) {
            $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Rejected', 'Code of Conduct acknowledgment is missing.');
            return response()->json(['error' => 'Code of Conduct acknowledgment is required before check-in.'], 409);
        }
        if ($event['requires_application_type_id'] !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE user_id=:user AND type_id=:type AND status='Approved'");
            $stmt->execute(['user' => $student['user_id'], 'type' => $event['requires_application_type_id']]);
            if ((int) $stmt->fetchColumn() < 1) {
                $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Rejected', 'Required approved application is missing.');
                return response()->json(['error' => 'This student does not meet the event eligibility requirement.'], 403);
            }
        }

        $attendanceId = (int) $attendance['attendance_id'];
        $time = now('Asia/Manila');
        $timeIn = $time;
        if ($mode === 'out') {
            $stmt = $pdo->prepare(
                "SELECT reason, MAX(attempted_at) scanned_at FROM event_checkin_attempts
                 WHERE event_id=:event AND user_id=:student AND outcome='Accepted'
                 AND attempted_at >= :today AND reason IN (:time_in, :time_out) GROUP BY reason"
            );
            $stmt->execute(['event' => $eventId, 'student' => $student['user_id'], 'today' => $today,
                'time_in' => EventSchedule::QR_TIME_IN, 'time_out' => EventSchedule::QR_TIME_OUT]);
            $scans = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
            $error = match (true) {
                $attendance['status'] !== 'Attended' || !isset($scans[EventSchedule::QR_TIME_IN]) => 'A QR time-in is required today before time-out.',
                isset($scans[EventSchedule::QR_TIME_OUT]) => 'This student already timed out.',
                strtotime($scans[EventSchedule::QR_TIME_IN]) + 60 > $time->timestamp => 'Wait until at least one full attendance minute is recorded.',
                default => null,
            };
            if ($error) {
                $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Rejected', $error);
                return response()->json(['error' => $error], 409);
            }
            $timeIn = \Illuminate\Support\Carbon::parse($scans[EventSchedule::QR_TIME_IN], 'Asia/Manila');
        } else {
            $stmt = $pdo->prepare("UPDATE event_attendance SET status='Attended', marked_at=:time, notes=:notes WHERE attendance_id=:id");
            $stmt->execute(['time' => $time->toDateTimeString(), 'notes' => 'QR check-in verified by OCA Administrator.', 'id' => $attendanceId]);
        }
        $reason = $mode === 'out' ? EventSchedule::QR_TIME_OUT : EventSchedule::QR_TIME_IN;
        $this->recordCheckinAttempt($pdo, $eventId, (int) $student['user_id'], (int) $admin['user_id'], $token, 'Accepted', $reason, $time->toDateTimeString());

        return response()->json([
            'success' => true,
            'attendanceId' => $attendanceId,
            'mode' => $mode,
            'timeIn' => $timeIn->format('M j, Y g:i A'),
            'timeOut' => $mode === 'out' ? $time->format('M j, Y g:i A') : null,
            'durationMinutes' => $mode === 'out' ? intdiv($time->timestamp - $timeIn->timestamp, 60) : null,
            'userId' => (int) $student['user_id'],
            'name' => $student['first_name'] . ' ' . $student['last_name'],
            'idNumber' => $student['id_number'],
            'course' => $student['course'],
        ]);
    }

    /** announcement_action.php — create/update ("save") or delete. */
    public function announcements(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'delete') {
            $id = (int) ($input['announcement_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid announcement.'], 400);
            }
            $stmt = $pdo->prepare('DELETE FROM announcements WHERE announcement_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        if ($action === 'save') {
            $id = (int) ($input['announcement_id'] ?? 0);
            $title = trim($input['title'] ?? '');
            $content = trim($input['content'] ?? '');
            $type = $input['type'] ?? 'General';
            $audience = trim($input['audience'] ?? 'All Students');
            $isUrgent = !empty($input['is_urgent']) ? 1 : 0;

            $allowedTypes = ['Audition', 'Stipend', 'Academic', 'General', 'Event'];
            $allowedAudiences = ['All Students', 'Cultural Artists', 'Active Members', 'Trainers', 'All Staff'];
            if ($title === '' || mb_strlen($title) > 200) {
                return response()->json(['error' => 'Enter an announcement title of up to 200 characters.'], 422);
            }
            if (!in_array($type, $allowedTypes, true) || !in_array($audience, $allowedAudiences, true)) {
                return response()->json(['error' => 'Choose a valid announcement type and audience.'], 422);
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE announcements SET title = :title, content = :content, tag = :tag, audience = :audience, is_urgent = :urgent WHERE announcement_id = :id'
                );
                $stmt->execute([
                    'title' => $title, 'content' => $content, 'tag' => $type, 'audience' => $audience, 'urgent' => $isUrgent, 'id' => $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO announcements (title, content, tag, audience, is_urgent, posted_by) VALUES (:title, :content, :tag, :audience, :urgent, :posted_by)'
                );
                $stmt->execute([
                    'title' => $title, 'content' => $content, 'tag' => $type, 'audience' => $audience, 'urgent' => $isUrgent, 'posted_by' => $admin['user_id'],
                ]);
                $id = (int) $pdo->lastInsertId();
            }

            return response()->json(['success' => true, 'announcement_id' => $id, 'audience' => $audience]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** faculty_complaint_action.php — "log" (auto-escalation) and "update_status". */
    public function facultyComplaints(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        // Non-admin reviewers (currently: College Dean, WI-OCA-09 Art. V Sec. 16-A.1)
        // may only update_status on First Violation complaints against faculty in
        // their own college — filing a new complaint and handling repeat offenses
        // (which escalate to a Grievance Board chaired by HRMO, not the Dean) stay
        // admin-only.
        if ($admin['role'] !== 'admin') {
            if ($admin['role'] !== 'college_dean' || $action !== 'update_status') {
                return response()->json(['error' => 'Not authorized for this action.'], 403);
            }
            $id = (int) ($input['complaint_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT college, escalation_level FROM faculty_noncompliance_complaints WHERE complaint_id = :id');
            $stmt->execute(['id' => $id]);
            $complaint = $stmt->fetch();
            if (!$complaint || $complaint['college'] !== ($admin['college'] ?? null)) {
                return response()->json(['error' => 'This complaint is not in your college.'], 403);
            }
            if ($complaint['escalation_level'] !== 'First Violation') {
                return response()->json(['error' => 'Repeated violations are handled by the Grievance Board, not the College Dean.'], 403);
            }
            if (!in_array($input['status'] ?? '', ['Dean Review', 'Written Warning Issued', 'Resolved'], true)) {
                return response()->json(['error' => 'Invalid status for a Dean to set.'], 422);
            }
        }

        if ($action === 'log') {
            $facultyName = trim($input['faculty_name'] ?? '');
            $college = trim($input['college'] ?? '');
            $rpagGroup = trim($input['rpag_group'] ?? '');
            $description = trim($input['description'] ?? '');

            if ($facultyName === '' || $description === '') {
                return response()->json(['error' => 'Faculty name and a description of the incident are required.'], 422);
            }

            $level = determine_escalation_level($pdo, $facultyName);

            $stmt = $pdo->prepare(
                'INSERT INTO faculty_noncompliance_complaints (faculty_name, college, rpag_group, description, escalation_level, filed_by)
                 VALUES (:name, :college, :rpag_group, :description, :level, :filer)'
            );
            $stmt->execute([
                'name' => $facultyName,
                'college' => $college !== '' ? $college : null,
                'rpag_group' => $rpagGroup !== '' ? $rpagGroup : null,
                'description' => $description,
                'level' => $level,
                'filer' => $admin['user_id'],
            ]);

            return response()->json([
                'success' => true,
                'complaint_id' => (int) $pdo->lastInsertId(),
                'escalation_level' => $level,
                'recommended_action' => escalation_recommended_action($level),
            ]);
        }

        if ($action === 'update_status') {
            $id = (int) ($input['complaint_id'] ?? 0);
            $status = $input['status'] ?? '';
            $allowed = ['Submitted', 'Dean Review', 'Written Warning Issued', 'Grievance Board', 'Resolved'];
            if ($id <= 0 || !in_array($status, $allowed, true)) {
                return response()->json(['error' => 'Invalid complaint or status.'], 422);
            }
            $stmt = $pdo->prepare('UPDATE faculty_noncompliance_complaints SET status = :status WHERE complaint_id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    public function createTrainerAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', 'not_regex:/\A\d{2}-\d{4,10}@g\.batstate-u\.edu\.ph\z/i', 'unique:users,email'],
            'password' => 'required|string|min:12|max:72',
        ], ['email.not_regex' => 'Use a trainer email address. Student sign-in addresses are reserved.']);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();
        $name = $data['first_name'].' '.$data['last_name'];
        if (mb_strlen($name) > 150) {
            return response()->json(['error' => 'The trainer’s full name must be at most 150 characters.'], 422);
        }
        if (strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
            return response()->json(['error' => 'The initial password must fit within 72 bytes and contain no null characters.'], 422);
        }

        try {
            $id = DB::table('users')->insertGetId([
                'role' => 'trainer',
                'status' => 'active',
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['error' => 'That email address is already used by another account.'], 422);
        }

        return response()->json(['trainer_user_id' => $id, 'trainer_name' => $name], 201);
    }

    /** Save trainer qualifications and maintain their approved rates. */
    public function trainerEvaluations(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if (in_array($action, ['evaluate', 'update'], true)) {
            $rules = ['discipline' => 'nullable|string|max:150'];
            foreach (array_keys(ARTEMIS_TRAINER_RUBRIC_CRITERIA) as $key) {
                $rules['score_'.$key] = 'required|integer|between:1,5';
            }
            $validator = Validator::make($input, $rules);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()->first()], 422);
            }
            $data = $validator->validated();
            $scores = [];
            foreach (array_keys(ARTEMIS_TRAINER_RUBRIC_CRITERIA) as $key) {
                $scores['score_'.$key] = (int) $data['score_'.$key];
            }

            $total = array_sum($scores);
            $level = compute_trainer_level($total);
            $record = $scores + [
                'discipline' => $data['discipline'] ?? null,
                'total_score' => $total,
                'recommended_level' => $level['name'],
                'recommended_salary_grade' => $level['salary_grade'],
                'evaluated_by' => $admin['user_id'],
            ];
            if ($action === 'update') {
                $evaluationId = filter_var($input['evaluation_id'] ?? null, FILTER_VALIDATE_INT);
                $evaluation = DB::table('trainer_evaluations')->where('evaluation_id', $evaluationId ?: 0);
                $trainer = $evaluation->first(['trainer_user_id', 'trainer_name']);
                if (!$trainer || ($evaluation->update($record) === 0 && !$evaluation->exists())) {
                    return response()->json(['error' => 'Evaluation record not found.'], 404);
                }
                $trainerUserId = $trainer->trainer_user_id === null ? null : (int) $trainer->trainer_user_id;
                $trainerName = $trainer->trainer_name;
            } else {
                $trainerUserId = filter_var($input['trainer_user_id'] ?? null, FILTER_VALIDATE_INT);
                $trainer = DB::table('users')->where('user_id', $trainerUserId ?: 0)
                    ->where('role', 'trainer')->where('status', 'active')->first(['first_name', 'last_name']);
                if (!$trainer) {
                    return response()->json(['error' => 'Select a valid active trainer account.'], 422);
                }
                $trainerName = mb_substr(trim($trainer->first_name.' '.$trainer->last_name), 0, 150);
                $evaluationId = DB::table('trainer_evaluations')->insertGetId($record + [
                    'trainer_name' => $trainerName,
                    'trainer_user_id' => $trainerUserId,
                ]);
            }

            return response()->json([
                'success' => true,
                'evaluation_id' => $evaluationId,
                'total_score' => $total,
                'trainer_user_id' => $trainerUserId,
                'trainer_name' => $trainerName,
                'level' => $level,
            ]);
        }

        if ($action === 'set_honorarium') {
            $id = (int) ($input['evaluation_id'] ?? 0);
            $rawHourlyRate = $input['hourly_rate'] ?? '';

            if ($id <= 0) {
                return response()->json(['error' => 'Invalid evaluation record.'], 400);
            }
            if ($rawHourlyRate === '' || !is_numeric($rawHourlyRate) || (float) $rawHourlyRate <= 0 || (float) $rawHourlyRate > 999999.99) {
                return response()->json(['error' => 'Enter a valid approved hourly rate greater than zero.'], 422);
            }
            $hourlyRate = round((float) $rawHourlyRate, 2);

            $stmt = $pdo->prepare(
                'UPDATE trainer_evaluations SET hourly_rate = :rate WHERE evaluation_id = :id'
            );
            $stmt->execute(['rate' => $hourlyRate, 'id' => $id]);

            if ($stmt->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT COUNT(*) FROM trainer_evaluations WHERE evaluation_id = :id');
                $exists->execute(['id' => $id]);
                if (!(int) $exists->fetchColumn()) {
                    return response()->json(['error' => 'Evaluation record not found.'], 404);
                }
            }

            $pdo->prepare("UPDATE honorarium_claims c JOIN trainer_evaluations e ON e.trainer_user_id=c.trainer_user_id
                SET c.hourly_rate=e.hourly_rate,c.gross_amount=ROUND(c.verified_hours*e.hourly_rate,2)
                WHERE e.evaluation_id=? AND c.status='Submitted' AND c.hourly_rate=0")->execute([$id]);
            return response()->json(['success' => true, 'hourly_rate' => $hourlyRate]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['evaluation_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid evaluation record.'], 400);
            }
            $stmt = $pdo->prepare('DELETE FROM trainer_evaluations WHERE evaluation_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /**
     * Honoraria for one-off Resource Persons, Facilitators, and Judges in culture and
     * arts activities/competitions (Art. VI Sec. 18) — distinct from trainer_evaluations,
     * which covers the regular Training Specialist I-V contract-of-service trainers.
     */
    public function honoraria(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $personName = trim($input['person_name'] ?? '');
            $role = $input['role'] ?? '';
            $activityName = trim($input['activity_name'] ?? '');
            $activityDate = trim($input['activity_date'] ?? '');
            $discipline = trim($input['discipline'] ?? '');
            $amount = ($input['amount'] ?? '') !== '' ? round((float) $input['amount'], 2) : null;

            $allowedRoles = ['Resource Person', 'Facilitator', 'Judge'];
            if ($personName === '' || !in_array($role, $allowedRoles, true) || $activityName === '') {
                return response()->json(['error' => 'Please provide the person\'s name, role, and activity name.'], 422);
            }
            $ts = strtotime($activityDate);
            if (!$ts) {
                return response()->json(['error' => 'Please provide a valid activity date.'], 422);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO activity_honoraria (person_name, role, activity_name, activity_date, discipline, amount, granted_by)
                 VALUES (:name, :role, :activity, :date, :discipline, :amount, :granted_by)'
            );
            $stmt->execute([
                'name' => $personName,
                'role' => $role,
                'activity' => $activityName,
                'date' => date('Y-m-d', $ts),
                'discipline' => $discipline !== '' ? $discipline : null,
                'amount' => $amount,
                'granted_by' => $admin['user_id'],
            ]);

            return response()->json(['success' => true, 'honorarium_id' => (int) $pdo->lastInsertId()]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['honorarium_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            $stmt = $pdo->prepare('DELETE FROM activity_honoraria WHERE honorarium_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** Trainer contract-of-service compliance register (Manual Art. VI Sec. 17). */
    public function trainerEngagements(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $trainerId = (int) ($input['trainer_user_id'] ?? 0);
        $contract = trim((string) ($input['contract_reference'] ?? ''));
        $mode = trim((string) ($input['service_mode'] ?? ''));
        $place = trim((string) ($input['service_place'] ?? ''));
        $start = trim((string) ($input['start_date'] ?? ''));
        $end = trim((string) ($input['end_date'] ?? ''));
        $plan = trim((string) ($input['training_plan'] ?? ''));
        $consent = trim((string) ($input['external_consent_reference'] ?? ''));
        $dtr = trim((string) ($input['dtr_iawaar_reference'] ?? ''));
        $review = trim((string) ($input['performance_review_reference'] ?? ''));
        $approval = trim((string) ($input['approval_reference'] ?? ''));
        $status = trim((string) ($input['status'] ?? 'For Approval'));
        $termination = trim((string) ($input['termination_note'] ?? ''));
        $statuses = ['For Approval','Approved','Active','Completed','Terminated'];

        if ($trainerId <= 0 || $contract === '' || $mode === '' || $place === '' || !strtotime($start) || !strtotime($end) || strtotime($end) < strtotime($start) || $plan === '' || $approval === '' || !in_array($status, $statuses, true)) {
            return response()->json(['error' => 'Trainer, contract and approval references, mode/place, valid service dates, training plan, and status are required.'], 422);
        }
        if ($status === 'Completed' && ($dtr === '' || $review === '')) {
            return response()->json(['error' => 'A completed engagement requires DTR/IAWAAR and performance-review references.'], 422);
        }
        if ($status === 'Terminated' && $termination === '') {
            return response()->json(['error' => 'Record the termination basis for a terminated engagement.'], 422);
        }
        $pdo = getDB();
        $trainer = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id=:id AND role='trainer' AND status='active'");
        $trainer->execute(['id' => $trainerId]);
        if (!(int) $trainer->fetchColumn()) return response()->json(['error' => 'Select a valid active trainer account.'], 422);

        try {
            $stmt = $pdo->prepare('INSERT INTO trainer_service_engagements (trainer_user_id,contract_reference,service_mode,service_place,start_date,end_date,training_plan,external_consent_reference,dtr_iawaar_reference,performance_review_reference,approval_reference,status,termination_note,recorded_by) VALUES (:trainer,:contract,:mode,:place,:start,:end,:plan,:consent,:dtr,:review,:approval,:status,:termination,:recorded_by)');
            $stmt->execute(['trainer' => $trainerId, 'contract' => $contract, 'mode' => $mode, 'place' => $place, 'start' => date('Y-m-d', strtotime($start)), 'end' => date('Y-m-d', strtotime($end)), 'plan' => $plan, 'consent' => $consent ?: null, 'dtr' => $dtr ?: null, 'review' => $review ?: null, 'approval' => $approval, 'status' => $status, 'termination' => $termination ?: null, 'recorded_by' => current_user()['user_id']]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') return response()->json(['error' => 'That contract reference is already recorded for this trainer.'], 409);
            throw $e;
        }
        return response()->json(['success' => true, 'engagement_id' => (int) $pdo->lastInsertId()]);
    }

    /**
     * BANTOG Evaluator Panel (Art. VIII Sec. 24) — "Each year, the Director of the
     * Office of Culture and Arts shall submit the list of evaluators... which shall
     * be endorsed to the University President for approval." Recorded here so the
     * currently-serving committee is on file rather than only known informally.
     */
    public function bantogEvaluators(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $pdo = getDB();

        if ($action === 'save') {
            $name = trim($input['name'] ?? '');
            $position = trim($input['position'] ?? '');
            $academicYear = trim($input['academic_year'] ?? '');

            if ($name === '' || $position === '' || $academicYear === '') {
                return response()->json(['error' => 'Please provide the evaluator\'s name, position, and academic year.'], 422);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO bantog_evaluators (name, position, academic_year) VALUES (:name, :position, :year)'
            );
            $stmt->execute(['name' => $name, 'position' => $position, 'year' => $academicYear]);

            return response()->json(['success' => true, 'evaluator_id' => (int) $pdo->lastInsertId()]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['evaluator_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            $stmt = $pdo->prepare('DELETE FROM bantog_evaluators WHERE evaluator_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /**
     * Collaboration with Culture and Arts Agencies and Organizations (Art. XIII) —
     * tracks prospective/active partner organizations through survey, proposal,
     * approval, and MOA stages (Sec. 50-55).
     */
    public function partnerships(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $validation = Validator::make($input, [
                'name' => 'required|string|max:200',
                'contact_person' => 'nullable|string|max:150',
                'contact_email' => 'nullable|string|max:150',
                'contact_phone' => 'nullable|string|max:30',
                'approval_reference' => 'nullable|string|max:150',
                'evaluation_reference' => 'nullable|string|max:150',
            ], [], [
                'name' => 'organization name',
                'approval_reference' => 'OCA decision reference',
                'evaluation_reference' => 'joint evaluation report reference',
            ]);
            if ($validation->fails()) {
                return response()->json(['error' => $validation->errors()->first()], 422);
            }

            $id = (int) ($input['partner_id'] ?? 0);
            $name = trim($input['name'] ?? '');
            $orgType = $input['org_type'] ?? 'Other';
            $contactPerson = trim($input['contact_person'] ?? '');
            $contactEmail = trim($input['contact_email'] ?? '');
            $contactPhone = trim($input['contact_phone'] ?? '');
            $status = $input['status'] ?? 'Prospective';
            $proposalSummary = trim($input['proposal_summary'] ?? '');
            $approvalReference = trim($input['approval_reference'] ?? '');
            $collaborationScope = trim($input['collaboration_scope'] ?? '');
            $jointCommittee = trim($input['joint_committee'] ?? '');
            $evaluationReference = trim($input['evaluation_reference'] ?? '');
            $moaSignedDate = trim($input['moa_signed_date'] ?? '');
            $moaExpiryDate = trim($input['moa_expiry_date'] ?? '');
            $notes = trim($input['notes'] ?? '');

            $allowedTypes = ['Government Cultural Agency', 'International Cultural Institution', 'NGO', 'Cultural Institution', 'Community/Indigenous Group', 'Other'];
            $allowedStatus = ['Prospective', 'Proposal Submitted', 'Approved', 'Active MOA', 'Completed', 'Declined'];
            if ($name === '' || !in_array($orgType, $allowedTypes, true) || !in_array($status, $allowedStatus, true)) {
                return response()->json(['error' => 'Please provide the organization name and a valid type/status.'], 422);
            }
            if ($id === 0 && $status !== 'Prospective') {
                return response()->json(['error' => 'New partnership records must begin as Prospective so the required survey and review trail is preserved.'], 409);
            }
            if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['error' => 'Please enter a valid contact email.'], 422);
            }
            $stmt = $pdo->prepare('SELECT partner_id FROM partner_organizations WHERE LOWER(name)=LOWER(:name) AND partner_id<>:id LIMIT 1');
            $stmt->execute(['name' => $name, 'id' => $id]);
            if ($stmt->fetchColumn()) {
                return response()->json(['error' => 'This organization already has a partnership record. Update the existing record instead.'], 409);
            }
            if (in_array($status, ['Proposal Submitted', 'Approved', 'Active MOA', 'Completed'], true) && $proposalSummary === '') {
                return response()->json(['error' => 'Record the Section 51 proposal summary before moving beyond the prospective survey stage.'], 422);
            }
            if (in_array($status, ['Approved', 'Active MOA', 'Completed'], true) && $approvalReference === '') {
                return response()->json(['error' => 'Record the OCA decision reference for an approved partnership.'], 422);
            }
            if (in_array($status, ['Active MOA', 'Completed'], true) && ($moaSignedDate === '' || $collaborationScope === '')) {
                return response()->json(['error' => 'An active or completed formal partnership requires its signed date and collaboration/MOA scope.'], 422);
            }
            if ($status === 'Completed' && $evaluationReference === '') {
                return response()->json(['error' => 'Record the Section 55 joint evaluation report reference before completing the partnership.'], 422);
            }

            $parseDate = static function (string $value): ?string {
                if ($value === '') {
                    return null;
                }
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                $errors = \DateTimeImmutable::getLastErrors();
                if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
                    return null;
                }
                return $date->format('Y-m-d');
            };
            $signedDate = $parseDate($moaSignedDate);
            $expiryDate = $parseDate($moaExpiryDate);
            if (($moaSignedDate !== '' && $signedDate === null) || ($moaExpiryDate !== '' && $expiryDate === null)) {
                return response()->json(['error' => 'Please provide valid MOA signed and expiry/review dates.'], 422);
            }
            if ($signedDate !== null && $expiryDate !== null && $expiryDate < $signedDate) {
                return response()->json(['error' => 'The MOA expiry/review date cannot be earlier than its signed date.'], 422);
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT status FROM partner_organizations WHERE partner_id=:id');
                $stmt->execute(['id' => $id]);
                $existingStatus = $stmt->fetchColumn();
                if ($existingStatus === false) {
                    return response()->json(['error' => 'Partner organization not found.'], 404);
                }
                $allowedTransitions = [
                    'Prospective' => ['Prospective', 'Proposal Submitted', 'Declined'],
                    'Proposal Submitted' => ['Proposal Submitted', 'Approved', 'Declined'],
                    'Approved' => ['Approved', 'Active MOA', 'Declined'],
                    'Active MOA' => ['Active MOA', 'Completed'],
                    'Completed' => ['Completed'],
                    'Declined' => ['Declined'],
                ];
                if (!in_array($status, $allowedTransitions[$existingStatus] ?? [$existingStatus], true)) {
                    return response()->json(['error' => 'That stage change is outside the controlled partnership workflow. Advance one stage at a time from survey through proposal, approval, active MOA, and joint evaluation.'], 409);
                }
                $stmt = $pdo->prepare(
                    'UPDATE partner_organizations SET name = :name, org_type = :org_type, contact_person = :contact_person,
                     contact_email = :contact_email, contact_phone = :contact_phone, status = :status,
                     proposal_summary = :proposal_summary, approval_reference=:approval_reference, collaboration_scope=:collaboration_scope,
                     joint_committee=:joint_committee, moa_signed_date = :signed_date, moa_expiry_date = :expiry_date,
                     evaluation_reference=:evaluation_reference, notes = :notes
                     WHERE partner_id = :id'
                );
                $stmt->execute([
                    'name' => $name, 'org_type' => $orgType, 'contact_person' => $contactPerson !== '' ? $contactPerson : null,
                    'contact_email' => $contactEmail !== '' ? $contactEmail : null, 'contact_phone' => $contactPhone !== '' ? $contactPhone : null,
                    'status' => $status, 'proposal_summary' => $proposalSummary !== '' ? $proposalSummary : null,
                    'approval_reference' => $approvalReference ?: null, 'collaboration_scope' => $collaborationScope ?: null,
                    'joint_committee' => $jointCommittee ?: null, 'signed_date' => $signedDate, 'expiry_date' => $expiryDate,
                    'evaluation_reference' => $evaluationReference ?: null, 'notes' => $notes !== '' ? $notes : null, 'id' => $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO partner_organizations (name,org_type,contact_person,contact_email,contact_phone,status,proposal_summary,approval_reference,collaboration_scope,joint_committee,moa_signed_date,moa_expiry_date,evaluation_reference,notes,created_by)
                     VALUES (:name,:org_type,:contact_person,:contact_email,:contact_phone,:status,:proposal_summary,:approval_reference,:collaboration_scope,:joint_committee,:signed_date,:expiry_date,:evaluation_reference,:notes,:created_by)'
                );
                $stmt->execute([
                    'name' => $name, 'org_type' => $orgType, 'contact_person' => $contactPerson !== '' ? $contactPerson : null,
                    'contact_email' => $contactEmail !== '' ? $contactEmail : null, 'contact_phone' => $contactPhone !== '' ? $contactPhone : null,
                    'status' => $status, 'proposal_summary' => $proposalSummary !== '' ? $proposalSummary : null,
                    'approval_reference' => $approvalReference ?: null, 'collaboration_scope' => $collaborationScope ?: null,
                    'joint_committee' => $jointCommittee ?: null, 'signed_date' => $signedDate, 'expiry_date' => $expiryDate,
                    'evaluation_reference' => $evaluationReference ?: null, 'notes' => $notes !== '' ? $notes : null,
                    'created_by' => $admin['user_id'],
                ]);
                $id = (int) $pdo->lastInsertId();
            }

            return response()->json(['success' => true, 'partner_id' => $id]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['partner_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            $stmt = $pdo->prepare(
                'SELECT status, proposal_summary, approval_reference, collaboration_scope, joint_committee,
                        moa_signed_date, evaluation_reference, notes
                 FROM partner_organizations WHERE partner_id=:id'
            );
            $stmt->execute(['id' => $id]);
            $partner = $stmt->fetch();
            if (!$partner) {
                return response()->json(['error' => 'Partner organization not found.'], 404);
            }
            $hasGovernanceEvidence = collect([
                $partner['proposal_summary'], $partner['approval_reference'], $partner['collaboration_scope'],
                $partner['joint_committee'], $partner['moa_signed_date'], $partner['evaluation_reference'], $partner['notes'],
            ])->contains(fn ($value) => $value !== null && trim((string) $value) !== '');
            if ($partner['status'] !== 'Prospective' || $hasGovernanceEvidence) {
                return response()->json([
                    'error' => 'Developed partnership records cannot be deleted. Use the controlled stage and monitoring notes to preserve the governance trail.',
                ], 409);
            }
            $stmt = $pdo->prepare('DELETE FROM partner_organizations WHERE partner_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /**
     * Prospective appeals use one OCA-owned chain. TAO-era fields and history
     * remain available as legacy audit evidence, but TAO no longer mutates an
     * active appeal or owns a progress stage.
     */
    public function admissionAppeals(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        $id = (int) ($input['appeal_id'] ?? 0);
        if ($id <= 0) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }
        $stmt = $pdo->prepare('SELECT * FROM admission_appeals WHERE appeal_id = :id');
        $stmt->execute(['id' => $id]);
        $appeal = $stmt->fetch();
        if (!$appeal) {
            return response()->json(['error' => 'Appeal not found.'], 404);
        }

        if (($admin['role'] ?? null) !== 'admin') {
            return response()->json([
                'error' => 'TAO Central is read-only for legacy appeal records. OCA owns the active prospective appeal workflow.',
            ], 403);
        }

        // A decided appeal is an immutable audit record, including its notes.
        if (in_array($appeal['status'], ['Approved', 'Rejected'], true)) {
            return response()->json(['error' => 'This appeal already has a final decision.'], 409);
        }

        if ($action === 'remark') {
            $remarks = trim($input['remarks'] ?? '');
            if ($remarks === '') {
                return response()->json(['error' => 'Remark text is required.'], 422);
            }
            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                // Save only fields explicitly sent by the OCA client. This lets
                // screening and evaluation notes be saved without clearing one
                // another, while retaining all legacy TAO columns untouched.
                $sets = ['remarks = :remarks'];
                $params = ['remarks' => $remarks, 'id' => $id];
                foreach ([
                    'achievement_evidence_verified',
                    'secondary_completion_verified',
                    'good_conduct_verified',
                    'documents_verified',
                ] as $field) {
                    if (array_key_exists($field, $input)) {
                        $sets[] = "{$field} = :{$field}";
                        $params[$field] = filter_var($input[$field], FILTER_VALIDATE_BOOL) ? 1 : 0;
                    }
                }
                foreach (['oca_screening_reference', 'oca_evaluation_reference'] as $field) {
                    if (array_key_exists($field, $input)) {
                        $sets[] = "{$field} = :{$field}";
                        $params[$field] = trim((string) $input[$field]) ?: null;
                    }
                }
                $stmt = $pdo->prepare('UPDATE admission_appeals SET ' . implode(', ', $sets) . ' WHERE appeal_id = :id');
                $stmt->execute($params);

                $authorityReference = trim((string) (
                    $input['oca_evaluation_reference']
                    ?? $input['oca_screening_reference']
                    ?? $appeal['oca_evaluation_reference']
                    ?? $appeal['oca_screening_reference']
                    ?? ''
                ));

                record_admission_appeal_history(
                    $pdo,
                    $id,
                    $appeal['status'],
                    $appeal['status'],
                    'note_updated',
                    $remarks,
                    $authorityReference !== '' ? $authorityReference : null,
                    $admin
                );
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('admission_appeal_remark: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to save the appeal review record.'], 500);
            }

            return response()->json(['success' => true, 'field' => 'remarks']);
        }

        $chain = ARTEMIS_APPEAL_CHAIN;

        if ($action === 'advance') {
            $currentIdx = array_search($appeal['status'], $chain, true);
            if ($currentIdx === false || $currentIdx >= count($chain) - 1) {
                return response()->json(['error' => 'This appeal is already at OCA Decision. Use Approve or Reject.'], 409);
            }
            $newStatus = $chain[$currentIdx + 1];
            $ocaNote = trim($input['remarks'] ?? '');
            if ($ocaNote === '') {
                return response()->json(['error' => 'Record the OCA review basis before moving this appeal forward.'], 422);
            }

            $screening = [];
            $screeningReference = trim((string) ($input['oca_screening_reference'] ?? ($appeal['oca_screening_reference'] ?? '')));
            $evaluationReference = trim((string) ($input['oca_evaluation_reference'] ?? ($appeal['oca_evaluation_reference'] ?? '')));
            if ($appeal['status'] === 'Under Review (OCA)') {
                foreach ([
                    'achievement_evidence_verified',
                    'secondary_completion_verified',
                    'good_conduct_verified',
                    'documents_verified',
                ] as $field) {
                    $screening[$field] = array_key_exists($field, $input)
                        ? filter_var($input[$field], FILTER_VALIDATE_BOOL)
                        : (bool) ($appeal[$field] ?? false);
                }

                $missingEvidence = [];
                foreach ([
                    'certificates_path' => 'certificates or awards',
                    'recommendation_letter_path' => 'trainer recommendation letter',
                    'school_statement_path' => 'secondary-school culture and arts statement',
                ] as $column => $label) {
                    if (empty($appeal[$column]) || resolve_artemis_document_path((string) $appeal[$column]) === null) {
                        $missingEvidence[] = $label;
                    }
                }
                if ($missingEvidence !== []) {
                    return response()->json([
                        'error' => 'Cannot complete OCA screening. Missing or inaccessible evidence: ' . implode(', ', $missingEvidence) . '.',
                    ], 422);
                }
                if (in_array(false, $screening, true)) {
                    return response()->json(['error' => 'Complete all four Manual-based eligibility checks before OCA evaluation.'], 422);
                }
                if ($screeningReference === '') {
                    return response()->json(['error' => 'An OCA screening reference is required before evaluation.'], 422);
                }
            }
            if ($appeal['status'] === 'Evaluation Stage (OCA)' && $evaluationReference === '') {
                return response()->json(['error' => 'An OCA evaluation reference is required before the decision stage.'], 422);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                if ($appeal['status'] === 'Under Review (OCA)') {
                    $stmt = $pdo->prepare(
                        'UPDATE admission_appeals
                         SET status = :status, reviewed_by = :reviewer, remarks = :remarks,
                             achievement_evidence_verified = :achievement_evidence_verified,
                             secondary_completion_verified = :secondary_completion_verified,
                             good_conduct_verified = :good_conduct_verified,
                             documents_verified = :documents_verified,
                             oca_screening_reference = :oca_screening_reference,
                             oca_screened_by = :oca_screened_by, oca_screened_at = NOW()
                         WHERE appeal_id = :id'
                    );
                    $stmt->execute([
                        'status' => $newStatus,
                        'reviewer' => $admin['user_id'],
                        'remarks' => $ocaNote,
                        'achievement_evidence_verified' => (int) $screening['achievement_evidence_verified'],
                        'secondary_completion_verified' => (int) $screening['secondary_completion_verified'],
                        'good_conduct_verified' => (int) $screening['good_conduct_verified'],
                        'documents_verified' => (int) $screening['documents_verified'],
                        'oca_screening_reference' => $screeningReference,
                        'oca_screened_by' => $admin['user_id'],
                        'id' => $id,
                    ]);
                } elseif ($appeal['status'] === 'Evaluation Stage (OCA)') {
                    $stmt = $pdo->prepare(
                        'UPDATE admission_appeals
                         SET status = :status, reviewed_by = :reviewer, remarks = :remarks,
                             oca_evaluation_reference = :reference,
                             oca_evaluated_by = :evaluator, oca_evaluated_at = NOW()
                         WHERE appeal_id = :id'
                    );
                    $stmt->execute([
                        'status' => $newStatus,
                        'reviewer' => $admin['user_id'],
                        'remarks' => $ocaNote,
                        'reference' => $evaluationReference,
                        'evaluator' => $admin['user_id'],
                        'id' => $id,
                    ]);
                } else {
                    $stmt = $pdo->prepare('UPDATE admission_appeals SET status = :status, reviewed_by = :reviewer, remarks = :remarks WHERE appeal_id = :id');
                    $stmt->execute(['status' => $newStatus, 'reviewer' => $admin['user_id'], 'remarks' => $ocaNote, 'id' => $id]);
                }
                $historyReference = $appeal['status'] === 'Evaluation Stage (OCA)'
                    ? $evaluationReference
                    : ($appeal['status'] === 'Under Review (OCA)' ? $screeningReference : '');
                record_admission_appeal_history(
                    $pdo,
                    $id,
                    $appeal['status'],
                    $newStatus,
                    'advanced',
                    $ocaNote,
                    $historyReference !== '' ? $historyReference : null,
                    $admin
                );
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('admission_appeal_advance: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to advance the appeal.'], 500);
            }
            $this->notifyAppealStatus($appeal, $newStatus, $ocaNote);
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'remarks' => $ocaNote,
                'screening' => $screening,
                'oca_screening_reference' => $screeningReference ?: null,
                'oca_evaluation_reference' => $evaluationReference ?: null,
            ]);
        }

        if (in_array($action, ['approve', 'reject'], true)) {
            $remarks = trim($input['remarks'] ?? '');
            if ($appeal['status'] !== 'For OCA Decision') {
                return response()->json(['error' => 'OCA can record the final result only at the OCA Decision stage.'], 409);
            }
            if ($remarks === '') {
                return response()->json(['error' => 'Record the OCA decision basis before releasing the result.'], 422);
            }
            $decisionReference = trim((string) ($input['decision_reference'] ?? ''));
            $decisionDate = trim((string) ($input['decision_date'] ?? ''));
            if ($decisionReference === '') {
                return response()->json(['error' => 'Record the official OCA decision reference.'], 422);
            }
            $parsedDecisionDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $decisionDate);
            if (!$parsedDecisionDate || $parsedDecisionDate->format('Y-m-d') !== $decisionDate || $decisionDate > date('Y-m-d')) {
                return response()->json(['error' => 'Record a valid OCA decision date that is not in the future.'], 422);
            }
            $newStatus = $action === 'approve' ? 'Approved' : 'Rejected';

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'UPDATE admission_appeals
                     SET status = :status, reviewed_by = :reviewer, remarks = :remarks,
                         oca_decision_reference = :decision_reference,
                         oca_decision_date = :decision_date,
                         oca_decided_by = :decision_actor, decided_at = NOW()
                     WHERE appeal_id = :id AND status = \'For OCA Decision\''
                );
                $stmt->execute([
                    'status' => $newStatus, 'reviewer' => $admin['user_id'],
                    'remarks' => $remarks,
                    'decision_reference' => $decisionReference,
                    'decision_date' => $decisionDate,
                    'decision_actor' => $admin['user_id'],
                    'id' => $id,
                ]);
                if (!$stmt->rowCount()) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'The appeal has already moved to another stage.'], 409);
                }
                record_admission_appeal_history(
                    $pdo,
                    $id,
                    $appeal['status'],
                    $newStatus,
                    $action === 'approve' ? 'approved' : 'rejected',
                    $remarks,
                    $decisionReference,
                    $admin
                );
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('admission_appeal_decision: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to record the appeal decision.'], 500);
            }
            $this->notifyAppealStatus($appeal, $newStatus, $remarks);
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'decision_reference' => $decisionReference,
                'decision_date' => $decisionDate,
            ]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** Best-effort status-update email to the appellant — same pattern as ApplicationController::review(). */
    private function notifyAppealStatus(array $appeal, string $newStatus, string $remarks): void
    {
        if (!mail_is_configured()) {
            return;
        }
        $reference = 'APPEAL-' . str_pad((string) $appeal['appeal_id'], 5, '0', STR_PAD_LEFT);
        $statusColor = $newStatus === 'Approved' ? '#15803D' : ($newStatus === 'Rejected' ? '#B91C1C' : '#B11226');
        $body = "<p>Your admission appeal <strong>{$reference}</strong> has a status update.</p>"
            . "<p style=\"text-align:center; margin: 20px 0;\"><span style=\"display:inline-block; background:{$statusColor}1a; color:{$statusColor}; padding:8px 20px; border-radius:20px; font-weight:600; font-size:13px;\">" . e($newStatus) . "</span></p>"
            . ($remarks !== '' ? "<p><strong>Remarks:</strong> " . nl2br(e($remarks)) . "</p>" : '')
            . "<p style=\"font-size:12px; color:#9CA3AF;\">Track this appeal any time at " . APP_URL . "/track using reference {$reference} and the email you applied with.</p>";
        send_email(
            $appeal['email'],
            $appeal['full_name'],
            "ARTEMIS: {$reference} is now {$newStatus}",
            email_layout('Admission Appeal Status Update', $body)
        );
    }

    /**
     * Academic Support tutoring/mentoring evidence and probation clearance
     * (Art. V Sec. 15-C, 15-D). OCA records its transmittal and the College
     * Dean's mentor assignment; ARTEMIS never selects the mentor itself.
     */
    public function academicSupport(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'verify_grade_report') {
            $reportId = (int) ($input['report_id'] ?? 0);
            $decision = trim((string) ($input['decision'] ?? ''));
            $verificationNotes = trim((string) ($input['verification_notes'] ?? ''));
            if ($reportId <= 0 || !in_array($decision, ['Verified', 'Returned'], true) || $verificationNotes === '') {
                return response()->json(['error' => 'Report, review decision, and OCA verification note are required.'], 422);
            }

            $stmt = $pdo->prepare(
                "SELECT * FROM academic_monitoring_reports
                 WHERE report_id = :id AND verification_status = 'Submitted'"
            );
            $stmt->execute(['id' => $reportId]);
            $report = $stmt->fetch();
            if (!$report) {
                return response()->json(['error' => 'Submitted grade evidence was not found or was already reviewed.'], 409);
            }
            if (empty($report['grade_document_path'])) {
                return response()->json(['error' => 'A private grade-evidence file is required before OCA can record a finding.'], 422);
            }

            $sourceReference = null;
            $confirmedFailingGrade = (int) $report['has_failing_grade'];
            if ($decision === 'Verified' && !empty($report['grade_document_sha256'])) {
                $sourceReference = is_string($input['grade_source_reference'] ?? null) ? trim($input['grade_source_reference']) : '';
                $finding = $input['confirmed_grade_finding'] ?? null;
                if ($sourceReference === '' || mb_strlen($sourceReference) > 180
                    || !in_array($finding, ['Passing', 'Failing'], true)) {
                    return response()->json(['error' => 'Record the portal or Registrar reference and the confirmed grade finding.'], 422);
                }

                $path = resolve_artemis_document_path($report['grade_document_path']);
                $digest = $path === null ? false : hash_file('sha256', $path);
                if ($digest === false || !hash_equals($report['grade_document_sha256'], $digest)) {
                    return response()->json(['error' => 'The stored grade evidence is unavailable or changed. Return the report for a fresh copy.'], 422);
                }
                $confirmedFailingGrade = (int) ($finding === 'Failing');
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) {
                $pdo->beginTransaction();
            }
            try {
                $stmt = $pdo->prepare(
                    "UPDATE academic_monitoring_reports SET verification_status = :decision,
                     verification_notes = :notes, verified_by = :verified_by, verified_at = NOW(),
                     grade_source_reference = :source, has_failing_grade = :failing_grade
                     WHERE report_id = :id AND verification_status = 'Submitted' AND grade_document_path = :document"
                );
                $stmt->execute([
                    'decision' => $decision, 'notes' => $verificationNotes,
                    'verified_by' => $admin['user_id'], 'id' => $reportId,
                    'source' => $sourceReference, 'failing_grade' => $confirmedFailingGrade,
                    'document' => $report['grade_document_path'],
                ]);
                if ($stmt->rowCount() === 0) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'The grade report changed. Reload the evidence before reviewing it.'], 409);
                }

                $probationApplied = false;
                if ($decision === 'Verified' && $confirmedFailingGrade === 1) {
                    $stmt = $pdo->prepare('SELECT profile_id FROM performer_profiles WHERE user_id = :uid');
                    $stmt->execute(['uid' => $report['user_id']]);
                    $profileId = $stmt->fetchColumn();
                    if (!$profileId) {
                        $stmt = $pdo->prepare('INSERT INTO performer_profiles (user_id) VALUES (:uid)');
                        $stmt->execute(['uid' => $report['user_id']]);
                        $profileId = (int) $pdo->lastInsertId();
                    }
                    $stmt = $pdo->prepare(
                        "UPDATE performer_profiles SET probation_status = 'Probation',
                         probation_reason = :reason,
                         probation_started_at = CASE
                           WHEN probation_status = 'Probation' AND probation_started_at IS NOT NULL THEN probation_started_at
                           ELSE NOW()
                         END,
                         probation_clearance_reference = NULL, probation_clearance_note = NULL,
                         probation_cleared_by = NULL, probation_cleared_at = NULL
                         WHERE profile_id = :profile_id"
                    );
                    $stmt->execute([
                        'reason' => "Verified failing grade for {$report['term']} term, AY {$report['academic_year']} ({$report['semester']} sem).",
                        'profile_id' => $profileId,
                    ]);
                    $probationApplied = true;
                }

                if ($ownsTransaction) {
                    $pdo->commit();
                }
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            return response()->json([
                'success' => true,
                'verificationStatus' => $decision,
                'probationApplied' => $probationApplied,
            ]);
        }

        if ($action === 'record_accommodation') {
            $studentUserId = (int) ($input['student_user_id'] ?? 0);
            $eventId = (int) ($input['event_id'] ?? 0) ?: null;
            $communicationReference = trim((string) ($input['communication_reference'] ?? ''));
            $noticeDate = trim((string) ($input['notice_date'] ?? ''));
            $competitionDate = trim((string) ($input['competition_date'] ?? ''));
            $vcaaReference = trim((string) ($input['vcaa_reference'] ?? ''));
            $chancellorReference = trim((string) ($input['chancellor_reference'] ?? ''));
            $deanReference = trim((string) ($input['dean_transmittal_reference'] ?? ''));
            $catchupPlan = trim((string) ($input['catchup_plan'] ?? ''));

            if ($studentUserId <= 0 || !strtotime($noticeDate) || !strtotime($competitionDate)
                || $communicationReference === '' || $catchupPlan === '') {
                return response()->json(['error' => 'Student, dates, the OCA notice reference, and the catch-up plan are required.'], 422);
            }
            $leadDays = (int) floor((strtotime($competitionDate) - strtotime($noticeDate)) / 86400);
            if ($leadDays < 5) {
                return response()->json(['error' => 'The official college notice must be recorded at least five days before the competition.'], 422);
            }
            $student = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id=:id AND role='student'");
            $student->execute(['id' => $studentUserId]);
            if (!(int) $student->fetchColumn()) return response()->json(['error' => 'Student not found.'], 404);
            if ($eventId !== null) {
                $event = $pdo->prepare('SELECT COUNT(*) FROM events WHERE event_id=:id');
                $event->execute(['id' => $eventId]);
                if (!(int) $event->fetchColumn()) return response()->json(['error' => 'Event not found.'], 404);
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO academic_accommodations (student_user_id,event_id,communication_reference,notice_date,competition_date,vcaa_reference,chancellor_reference,dean_transmittal_reference,excuse_status,catchup_plan,recorded_by) VALUES (:student,:event,:communication,:notice_date,:competition_date,:vcaa,:chancellor,:dean,:status,:catchup,:recorded_by)');
                $stmt->execute(['student' => $studentUserId, 'event' => $eventId, 'communication' => $communicationReference, 'notice_date' => date('Y-m-d', strtotime($noticeDate)), 'competition_date' => date('Y-m-d', strtotime($competitionDate)), 'vcaa' => $vcaaReference ?: null, 'chancellor' => $chancellorReference, 'dean' => $deanReference, 'status' => 'For Transmittal', 'catchup' => $catchupPlan, 'recorded_by' => $admin['user_id']]);
            } catch (\PDOException $e) {
                if ((string) $e->getCode() === '23000') return response()->json(['error' => 'That student/competition notice is already recorded.'], 409);
                throw $e;
            }
            return response()->json(['success' => true, 'accommodation_id' => (int) $pdo->lastInsertId()]);
        }

        if ($action === 'advance_accommodation') {
            $id = (int) ($input['accommodation_id'] ?? 0);
            $nextStatus = trim((string) ($input['next_status'] ?? ''));
            $acknowledgementReference = trim((string) ($input['acknowledgement_reference'] ?? ''));
            $completionNote = trim((string) ($input['completion_note'] ?? ''));
            if ($id <= 0) return response()->json(['error' => 'Invalid accommodation record.'], 400);

            $stmt = $pdo->prepare('SELECT * FROM academic_accommodations WHERE accommodation_id = :id');
            $stmt->execute(['id' => $id]);
            $record = $stmt->fetch();
            if (!$record) return response()->json(['error' => 'Accommodation record not found.'], 404);

            $transitions = [
                'For Transmittal' => 'Transmitted',
                'Transmitted' => 'Acknowledged',
                'Acknowledged' => 'Completed',
            ];
            $expected = $transitions[$record['excuse_status']] ?? null;
            if ($expected === null || $nextStatus !== $expected) {
                return response()->json(['error' => 'Only the next documented workflow stage is permitted.'], 409);
            }
            if ($nextStatus === 'Acknowledged' && $acknowledgementReference === '') {
                return response()->json(['error' => 'College acknowledgement reference is required.'], 422);
            }
            if ($nextStatus === 'Completed' && $completionNote === '') {
                return response()->json(['error' => 'Completion and catch-up evidence is required.'], 422);
            }

            $stmt = $pdo->prepare(
                'UPDATE academic_accommodations SET excuse_status = :status,
                 acknowledgement_reference = COALESCE(:acknowledgement, acknowledgement_reference),
                 completion_note = COALESCE(:completion_note, completion_note),
                 completed_at = CASE WHEN :completed_status = \'Completed\' THEN NOW() ELSE completed_at END
                 WHERE accommodation_id = :id'
            );
            $stmt->execute([
                'status' => $nextStatus,
                'completed_status' => $nextStatus,
                'acknowledgement' => $acknowledgementReference !== '' ? $acknowledgementReference : null,
                'completion_note' => $completionNote !== '' ? $completionNote : null,
                'id' => $id,
            ]);
            return response()->json(['success' => true, 'status' => $nextStatus]);
        }

        if ($action === 'assign_mentor') {
            $studentUserId = (int) ($input['student_user_id'] ?? 0);
            $mentorName = trim((string) ($input['mentor_name'] ?? ''));
            $reason = trim((string) ($input['reason'] ?? ''));
            $ocaTransmittal = trim((string) ($input['oca_transmittal_reference'] ?? ''));
            $deanAssignment = trim((string) ($input['dean_assignment_reference'] ?? ''));
            $supportPlan = trim((string) ($input['support_plan'] ?? ''));
            $targetDate = trim((string) ($input['target_completion_date'] ?? ''));
            $allowedReasons = ['Voluntary Request', 'Failing Grade', 'Appeal Admission Recruit'];

            if ($studentUserId <= 0 || $mentorName === '' || !in_array($reason, $allowedReasons, true)
                || $ocaTransmittal === '' || $supportPlan === '' || !strtotime($targetDate)) {
                return response()->json(['error' => 'Student, reason, OCA assignment reference, support plan, mentor, and target date are required.'], 422);
            }
            $stmt = $pdo->prepare(
                "SELECT u.user_id, COALESCE(p.probation_status, 'None') probation_status
                 FROM users u LEFT JOIN performer_profiles p ON p.user_id = u.user_id
                 WHERE u.user_id = :id AND u.role = 'student'"
            );
            $stmt->execute(['id' => $studentUserId]);
            $student = $stmt->fetch();
            if (!$student) {
                return response()->json(['error' => 'Student not found.'], 404);
            }
            if ($reason === 'Failing Grade' && $student['probation_status'] !== 'Probation') {
                return response()->json(['error' => 'Failing-grade mentorship requires an active academic probation record.'], 422);
            }
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM student_mentorships WHERE student_user_id = :uid AND status = 'Active'");
            $stmt->execute(['uid' => $studentUserId]);
            if ((int) $stmt->fetchColumn() > 0) {
                return response()->json(['error' => 'This Student Artist already has an active mentorship. Complete the current record before adding another.'], 409);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO student_mentorships
                    (student_user_id, mentor_name, reason, oca_transmittal_reference, dean_assignment_reference,
                     support_plan, target_completion_date, assigned_by)
                 VALUES (:uid, :mentor, :reason, :oca, :dean, :support_plan, :target_date, :assigned_by)'
            );
            $stmt->execute([
                'uid' => $studentUserId, 'mentor' => $mentorName, 'reason' => $reason,
                'oca' => $ocaTransmittal, 'dean' => $deanAssignment ?: null, 'support_plan' => $supportPlan,
                'target_date' => date('Y-m-d', strtotime($targetDate)), 'assigned_by' => $admin['user_id'],
            ]);
            return response()->json(['success' => true, 'mentorship_id' => (int) $pdo->lastInsertId()]);
        }

        if ($action === 'complete_mentorship') {
            $id = (int) ($input['mentorship_id'] ?? 0);
            $completionEvidence = trim((string) ($input['completion_evidence'] ?? ''));
            if ($id <= 0 || $completionEvidence === '') {
                return response()->json(['error' => 'Completion evidence is required.'], 422);
            }
            $stmt = $pdo->prepare(
                "UPDATE student_mentorships m
                 LEFT JOIN performer_profiles p ON p.user_id = m.student_user_id
                 SET m.status = 'Completed', m.completion_evidence = :evidence,
                     m.completed_by = :completed_by, m.completed_at = NOW()
                 WHERE m.mentorship_id = :id AND m.status = 'Active'
                   AND (m.reason <> 'Failing Grade' OR COALESCE(p.probation_status, 'None') <> 'Probation')"
            );
            $stmt->execute(['evidence' => $completionEvidence, 'completed_by' => $admin['user_id'], 'id' => $id]);
            if ($stmt->rowCount() === 0) {
                $stmt = $pdo->prepare(
                    "SELECT 1 FROM student_mentorships m JOIN performer_profiles p ON p.user_id = m.student_user_id
                     WHERE m.mentorship_id = :id AND m.status = 'Active'
                       AND m.reason = 'Failing Grade' AND p.probation_status = 'Probation'"
                );
                $stmt->execute(['id' => $id]);
                if ($stmt->fetchColumn()) {
                    return response()->json(['error' => 'Clear academic probation to complete this mentorship.'], 422);
                }
                return response()->json(['error' => 'Active mentorship not found.'], 404);
            }
            return response()->json(['success' => true]);
        }

        if ($action === 'clear_probation') {
            $studentUserId = (int) ($input['student_user_id'] ?? 0);
            $clearanceReference = trim((string) ($input['clearance_reference'] ?? ''));
            $clearanceNote = trim((string) ($input['clearance_note'] ?? ''));
            if ($studentUserId <= 0 || $clearanceReference === '' || $clearanceNote === '') {
                return response()->json(['error' => 'Passing-grade reference and verification note are required.'], 422);
            }
            $stmt = $pdo->prepare(
                "SELECT profile_id, probation_started_at FROM performer_profiles
                 WHERE user_id = :uid AND probation_status = 'Probation'"
            );
            $stmt->execute(['uid' => $studentUserId]);
            $profile = $stmt->fetch();
            if (!$profile) return response()->json(['error' => 'Active probation record not found.'], 404);

            $stmt = $pdo->prepare(
                "SELECT report_id FROM academic_monitoring_reports
                 WHERE user_id = :uid AND has_failing_grade = 0 AND grade_document_path IS NOT NULL
                   AND verification_status = 'Verified'
                   AND submitted_at >= :started_at
                 ORDER BY submitted_at DESC LIMIT 1"
            );
            $stmt->execute(['uid' => $studentUserId, 'started_at' => $profile['probation_started_at']]);
            $passingReportId = $stmt->fetchColumn();
            if (!$passingReportId) {
                return response()->json(['error' => 'No passing-grade evidence submitted after probation began.'], 422);
            }
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM student_mentorships
                 WHERE student_user_id = :uid AND status = 'Active' AND reason = 'Failing Grade'"
            );
            $stmt->execute(['uid' => $studentUserId]);
            if ((int) $stmt->fetchColumn() === 0) {
                return response()->json(['error' => 'An active failing-grade mentorship is required throughout probation before clearance.'], 422);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) {
                $pdo->beginTransaction();
            }
            try {
                $stmt = $pdo->prepare(
                    "UPDATE performer_profiles SET probation_status = 'None',
                     probation_clearance_reference = :reference, probation_clearance_note = :note,
                     probation_cleared_by = :cleared_by, probation_cleared_at = NOW()
                     WHERE profile_id = :profile_id"
                );
                $stmt->execute([
                    'reference' => $clearanceReference, 'note' => $clearanceNote,
                    'cleared_by' => $admin['user_id'], 'profile_id' => $profile['profile_id'],
                ]);
                $stmt = $pdo->prepare(
                    "UPDATE student_mentorships SET status = 'Completed',
                     completion_evidence = :evidence, completed_by = :completed_by, completed_at = NOW()
                     WHERE student_user_id = :uid AND status = 'Active' AND reason = 'Failing Grade'"
                );
                $stmt->execute([
                    'evidence' => 'Probation clearance: ' . $clearanceReference . ' — ' . $clearanceNote,
                    'completed_by' => $admin['user_id'], 'uid' => $studentUserId,
                ]);
                if ($ownsTransaction) {
                    $pdo->commit();
                }
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** System Settings tab — persists to the real `settings` table + this admin's own users row, replacing the old client-only localStorage stub. */
    public function settings(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $validator = Validator::make($input, [
            'systemName' => 'required|string|max:255',
            'institution' => 'required|string|max:255',
            'office' => 'nullable|string|max:255',
            'academicYear' => 'nullable|string|max:30',
            'adminName' => 'required|string|max:201',
            'email' => 'required|string|email|max:150',
        ], [
            'required' => 'Please fill in all required fields.',
            'email.email' => 'Please enter a valid email address.',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }

        $admin = current_user();
        $pdo = getDB();
        $email = trim($input['email']);
        // The first word and the remaining name are stored in separate varchar(100) columns.
        $parts = preg_split('/\s+/u', trim($input['adminName']), 2);
        $firstName = $parts[0];
        $lastName = $parts[1] ?? '';
        if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
            return response()->json(['error' => 'First name and remaining name must each be at most 100 characters.'], 422);
        }
        // Older dashboard clients do not send service-target fields. Preserve the
        // current values for those clients instead of rejecting an otherwise valid save.
        $slaPendingDays = filter_var($input['slaPendingDays'] ?? get_setting($pdo, 'application_sla_pending_days', '2'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 90]]);
        $slaUnderReviewDays = filter_var($input['slaUnderReviewDays'] ?? get_setting($pdo, 'application_sla_under_review_days', '3'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 90]]);
        $slaEvaluationDays = filter_var($input['slaEvaluationDays'] ?? get_setting($pdo, 'application_sla_evaluation_days', '5'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 90]]);

        $duplicate = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:email) AND user_id <> :id');
        $duplicate->execute(['email' => $email, 'id' => $admin['user_id']]);
        if ((int) $duplicate->fetchColumn() > 0) {
            return response()->json(['error' => 'That email address is already used by another account.'], 422);
        }
        if ($slaPendingDays === false || $slaUnderReviewDays === false || $slaEvaluationDays === false) {
            return response()->json(['error' => 'Application service targets must be whole days from 1 to 90.'], 422);
        }

        $settings = [
            'system_name' => trim($input['systemName']),
            'institution' => trim($input['institution']),
            'office' => trim($input['office'] ?? ''),
            'academic_year' => trim($input['academicYear'] ?? ''),
            'application_sla_pending_days' => (string) $slaPendingDays,
            'application_sla_under_review_days' => (string) $slaUnderReviewDays,
            'application_sla_evaluation_days' => (string) $slaEvaluationDays,
        ];
        $profile = ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email];
        try {
            DB::transaction(function () use ($pdo, $settings, $admin, $profile): void {
                foreach ($settings as $key => $value) {
                    set_setting($pdo, $key, $value);
                }
                DB::table('users')->where('user_id', $admin['user_id'])->update($profile);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['error' => 'That email address is already used by another account.'], 422);
        }

        session(['user' => array_replace($admin, $profile)]);

        return response()->json(['success' => true]);
    }

    /** Evidence-backed inputs for QEO objectives that ARTEMIS cannot derive from workflow rows. */
    public function qeoMeasurements(Request $request)
    {
        if (!qeo_evidence_verification_available()) {
            return response()->json(['error' => 'Apply the QEO evidence verification migration to record evidence.'], 503);
        }

        $validator = Validator::make($request->all(), [
            'objective_number' => 'required|integer|in:9,10,11,12,13',
            'measurement_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Manila')->toDateString(),
            'numerator' => 'required|integer|min:0|max:4294967295',
            'denominator' => 'nullable|integer|min:1|max:4294967295',
            'evidence_reference' => 'required|string|max:150',
            'notes' => 'nullable|string|max:4000',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }
        $input = $validator->validated();
        $objective = (int) $input['objective_number'];
        $measurementDate = $input['measurement_date'];
        $numerator = (int) $input['numerator'];
        $denominator = isset($input['denominator']) ? (int) $input['denominator'] : null;
        $reference = trim($input['evidence_reference']);
        $notes = trim($input['notes'] ?? '');

        if ($objective <= 11 && ($denominator === null || $numerator > $denominator)) {
            return response()->json(['error' => 'Objectives 9-11 require a denominator at least as large as the numerator.'], 422);
        }
        if ($objective >= 12 && $denominator !== null) {
            return response()->json(['error' => 'Objectives 12-13 record an incident count and do not use a denominator.'], 422);
        }
        if ($objective >= 12 && $numerator === 0 && $measurementDate !== date('Y-m-t', strtotime($measurementDate))) {
            return response()->json(['error' => 'Use the last day of the month when confirming zero incidents.'], 422);
        }

        $pdo = getDB();
        $admin = current_user();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO qeo_measurements (objective_number,measurement_date,numerator,denominator,evidence_reference,notes,recorded_by)
                 VALUES (:objective,:measurement_date,:numerator,:denominator,:reference,:notes,:recorded_by)'
            );
            $stmt->execute([
                'objective' => $objective,
                'measurement_date' => $measurementDate,
                'numerator' => $numerator,
                'denominator' => $denominator,
                'reference' => $reference,
                'notes' => $notes !== '' ? $notes : null,
                'recorded_by' => $admin['user_id'],
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json(['error' => 'That objective/date/evidence reference is already recorded.'], 409);
            }
            throw $e;
        }

        return response()->json(['success' => true, 'measurement_id' => (int) $pdo->lastInsertId(), 'verification_status' => 'Pending']);
    }

    public function verifyQeoMeasurement(int $measurementId)
    {
        if (!qeo_evidence_verification_available()) {
            return response()->json(['error' => 'Apply the QEO evidence verification migration to verify evidence.'], 503);
        }

        $measurement = DB::table('qeo_measurements')->where('measurement_id', $measurementId);
        $updated = (clone $measurement)->where('verification_status', 'Pending')->update([
            'verification_status' => 'Verified',
            'verified_by' => current_user()['user_id'],
            'verified_at' => now(),
        ]);
        if (!$updated) {
            return $measurement->exists()
                ? response()->json(['error' => 'Only evidence pending verification can be verified.'], 409)
                : response()->json(['error' => 'QEO evidence record not found.'], 404);
        }

        return response()->json(['success' => true, 'measurement_id' => $measurementId, 'verification_status' => 'Verified']);
    }

    /**
     * Property Custodian's inventory (Art. III Sec. 6.C.a-b) — the record of
     * every culture-and-arts equipment/material item: acquisition, condition,
     * and current custodian/location. New in this system; Article VII had no
     * prior implementation. Same save (upsert on equipment_id) / delete shape
     * as partnerships() above.
     */
    public function equipmentItems(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $validation = Validator::make($input, [
                'item_name' => 'required|string|max:200',
                'property_number' => 'required|string|max:100',
                'custodian_name' => 'nullable|string|max:150',
                'location' => 'nullable|string|max:150',
                'acquisition_cost' => 'nullable|numeric|min:0|max:99999999.99',
            ], [], ['property_number' => 'property / inventory number']);
            if ($validation->fails()) {
                return response()->json(['error' => $validation->errors()->first()], 422);
            }

            $id = (int) ($input['equipment_id'] ?? 0);
            $itemName = trim($input['item_name'] ?? '');
            $propertyNumber = trim($input['property_number'] ?? '');
            $category = trim($input['category'] ?? '');
            $campus = trim($input['campus'] ?? '') ?: 'ARASOF-Nasugbu';
            $condition = $input['condition_status'] ?? 'Good';
            $custodianName = trim($input['custodian_name'] ?? '');
            $location = trim($input['location'] ?? '');
            $acquisitionDateRaw = trim($input['acquisition_date'] ?? '');
            $acquisitionCost = ($input['acquisition_cost'] ?? '') !== '' ? filter_var($input['acquisition_cost'], FILTER_VALIDATE_FLOAT) : null;
            $sourceRequestId = (int) ($input['source_request_id'] ?? 0) ?: null;
            $notes = trim($input['notes'] ?? '');

            if ($itemName === '' || $propertyNumber === '' || !in_array($category, ARTEMIS_EQUIPMENT_CATEGORIES, true) || !in_array($campus, ARTEMIS_CAMPUSES, true) || !in_array($condition, ARTEMIS_EQUIPMENT_CONDITIONS, true)) {
                return response()->json(['error' => 'Provide the item name, property number, valid category, campus, and condition.'], 422);
            }
            if ($acquisitionCost === false || ($acquisitionCost !== null && $acquisitionCost < 0)) {
                return response()->json(['error' => 'Acquisition cost must be zero or a positive amount.'], 422);
            }
            $acquisitionDate = $acquisitionDateRaw !== '' && strtotime($acquisitionDateRaw) ? date('Y-m-d', strtotime($acquisitionDateRaw)) : null;
            if ($acquisitionDateRaw !== '' && ($acquisitionDate === null || $acquisitionDate > date('Y-m-d'))) {
                return response()->json(['error' => 'Acquisition date must be a valid date that is not in the future.'], 422);
            }

            if ($sourceRequestId !== null) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM procurement_requests WHERE request_id=:id AND status='Delivered'");
                $stmt->execute(['id' => $sourceRequestId]);
                if (!(int) $stmt->fetchColumn()) {
                    return response()->json(['error' => 'The source procurement request must exist and be Delivered.'], 422);
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT condition_status FROM equipment_items WHERE equipment_id=:id');
                $stmt->execute(['id' => $id]);
                $currentCondition = $stmt->fetchColumn();
                if ($currentCondition === false) return response()->json(['error' => 'Equipment item not found.'], 404);
                if ($condition !== $currentCondition) {
                    return response()->json(['error' => 'Record condition changes through Maintenance or an RLSDDP incident so the audit history is preserved.'], 409);
                }
            }

            $params = [
                'item_name' => $itemName, 'property_number' => $propertyNumber, 'category' => $category, 'campus' => $campus,
                'condition_status' => $condition, 'custodian_name' => $custodianName !== '' ? $custodianName : null,
                'location' => $location !== '' ? $location : null, 'acquisition_date' => $acquisitionDate,
                'acquisition_cost' => $acquisitionCost === null ? null : round((float) $acquisitionCost, 2),
                'source_request_id' => $sourceRequestId, 'notes' => $notes !== '' ? $notes : null,
            ];

            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE equipment_items SET item_name=:item_name, property_number=:property_number, category=:category, campus=:campus,
                         condition_status=:condition_status, custodian_name=:custodian_name, location=:location,
                         acquisition_date=:acquisition_date, acquisition_cost=:acquisition_cost, source_request_id=:source_request_id, notes=:notes
                         WHERE equipment_id=:id'
                    );
                    $stmt->execute($params + ['id' => $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO equipment_items (item_name,property_number,category,campus,condition_status,custodian_name,location,acquisition_date,acquisition_cost,source_request_id,notes,created_by)
                         VALUES (:item_name,:property_number,:category,:campus,:condition_status,:custodian_name,:location,:acquisition_date,:acquisition_cost,:source_request_id,:notes,:created_by)'
                    );
                    $stmt->execute($params + ['created_by' => $admin['user_id']]);
                    $id = (int) $pdo->lastInsertId();
                }
            } catch (\PDOException $e) {
                if ((string) $e->getCode() === '23000') return response()->json(['error' => 'That property number is already assigned to another inventory item.'], 409);
                throw $e;
            }

            return response()->json(['success' => true, 'equipment_id' => $id]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['equipment_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            $stmt = $pdo->prepare(
                'SELECT source_request_id,
                    (SELECT COUNT(*) FROM equipment_maintenance_records WHERE equipment_id=:maintenance_id) maintenance_count,
                    (SELECT COUNT(*) FROM equipment_loans WHERE equipment_id=:loan_id) loan_count,
                    (SELECT COUNT(*) FROM resource_share_requests WHERE equipment_id=:share_id) share_count,
                    (SELECT COUNT(*) FROM equipment_loss_reports WHERE equipment_id=:loss_id) loss_count
                 FROM equipment_items WHERE equipment_id=:item_id'
            );
            $stmt->execute(['maintenance_id' => $id, 'loan_id' => $id, 'share_id' => $id, 'loss_id' => $id, 'item_id' => $id]);
            $history = $stmt->fetch();
            if (!$history) return response()->json(['error' => 'Equipment item not found.'], 404);
            if ($history['source_request_id'] || (int) $history['maintenance_count'] || (int) $history['loan_count'] || (int) $history['share_count'] || (int) $history['loss_count']) {
                return response()->json(['error' => 'This asset has procurement or operational history and must be retained for audit.'], 409);
            }
            $stmt = $pdo->prepare('DELETE FROM equipment_items WHERE equipment_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /** Article III Sec. 6.C: auditable condition and maintenance history per item. */
    public function equipmentMaintenance(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $equipmentId = (int) ($input['equipment_id'] ?? 0);
        $date = trim((string) ($input['maintenance_date'] ?? ''));
        $type = trim((string) ($input['maintenance_type'] ?? ''));
        $before = trim((string) ($input['condition_before'] ?? ''));
        $after = trim((string) ($input['condition_after'] ?? ''));
        $provider = trim((string) ($input['service_provider'] ?? ''));
        $reference = trim((string) ($input['reference'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $cost = ($input['cost'] ?? '') === '' ? null : filter_var($input['cost'], FILTER_VALIDATE_FLOAT);
        $types = ['Inspection','Preventive Maintenance','Repair','Calibration','Cleaning','Other'];

        $normalizedDate = strtotime($date) ? date('Y-m-d', strtotime($date)) : null;
        if ($equipmentId <= 0 || $normalizedDate === null || $normalizedDate > date('Y-m-d') || !in_array($type, $types, true) || !in_array($before, ARTEMIS_EQUIPMENT_CONDITIONS, true) || !in_array($after, ARTEMIS_EQUIPMENT_CONDITIONS, true) || $after === 'Lost' || $reference === '' || $cost === false || ($cost !== null && $cost < 0)) {
            return response()->json(['error' => 'Select an item and provide valid maintenance details, conditions, date, and reference.'], 422);
        }

        $pdo = getDB();
        $admin = current_user();
        $stmt = $pdo->prepare('SELECT condition_status FROM equipment_items WHERE equipment_id=:id');
        $stmt->execute(['id' => $equipmentId]);
        $currentCondition = $stmt->fetchColumn();
        if ($currentCondition === false) return response()->json(['error' => 'Equipment item not found.'], 404);
        if ($currentCondition !== $before) return response()->json(['error' => 'The recorded condition has changed. Refresh the page before logging maintenance.'], 409);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM resource_share_requests WHERE equipment_id=:id AND status='In Transit'");
        $stmt->execute(['id' => $equipmentId]);
        if ((int) $stmt->fetchColumn()) return response()->json(['error' => 'Maintenance cannot be recorded while the item is in transit.'], 409);

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO equipment_maintenance_records (equipment_id,maintenance_date,maintenance_type,condition_before,condition_after,service_provider,cost,reference,notes,recorded_by) VALUES (:equipment,:date,:type,:before,:after,:provider,:cost,:reference,:notes,:recorded_by)');
            $stmt->execute(['equipment' => $equipmentId, 'date' => $normalizedDate, 'type' => $type, 'before' => $before, 'after' => $after, 'provider' => $provider !== '' ? $provider : null, 'cost' => $cost, 'reference' => $reference, 'notes' => $notes !== '' ? $notes : null, 'recorded_by' => $admin['user_id']]);
            $maintenanceId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('UPDATE equipment_items SET condition_status=:condition WHERE equipment_id=:id');
            $stmt->execute(['condition' => $after, 'id' => $equipmentId]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\PDOException $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            if ((string) $e->getCode() === '23000') return response()->json(['error' => 'That maintenance reference is already recorded for this item and date.'], 409);
            throw $e;
        }
        return response()->json(['success' => true, 'maintenance_id' => $maintenanceId, 'condition' => $after]);
    }

    /**
     * PPMP -> Purchase Request -> Approved -> Delivered pipeline (Art. VII
     * Sec. 20-A). Feeds QEO Objective 4 (equipment/materials acquisition,
     * BatStateU-QEO-OCA-03) via app/Support/qeo_kpi.php once requests exist.
     * `decided_at`/`approved_by` are stamped the first time a request reaches
     * a final status (Approved/Delivered/Cancelled) and cleared if it's ever
     * moved back to an in-progress status.
     */
    public function procurementRequests(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $id = (int) ($input['request_id'] ?? 0);
            $itemName = trim($input['item_name'] ?? '');
            $category = trim($input['category'] ?? '');
            $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
            $estimatedCost = ($input['estimated_cost'] ?? '') !== '' ? filter_var($input['estimated_cost'], FILTER_VALIDATE_FLOAT) : null;
            $ppmpReference = trim($input['ppmp_reference'] ?? '');
            $prReference = trim($input['pr_reference'] ?? '');
            $approvalReference = trim($input['approval_reference'] ?? '');
            $deliveryReference = trim($input['delivery_reference'] ?? '');
            $justification = trim($input['justification'] ?? '');
            $status = $input['status'] ?? 'Draft';
            $notes = trim($input['notes'] ?? '');

            if ($itemName === '' || $justification === '' || !in_array($category, ARTEMIS_EQUIPMENT_CATEGORIES, true) || !in_array($status, ARTEMIS_PROCUREMENT_STATUSES, true) || $quantity === false || $quantity < 1 || $estimatedCost === false || ($estimatedCost !== null && $estimatedCost < 0)) {
                return response()->json(['error' => 'Provide the item, category, quantity, valid cost, and needs-assessment justification.'], 422);
            }

            $existing = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM procurement_requests WHERE request_id=:id');
                $stmt->execute(['id' => $id]);
                $existing = $stmt->fetch();
                if (!$existing) return response()->json(['error' => 'Procurement request not found.'], 404);
                if (!equipment_workflow_transition_allowed(ARTEMIS_PROCUREMENT_TRANSITIONS, $existing['status'], $status)) {
                    return response()->json(['error' => 'Invalid procurement transition. Follow Draft → PPMP Submitted → PR Prepared → Approved → Delivered.'], 409);
                }
            } elseif ($status !== 'Draft') {
                return response()->json(['error' => 'A new procurement request must begin as Draft.'], 409);
            }

            $stageIndex = array_search($status, ARTEMIS_PROCUREMENT_STATUSES, true);
            if ($status !== 'Cancelled' && $stageIndex >= array_search('PPMP Submitted', ARTEMIS_PROCUREMENT_STATUSES, true) && $ppmpReference === '') {
                return response()->json(['error' => 'A PPMP reference is required before submission.'], 422);
            }
            if ($status !== 'Cancelled' && $stageIndex >= array_search('PR Prepared', ARTEMIS_PROCUREMENT_STATUSES, true) && $prReference === '') {
                return response()->json(['error' => 'A Purchase Request reference is required at the PR Prepared stage.'], 422);
            }
            if ($status !== 'Cancelled' && $stageIndex >= array_search('Approved', ARTEMIS_PROCUREMENT_STATUSES, true) && $approvalReference === '') {
                return response()->json(['error' => 'The OCA decision reference is required before approval.'], 422);
            }
            if ($status === 'Delivered' && $deliveryReference === '') {
                return response()->json(['error' => 'A delivery or acceptance reference is required before marking this request Delivered.'], 422);
            }

            $isDecision = in_array($status, ['Approved', 'Delivered', 'Cancelled'], true);
            $isApproved = in_array($status, ['Approved', 'Delivered'], true);
            $existingDecidedAt = null;
            if ($existing) $existingDecidedAt = $existing['decided_at'] ?: null;
            $decidedAt = $isDecision ? ($existingDecidedAt ?? date('Y-m-d H:i:s')) : null;
            $approvedBy = $isApproved ? ($existing['approved_by'] ?? $admin['user_id']) : null;

            $params = [
                'item_name' => $itemName, 'category' => $category, 'quantity' => $quantity,
                'estimated_cost' => $estimatedCost === null ? null : round((float) $estimatedCost, 2), 'ppmp_reference' => $ppmpReference !== '' ? $ppmpReference : null,
                'pr_reference' => $prReference !== '' ? $prReference : null, 'approval_reference' => $approvalReference !== '' ? $approvalReference : null,
                'delivery_reference' => $deliveryReference !== '' ? $deliveryReference : null,
                'justification' => $justification !== '' ? $justification : null, 'status' => $status,
                'notes' => $notes !== '' ? $notes : null, 'decided_at' => $decidedAt, 'approved_by' => $approvedBy,
            ];

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE procurement_requests SET item_name=:item_name, category=:category, quantity=:quantity,
                     estimated_cost=:estimated_cost, ppmp_reference=:ppmp_reference, pr_reference=:pr_reference,
                     approval_reference=:approval_reference, delivery_reference=:delivery_reference, justification=:justification,
                     status = :status, notes = :notes, decided_at = :decided_at, approved_by = :approved_by
                     WHERE request_id = :id'
                );
                $stmt->execute($params + ['id' => $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO procurement_requests (item_name,category,quantity,estimated_cost,ppmp_reference,pr_reference,approval_reference,delivery_reference,justification,status,notes,decided_at,approved_by,requested_by)
                     VALUES (:item_name,:category,:quantity,:estimated_cost,:ppmp_reference,:pr_reference,:approval_reference,:delivery_reference,:justification,:status,:notes,:decided_at,:approved_by,:requested_by)'
                );
                $stmt->execute($params + ['requested_by' => $admin['user_id']]);
                $id = (int) $pdo->lastInsertId();
            }

            return response()->json(['success' => true, 'request_id' => $id]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['request_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            $stmt = $pdo->prepare('SELECT status FROM procurement_requests WHERE request_id=:id');
            $stmt->execute(['id' => $id]);
            $status = $stmt->fetchColumn();
            if ($status === false) return response()->json(['error' => 'Procurement request not found.'], 404);
            if ($status !== 'Draft') return response()->json(['error' => 'Only an unsubmitted Draft may be deleted; progress records must remain auditable.'], 409);
            $stmt = $pdo->prepare('DELETE FROM procurement_requests WHERE request_id = :id');
            $stmt->execute(['id' => $id]);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /**
     * Cross-campus resource sharing (Art. VII Sec. 20-C) — "a centralized
     * tracking system... to monitor the inventory, movement, and condition
     * of shared resources" between constituent campuses. When a loan comes
     * back (status -> Returned) with a condition_on_return recorded, that
     * condition is written back onto the equipment_items row so the
     * inventory reflects the item's real state post-loan without a second
     * manual edit.
     */
    public function resourceShareRequests(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $id = (int) ($input['share_id'] ?? 0);
            $equipmentId = (int) ($input['equipment_id'] ?? 0);
            $fromCampus = trim($input['from_campus'] ?? '') ?: 'ARASOF-Nasugbu';
            $toCampus = trim($input['to_campus'] ?? '');
            $purpose = trim($input['purpose'] ?? '');
            $requestReference = trim($input['request_reference'] ?? '');
            $startDateRaw = trim($input['requested_start_date'] ?? '');
            $endDateRaw = trim($input['requested_end_date'] ?? '');
            $status = $input['status'] ?? 'Requested';
            $conditionOnRelease = $input['condition_on_release'] ?? '';
            $conditionOnReturn = $input['condition_on_return'] ?? '';
            $notes = trim($input['notes'] ?? '');

            if ($equipmentId <= 0 || $purpose === '' || $requestReference === '' || !in_array($fromCampus, ARTEMIS_CAMPUSES, true) || !in_array($toCampus, ARTEMIS_CAMPUSES, true) || $fromCampus === $toCampus || !in_array($status, ARTEMIS_SHARE_STATUSES, true)) {
                return response()->json(['error' => 'Select an item, different valid campuses, purpose, written-request reference, and status.'], 422);
            }
            if ($conditionOnRelease !== '' && !in_array($conditionOnRelease, ARTEMIS_EQUIPMENT_CONDITIONS, true)) return response()->json(['error' => 'Invalid release condition.'], 422);
            if ($conditionOnReturn !== '' && !in_array($conditionOnReturn, ARTEMIS_EQUIPMENT_CONDITIONS, true)) {
                return response()->json(['error' => 'Invalid condition on return.'], 422);
            }
            $startDate = $startDateRaw !== '' && strtotime($startDateRaw) ? date('Y-m-d', strtotime($startDateRaw)) : null;
            $endDate = $endDateRaw !== '' && strtotime($endDateRaw) ? date('Y-m-d', strtotime($endDateRaw)) : null;
            if ($startDate === null || $endDate === null || $endDate < $startDate) return response()->json(['error' => 'Provide a valid start and end date; the return date cannot precede release.'], 422);
            $conditionOnRelease = $conditionOnRelease !== '' ? $conditionOnRelease : null;
            $conditionOnReturn = $conditionOnReturn !== '' ? $conditionOnReturn : null;

            $stmt = $pdo->prepare('SELECT condition_status FROM equipment_items WHERE equipment_id=:id');
            $stmt->execute(['id' => $equipmentId]);
            $itemCondition = $stmt->fetchColumn();
            if ($itemCondition === false) return response()->json(['error' => 'Equipment item not found.'], 404);

            $existing = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM resource_share_requests WHERE share_id=:id');
                $stmt->execute(['id' => $id]);
                $existing = $stmt->fetch();
                if (!$existing) return response()->json(['error' => 'Resource-sharing request not found.'], 404);
                if (!equipment_workflow_transition_allowed(ARTEMIS_SHARE_TRANSITIONS, $existing['status'], $status)) {
                    return response()->json(['error' => 'Invalid sharing transition. Follow Requested → Approved → In Transit → Returned, or decline before dispatch.'], 409);
                }
                if ((int) $existing['equipment_id'] !== $equipmentId && $existing['status'] !== 'Requested') {
                    return response()->json(['error' => 'The item cannot be replaced after the sharing request has been approved.'], 409);
                }
            } elseif ($status !== 'Requested') {
                return response()->json(['error' => 'A new sharing record must begin as Requested.'], 409);
            }

            $reservesItem = in_array($status, ['Approved', 'In Transit'], true);
            if ($reservesItem) {
                if ($conditionOnRelease !== 'Good') {
                    return response()->json(['error' => 'Only equipment verified as Good may be approved or dispatched for sharing.'], 422);
                }
            }
            if ($status === 'Declined' && $notes === '') return response()->json(['error' => 'Record the reason before declining a sharing request.'], 422);
            if ($status === 'Returned' && $conditionOnReturn === null) return response()->json(['error' => 'Record the inspected condition before closing the request as Returned.'], 422);

            $isReturned = $status === 'Returned';
            $existingReturnedAt = $existing['returned_at'] ?? null;
            $returnedAt = $isReturned ? ($existingReturnedAt ?? date('Y-m-d H:i:s')) : null;
            $isApproved = in_array($status, ['Approved', 'In Transit', 'Returned'], true);
            $approvedAt = $isApproved ? (($existing['approved_at'] ?? null) ?: date('Y-m-d H:i:s')) : null;
            $approvedBy = $isApproved ? (($existing['approved_by'] ?? null) ?: $admin['user_id']) : null;

            $params = [
                'equipment_id' => $equipmentId, 'from_campus' => $fromCampus, 'to_campus' => $toCampus,
                'purpose' => $purpose, 'request_reference' => $requestReference, 'requested_start_date' => $startDate, 'requested_end_date' => $endDate,
                'status' => $status, 'condition_on_release' => $conditionOnRelease, 'condition_on_return' => $conditionOnReturn,
                'notes' => $notes !== '' ? $notes : null, 'approved_by' => $approvedBy, 'approved_at' => $approvedAt, 'returned_at' => $returnedAt,
            ];

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                if ($reservesItem) {
                    $stmt = $pdo->prepare('SELECT condition_status FROM equipment_items WHERE equipment_id=:id FOR UPDATE');
                    $stmt->execute(['id' => $equipmentId]);
                    if ($stmt->fetchColumn() !== 'Good') {
                        if ($ownsTransaction) $pdo->rollBack();
                        return response()->json(['error' => 'Only equipment verified as Good may be approved or dispatched for sharing.'], 422);
                    }
                    $stmt = $pdo->prepare('SELECT loan_id FROM equipment_loans WHERE equipment_id=:id AND returned_at IS NULL LIMIT 1 FOR UPDATE');
                    $stmt->execute(['id' => $equipmentId]);
                    if ($stmt->fetchColumn()) {
                        if ($ownsTransaction) $pdo->rollBack();
                        return response()->json(['error' => 'This item is currently checked out. Record its return before transferring it.'], 409);
                    }
                    $stmt = $pdo->prepare("SELECT share_id FROM resource_share_requests WHERE equipment_id=:equipment AND share_id<>:share AND status IN ('Approved','In Transit') LIMIT 1 FOR UPDATE");
                    $stmt->execute(['equipment' => $equipmentId, 'share' => $id]);
                    if ($stmt->fetchColumn()) {
                        if ($ownsTransaction) $pdo->rollBack();
                        return response()->json(['error' => 'This item already has an active approved or in-transit sharing record.'], 409);
                    }
                }
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE resource_share_requests SET equipment_id=:equipment_id,from_campus=:from_campus,to_campus=:to_campus,purpose=:purpose,
                         request_reference=:request_reference,requested_start_date=:requested_start_date,requested_end_date=:requested_end_date,status=:status,
                         condition_on_release=:condition_on_release,condition_on_return=:condition_on_return,notes=:notes,approved_by=:approved_by,
                         approved_at=:approved_at,returned_at=:returned_at WHERE share_id=:id'
                    );
                    $stmt->execute($params + ['id' => $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO resource_share_requests (equipment_id,from_campus,to_campus,purpose,request_reference,requested_start_date,requested_end_date,status,condition_on_release,condition_on_return,notes,approved_by,approved_at,returned_at,requested_by)
                         VALUES (:equipment_id,:from_campus,:to_campus,:purpose,:request_reference,:requested_start_date,:requested_end_date,:status,:condition_on_release,:condition_on_return,:notes,:approved_by,:approved_at,:returned_at,:requested_by)'
                    );
                    $stmt->execute($params + ['requested_by' => $admin['user_id']]);
                    $id = (int) $pdo->lastInsertId();
                }
                if ($isReturned) {
                    $stmt = $pdo->prepare('UPDATE equipment_items SET condition_status=:condition WHERE equipment_id=:id');
                    $stmt->execute(['condition' => $conditionOnReturn, 'id' => $equipmentId]);
                }
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }

            return response()->json(['success' => true, 'share_id' => $id]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['share_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            return response()->json(['error' => 'Written resource-sharing records are retained for audit; decline the request instead of deleting it.'], 409);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    /**
     * RLSDDP-style Report of Lost, Stolen, Damaged or Destroyed Property
     * (Art. VII Sec. 20-C.2 — "any damage or malfunction must be reported
     * immediately"). Every save (create or edit) re-syncs the linked
     * equipment_item's condition via equipment_condition_for_loss_report()
     * so the inventory never drifts out of sync with the latest report.
     */
    public function equipmentLossReports(Request $request)
    {
        $input = $request->json()->all() ?: [];
        $action = $input['action'] ?? '';
        $admin = current_user();
        $pdo = getDB();

        if ($action === 'save') {
            $id = (int) ($input['report_id'] ?? 0);
            $equipmentId = (int) ($input['equipment_id'] ?? 0);
            $reportType = $input['report_type'] ?? '';
            $incidentDateRaw = trim($input['incident_date'] ?? '');
            $description = trim($input['description'] ?? '');
            $reportReference = trim($input['report_reference'] ?? '');
            $status = $input['status'] ?? 'Reported';
            $resolutionNotes = trim($input['resolution_notes'] ?? '');
            $resolutionCondition = $input['resolution_condition'] ?? '';

            if ($equipmentId <= 0 || !in_array($reportType, ARTEMIS_LOSS_REPORT_TYPES, true) || $description === '' || $reportReference === '' || !in_array($status, ARTEMIS_LOSS_REPORT_STATUSES, true)) {
                return response()->json(['error' => 'Select the item and provide report type, description, RLSDDP reference, and status.'], 422);
            }
            $incidentDate = $incidentDateRaw !== '' && strtotime($incidentDateRaw) ? date('Y-m-d', strtotime($incidentDateRaw)) : null;
            if ($incidentDate === null || $incidentDate > date('Y-m-d')) return response()->json(['error' => 'Incident date must be valid and cannot be in the future.'], 422);
            if ($resolutionCondition !== '' && !in_array($resolutionCondition, ARTEMIS_EQUIPMENT_CONDITIONS, true)) return response()->json(['error' => 'Invalid resolution condition.'], 422);

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM equipment_items WHERE equipment_id=:id');
            $stmt->execute(['id' => $equipmentId]);
            if (!(int) $stmt->fetchColumn()) return response()->json(['error' => 'Equipment item not found.'], 404);

            $existing = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM equipment_loss_reports WHERE report_id=:id');
                $stmt->execute(['id' => $id]);
                $existing = $stmt->fetch();
                if (!$existing) return response()->json(['error' => 'Incident report not found.'], 404);
                if (!equipment_workflow_transition_allowed(ARTEMIS_LOSS_REPORT_TRANSITIONS, $existing['status'], $status)) {
                    return response()->json(['error' => 'Invalid incident transition. Follow Reported → Under Investigation → Resolved.'], 409);
                }
                if ((int) $existing['equipment_id'] !== $equipmentId) return response()->json(['error' => 'The linked item cannot be changed after an incident is filed.'], 409);
            } elseif ($status !== 'Reported') {
                return response()->json(['error' => 'A new RLSDDP incident must begin as Reported.'], 409);
            }
            if ($status === 'Resolved' && ($resolutionNotes === '' || $resolutionCondition === '')) {
                return response()->json(['error' => 'Resolution findings and the inspected final condition are required before closing an incident.'], 422);
            }
            $resolvedAt = $status === 'Resolved' ? (($existing['resolved_at'] ?? null) ?: date('Y-m-d H:i:s')) : null;

            $params = [
                'equipment_id' => $equipmentId, 'report_type' => $reportType, 'incident_date' => $incidentDate,
                'description' => $description, 'report_reference' => $reportReference, 'status' => $status,
                'resolution_notes' => $resolutionNotes !== '' ? $resolutionNotes : null,
                'resolution_condition' => $resolutionCondition !== '' ? $resolutionCondition : null, 'resolved_at' => $resolvedAt,
            ];

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE equipment_loss_reports SET equipment_id=:equipment_id,report_type=:report_type,incident_date=:incident_date,
                         description=:description,report_reference=:report_reference,status=:status,resolution_notes=:resolution_notes,
                         resolution_condition=:resolution_condition,resolved_at=:resolved_at WHERE report_id=:id'
                    );
                    $stmt->execute($params + ['id' => $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO equipment_loss_reports (equipment_id,report_type,incident_date,description,report_reference,status,resolution_notes,resolution_condition,resolved_at,reported_by)
                         VALUES (:equipment_id,:report_type,:incident_date,:description,:report_reference,:status,:resolution_notes,:resolution_condition,:resolved_at,:reported_by)'
                    );
                    $stmt->execute($params + ['reported_by' => $admin['user_id']]);
                    $id = (int) $pdo->lastInsertId();
                }
                $inventoryCondition = $status === 'Resolved' ? $resolutionCondition : equipment_condition_for_loss_report($reportType);
                $stmt = $pdo->prepare('UPDATE equipment_items SET condition_status=:condition WHERE equipment_id=:id');
                $stmt->execute(['condition' => $inventoryCondition, 'id' => $equipmentId]);
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }

            return response()->json(['success' => true, 'report_id' => $id]);
        }

        if ($action === 'delete') {
            $id = (int) ($input['report_id'] ?? 0);
            if ($id <= 0) {
                return response()->json(['error' => 'Invalid record.'], 400);
            }
            return response()->json(['error' => 'RLSDDP incident records are retained for audit and cannot be deleted.'], 409);
        }

        return response()->json(['error' => 'Invalid request.'], 400);
    }

    private function recordCheckinAttempt(
        \PDO $pdo,
        ?int $eventId,
        ?int $userId,
        int $checkedBy,
        string $token,
        string $outcome,
        string $reason,
        ?string $attemptedAt = null
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO event_checkin_attempts (event_id,user_id,checked_by,token_fingerprint,outcome,reason,attempted_at)
             VALUES (:event,:user,:actor,:fingerprint,:outcome,:reason,COALESCE(:attempted_at,NOW()))'
        );
        $stmt->execute([
            'event' => $eventId,
            'user' => $userId,
            'actor' => $checkedBy,
            'fingerprint' => $token !== '' ? hash('sha256', $token) : null,
            'outcome' => $outcome,
            'reason' => $reason,
            'attempted_at' => $attemptedAt,
        ]);
    }
}
