<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ExcuseLetterController extends Controller
{
    public function submit(Request $request)
    {
        $student = current_user();
        $eventId = (int) $request->input('event_id', 0);
        $classDetails = trim((string) $request->input('class_details', ''));
        $studentNote = trim((string) $request->input('student_note', ''));
        $back = redirect()->route('student.dashboard', ['tab' => 'support']);
        if ($eventId <= 0 || $classDetails === '' || mb_strlen($classDetails) > 255) {
            flash_set('error', 'Select an official event and identify the affected subject/class.');
            return $back;
        }
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT e.* FROM events e JOIN event_attendance ea ON ea.event_id=e.event_id
             WHERE e.event_id=:event AND ea.user_id=:student AND e.status IN ('Planning','Upcoming','Ongoing')
               AND ea.status IN ('Registered','Attended')"
        );
        $stmt->execute(['event' => $eventId, 'student' => $student['user_id']]);
        $event = $stmt->fetch();
        if (!$event) {
            flash_set('error', 'An excuse request must be linked to an official event where you have an ARTEMIS registration.');
            return $back;
        }
        $leadDays = (int) floor((strtotime($event['event_date']) - strtotime(date('Y-m-d'))) / 86400);
        if ($leadDays < 5) {
            flash_set('error', 'The official notice workflow requires at least five days before the activity. Contact OCA for exceptional handling.');
            return $back;
        }
        $requestCode = 'EXC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO excuse_letter_requests
                 (request_code,student_user_id,event_id,class_details,student_note,status)
                 VALUES (:code,:student,:event,:class_details,:student_note,'Submitted')"
            );
            $stmt->execute([
                'code' => $requestCode, 'student' => $student['user_id'], 'event' => $eventId,
                'class_details' => $classDetails, 'student_note' => $studentNote ?: null,
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                flash_set('error', 'An excuse request for this event and class is already on file.');
                return $back;
            }
            throw $e;
        }
        flash_set('success', "Excuse request {$requestCode} submitted for OCA review.");
        return $back;
    }

    public function cancel(Request $request)
    {
        $student = current_user();
        $requestId = (int) $request->input('request_id', 0);
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE excuse_letter_requests SET status='Cancelled' WHERE request_id=:id AND student_user_id=:student AND status='Submitted'");
        $stmt->execute(['id' => $requestId, 'student' => $student['user_id']]);
        flash_set($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Excuse request cancelled.' : 'Only your submitted request can be cancelled.');
        return redirect()->route('student.dashboard', ['tab' => 'support']);
    }

    public function review(Request $request)
    {
        $admin = current_user();
        $requestId = (int) $request->input('request_id', 0);
        $decision = trim((string) $request->input('decision', ''));
        $ocaNote = trim((string) $request->input('oca_note', ''));
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT r.*,e.title,e.event_date FROM excuse_letter_requests r JOIN events e ON e.event_id=r.event_id WHERE r.request_id=:id'
        );
        $stmt->execute(['id' => $requestId]);
        $record = $stmt->fetch();
        if (!$record) {
            flash_set('error', 'Excuse request not found.');
            return $this->adminAcademicRedirect();
        }
        $allowed = [
            'Submitted' => ['OCA Review', 'Returned', 'Rejected'],
            'OCA Review' => ['Approved', 'Returned', 'Rejected'],
            'Returned' => ['OCA Review'],
        ];
        if (!in_array($decision, $allowed[$record['status']] ?? [], true)) {
            flash_set('error', 'Only the next documented request state is allowed.');
            return $this->adminAcademicRedirect();
        }
        if (in_array($decision, ['Returned', 'Rejected'], true) && $ocaNote === '') {
            flash_set('error', 'Record the return or rejection reason.');
            return $this->adminAcademicRedirect();
        }

        if ($decision === 'Approved') {
            $communication = trim((string) $request->input('communication_reference', ''));
            $vcaa = trim((string) $request->input('vcaa_reference', ''));
            $chancellor = trim((string) $request->input('chancellor_reference', ''));
            $dean = trim((string) $request->input('dean_transmittal_reference', ''));
            $catchup = trim((string) $request->input('catchup_plan', ''));
            $leadDays = (int) floor((strtotime($record['event_date']) - strtotime(date('Y-m-d'))) / 86400);
            if ($leadDays < 5 || $communication === '' || $catchup === '') {
                flash_set('error', 'Approval requires five days of lead time, an OCA decision reference, and a catch-up plan.');
                return $this->adminAcademicRedirect();
            }
            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $current = $pdo->prepare("SELECT status FROM excuse_letter_requests WHERE request_id=? FOR UPDATE");
                $current->execute([$requestId]);
                if ($current->fetchColumn() !== 'OCA Review') {
                    if ($ownsTransaction) $pdo->rollBack();
                    flash_set('error', 'This request has already changed. Review its current status.');
                    return $this->adminAcademicRedirect();
                }
                $stmt = $pdo->prepare(
                    "INSERT INTO academic_accommodations
                     (student_user_id,event_id,communication_reference,notice_date,competition_date,vcaa_reference,chancellor_reference,dean_transmittal_reference,excuse_status,catchup_plan,recorded_by)
                     VALUES (:student,:event,:communication,CURDATE(),:competition,:vcaa,:chancellor,:dean,'For Transmittal',:catchup,:admin)"
                );
                $stmt->execute([
                    'student' => $record['student_user_id'], 'event' => $record['event_id'], 'communication' => $communication,
                    'competition' => $record['event_date'], 'vcaa' => $vcaa ?: null, 'chancellor' => $chancellor,
                    'dean' => $dean, 'catchup' => $catchup, 'admin' => $admin['user_id'],
                ]);
                $accommodationId = (int) $pdo->lastInsertId();
                $stmt = $pdo->prepare(
                    "UPDATE excuse_letter_requests SET status='Approved',oca_note=:note,accommodation_id=:accommodation,
                     reviewed_by=:admin,reviewed_at=NOW() WHERE request_id=:id"
                );
                $stmt->execute(['note' => $ocaNote ?: null, 'accommodation' => $accommodationId, 'admin' => $admin['user_id'], 'id' => $requestId]);
                if ($ownsTransaction) $pdo->commit();
            } catch (\Throwable $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
        } else {
            $stmt = $pdo->prepare(
                'UPDATE excuse_letter_requests SET status=:status,oca_note=:note,reviewed_by=:admin,reviewed_at=NOW() WHERE request_id=:id AND status=:prior'
            );
            $stmt->execute(['status' => $decision, 'note' => $ocaNote ?: null, 'admin' => $admin['user_id'], 'id' => $requestId, 'prior' => $record['status']]);
            if (!$stmt->rowCount()) {
                flash_set('error', 'This request has already changed. Review its current status.');
                return $this->adminAcademicRedirect();
            }
        }
        flash_set('success', $decision === 'Approved' ? 'OCA approved the request. The student can now open the official letter.' : "Excuse request moved to {$decision}.");
        return $this->adminAcademicRedirect();
    }

    public function show(int $requestId)
    {
        $viewer = current_user();
        $letter = $this->approvedLetter($requestId);
        $admin = $viewer['role'] === 'admin';
        abort_unless($admin || ($viewer['role'] === 'student' && (int) $viewer['user_id'] === (int) $letter['student_user_id']), 403);
        return response()->view('pages.excuse_letter', compact('letter'))
            ->header('Cache-Control', 'no-store');
    }

    public function forward(Request $request)
    {
        $email = trim((string) $request->input('adviser_email'));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Enter the receiving adviser’s email address.');
            return $this->adminAcademicRedirect();
        }
        $id = (int) $request->input('request_id');
        try {
            $error = DB::transaction(function () use ($id, $email): ?string {
                $record = DB::table('excuse_letter_requests')->where('request_id', $id)->lockForUpdate()->first();
                if (!$record || $record->status !== 'Approved' || $record->acknowledged_at) {
                    return 'Select an OCA-approved letter that has not been acknowledged.';
                }
                $token = bin2hex(random_bytes(32));
                $url = route('academic.excuse.receipt', ['token' => $token]);
                Mail::raw("The Culture and Arts Office has approved a class excuse letter. Please acknowledge receipt within 14 days.\n\n".$url,
                    fn ($message) => $message->to($email)->subject('ARTEMIS · Approved class excuse letter'));
                DB::table('excuse_letter_requests')->where('request_id', $id)->update([
                    'adviser_email' => $email, 'receipt_token_hash' => hash('sha256', $token), 'forwarded_at' => now(),
                ]);
                DB::table('academic_accommodations')->where('accommodation_id', $record->accommodation_id)
                    ->where('excuse_status', 'For Transmittal')->update(['excuse_status' => 'Transmitted']);
                return null;
            });
        } catch (\Throwable $exception) {
            report($exception);
            flash_set('error', 'The message could not be sent. Check the mail service and retry.');
            return $this->adminAcademicRedirect();
        }
        flash_set($error === null ? 'success' : 'error', $error ?? 'Sent the approved letter to the adviser for acknowledgement.');
        return $this->adminAcademicRedirect();
    }

    public function receipt(Request $request, string $token)
    {
        $query = DB::table('excuse_letter_requests')
            ->where('receipt_token_hash',hash('sha256',$token))->where('status','Approved')->where('forwarded_at','>=',now()->subDays(14));
        if ($request->isMethod('post')) {
            DB::transaction(function () use ($query): void {
                $record = (clone $query)->lockForUpdate()->first();
                abort_unless($record, 404);
                if ((clone $query)->whereNull('acknowledged_at')->update(['acknowledged_at' => now()])) {
                    DB::table('academic_accommodations')->where('accommodation_id', $record->accommodation_id)
                        ->whereIn('excuse_status', ['For Transmittal', 'Transmitted'])->update(['excuse_status' => 'Acknowledged']);
                }
            });
            return redirect()->route('academic.excuse.receipt',['token'=>$token]);
        }
        $id = (clone $query)->value('request_id');
        abort_unless($id, 404);
        $letter = $this->approvedLetter($id);
        return response()->view('pages.excuse_letter', ['letter' => $letter, 'adviserReceipt' => true])
            ->header('Referrer-Policy','no-referrer')->header('Cache-Control','no-store')->header('X-Robots-Tag','noindex, nofollow');
    }

    private function approvedLetter(int $requestId): array
    {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT r.*,e.title,e.event_date,e.event_time,e.location,u.first_name,u.last_name,u.id_number,u.course,
                    a.communication_reference,a.vcaa_reference,a.chancellor_reference,a.dean_transmittal_reference,a.catchup_plan,a.excuse_status
             FROM excuse_letter_requests r JOIN events e ON e.event_id=r.event_id JOIN users u ON u.user_id=r.student_user_id
             LEFT JOIN academic_accommodations a ON a.accommodation_id=r.accommodation_id WHERE r.request_id=:id"
        );
        $stmt->execute(['id' => $requestId]);
        $letter = $stmt->fetch();
        if (!$letter || $letter['status'] !== 'Approved') abort(404);
        return $letter;
    }

    private function adminAcademicRedirect()
    {
        return redirect()->route('admin.dashboard', ['section' => 'academic']);
    }
}
