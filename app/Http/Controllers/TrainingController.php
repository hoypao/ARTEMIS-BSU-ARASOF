<?php

namespace App\Http\Controllers;

use App\Services\StudentRecordsSchema;
use App\Services\TrainingAttendance as Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class TrainingController extends Controller
{
    private function ensure(bool $condition, string $message): void
    {
        if (!$condition) {
            throw ValidationException::withMessages(['training' => $message]);
        }
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120', 'venue' => 'required|string|max:160',
            'group' => 'required|string|size:64', 'session_date' => 'required|date_format:Y-m-d',
            'starts_at' => 'required|date_format:H:i', 'ends_at' => 'required|date_format:H:i|after:starts_at',
            'break_minutes' => 'required|integer|min:0|max:720',
        ]);
        $group = Attendance::groups()->get($data['group']);
        $this->ensure((bool) $group, 'Select an assigned group with active members.');
        $this->ensure(Attendance::minutes($data['starts_at'], $data['ends_at'], $data['starts_at'], $data['ends_at'], $data['break_minutes']) > 0,
            'Breaks must be shorter than the session.');
        $data['slot'] = hash('sha256', $data['group'].'|'.$data['session_date'].'|'.$data['starts_at']);
        unset($data['group']);
        StudentRecordsSchema::training();
        $id = DB::transaction(function () use ($group, $data) {
            $members = Attendance::members()->where('p.troupe_name', $group->troupe_name)
                ->where('p.trainer_id', $group->trainer_id)->lockForUpdate()->pluck('p.user_id')->unique();
            $this->ensure($members->isNotEmpty(), 'This group no longer has active members.');
            $overlap = DB::table('training_sessions as s')->join('training_roster as r', 'r.session_id', '=', 's.id')
                ->when(Schema::hasTable('training_cancellations'), fn ($q) => $q->whereNotIn('s.id',
                    DB::table('training_cancellations')->select('session_id')))
                ->whereIn('r.user_id', $members)->where('s.session_date', $data['session_date'])
                ->where('s.starts_at', '<', $data['ends_at'])->where('s.ends_at', '>', $data['starts_at'])->exists();
            $this->ensure(!$overlap && !Attendance::sessions()->where('slot', $data['slot'])->exists(),
                'A session already covers this time for a member of this group. Check the schedule.');
            $id = DB::table('training_sessions')->insertGetId($data + [
                'troupe_name' => $group->troupe_name, 'trainer_id' => $group->trainer_id,
                'created_by' => current_user()['user_id'], 'created_at' => now(),
            ]);
            DB::table('training_roster')->insert($members->map(fn ($member) => ['session_id' => $id, 'user_id' => $member])->all());
            return $id;
        });
        return $this->saved($request, $id, 'Session created with an active member roster.');
    }

    public function scan(Request $request, int $id)
    {
        $data = $request->validate(['mode' => 'required|in:in,out', 'token' => ['required', 'regex:/^[a-f0-9]{48}$/i']]);
        return DB::transaction(function () use ($data, $id) {
            $session = Attendance::sessions()->where('id', $id)->lockForUpdate()->first();
            abort_unless($session, 404);
            $now = now();
            $this->ensure(empty($session->cancelled_at) && !$session->closed_at && $session->session_date === $now->toDateString(), 'Choose an open session for today.');
            $this->ensure($now->timestamp >= strtotime($session->session_date.' '.$session->starts_at) - 900,
                'Scanning opens 15 minutes before training.');
            $row = DB::table('training_roster as r')->join('users as u', 'u.user_id', '=', 'r.user_id')
                ->where('r.session_id', $id)->where('u.qr_token', $data['token'])->where('u.status', 'active')
                ->whereNull('u.graduation_archived_at')->where('u.role', 'student')
                ->select('r.*', 'u.first_name', 'u.last_name')->lockForUpdate()->first();
            $this->ensure((bool) $row, 'QR not recognized on this active roster.');
            $field = 'scan_'.$data['mode'];
            $this->ensure(!$row->excused_at && !$row->$field, 'Excused or already scanned for this step. No changes made.');
            if ($field === 'scan_in') {
                $this->ensure(!$row->scan_out && $now->format('H:i:s') < $session->ends_at, 'Time in is closed.');
            } else {
                $this->ensure(!$row->scan_in || Attendance::minutes($session->starts_at, $session->ends_at,
                    $row->scan_in, $now->format('H:i:s'), $session->break_minutes) > 0, 'No full training minute yet after breaks. Check the scan mode.');
            }
            $row->$field = $now->toDateTimeString();
            DB::table('training_roster')->where('id', $row->id)->update([$field => $now, $field.'_by' => current_user()['user_id']]);
            Attendance::describe($row, $session);
            return response()->json([
                'id' => $row->id, 'times' => $row->times, 'label' => $row->label, 'tone' => $row->tone,
                'duration' => $row->minutes ? Attendance::duration($row->minutes) : '',
                'message' => $row->first_name.' '.$row->last_name.' · Time '.$data['mode'].' saved at '.$now->format('g:i A'),
            ]);
        });
    }

    public function sheet(int $id)
    {
        $session = Attendance::sessions()->where('id', $id)->first();
        abort_unless($session?->sheet_path, 404);
        $file = storage_path('app/private/'.$session->sheet_path);
        abort_unless(is_file($file), 404);
        return response()->download($file, 'training-'.$id.'.'.pathinfo($file, PATHINFO_EXTENSION),
            ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request, int $id)
    {
        $request->validate(['action' => 'required|in:close,cancel,certify,sheet,excuse,correct,verify,verify_qr,return']);
        $action = $request->input('action');
        $actor = current_user();
        $oca = $actor['role'] === 'admin';
        abort_if(in_array($action, ['cancel', 'verify', 'verify_qr', 'return'], true) && !$oca, 403);
        if ($action === 'cancel') {
            $request->validate(['reason' => 'required|string|max:300', 'confirmed' => 'accepted']);
            StudentRecordsSchema::trainingCancellations();
        }
        if ($action === 'verify_qr') {
            // Provision outside the transaction because MySQL commits on DDL.
            StudentRecordsSchema::qrVerifications();
        }
        $message = DB::transaction(function () use ($action, $id, $request, $actor, $oca) {
            $session = Attendance::sessions()->where('id', $id)->lockForUpdate()->first();
            abort_unless($session, 404);
            $save = DB::table('training_sessions')->where('id', $id);
            $stamp = fn ($name) => [$name.'_by' => $actor['user_id'], $name.'_at' => now()];

            $this->ensure(empty($session->cancelled_at), 'This session was cancelled. Its roster is read only.');
            if ($action === 'cancel') {
                $this->ensure(!$session->closed_at, 'A finalized session cannot be cancelled.');
                DB::table('training_cancellations')->insert($stamp('cancelled') + [
                    'session_id' => $id, 'reason' => $request->input('reason'),
                ]);
                // Release the unique slot for rescheduling without changing the recorded times.
                $save->update(['slot' => hash('sha256', 'cancelled|'.$id.'|'.$session->slot)]);
                return 'Session cancelled. Scans are retained without absences or credit.';
            }
            if ($action === 'close') {
                $this->ensure(!$session->closed_at && now()->timestamp >= strtotime($session->session_date.' '.$session->ends_at),
                    'Close the session after its scheduled end.');
                $request->validate(['confirmed' => 'accepted']);
                $save->update($stamp('closed') + (!$oca ? $stamp('certified') : []));
                return 'Session closed. Missing scans remain available for review.';
            }
            if ($action === 'certify') {
                abort_if($oca, 403);
                $this->ensure($session->closed_at && !$session->certified_at, 'Check the session certification.');
                $request->validate(['confirmed' => 'accepted']);
                $save->update($stamp('certified'));
                return 'The roster is certified for OCA review.';
            }
            if ($action === 'sheet') {
                $this->ensure($session->closed_at && !$session->sheet_path, 'Attach one certified sheet after closing the session.');
                $request->validate(['sheet' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);
                $file = $request->file('sheet');
                $name = bin2hex(random_bytes(20)).'.'.$file->extension();
                $file->move(storage_path('app/private/training'), $name);
                $save->update(['sheet_path' => 'training/'.$name] + $stamp('uploaded'));
                return 'Certified attendance sheet attached for the entire session.';
            }

            $request->validate(['entry' => 'required|integer']);
            $entry = DB::table('training_roster')->where('session_id', $id)->where('id', $request->integer('entry'));
            $row = (clone $entry)->lockForUpdate()->first();
            abort_unless($row, 404);
            $qrVerified = Schema::hasTable('training_qr_verifications')
                && DB::table('training_qr_verifications')->where('roster_id', $row->id)->exists();
            $this->ensure(!$row->verified_at && !$row->excused_at && !$qrVerified, 'This entry is finalized.');
            $this->ensure(DB::table('users')->where('user_id', $row->user_id)->whereNull('graduation_archived_at')->exists(),
                'Archived attendance is read only.');
            if ($action === 'excuse') {
                $request->validate(['reason' => 'required|string|max:300']);
                $this->ensure(!$row->scan_in && !$row->scan_out && !$row->corrected_at, 'Only a member without scans can be excused.');
                $entry->update($stamp('excused') + ['reason' => $request->input('reason')]);
                return 'Excused absence recorded. No hours credited.';
            }
            $this->ensure((bool) $session->closed_at, 'Close the session before reviewing time records.');
            if ($action === 'correct') {
                $this->ensure($session->sheet_path && (!$row->corrected_at || $row->returned_at), 'A certified sheet is required for a new correction.');
                $data = $request->validate(['corrected_in' => 'required|date_format:H:i', 'corrected_out' => 'required|date_format:H:i|after:corrected_in',
                    'reason' => 'required|string|max:300']);
                $this->ensure(Attendance::minutes($session->starts_at, $session->ends_at, $data['corrected_in'], $data['corrected_out'], $session->break_minutes) > 0,
                    'Enter times with at least one full minute within the scheduled session after breaks.');
                $entry->update($data + $stamp('corrected') + ['returned_at' => null, 'returned_by' => null]);
                return 'Correction saved for OCA review. Original QR times retained.';
            }
            Attendance::describe($row, $session);
            $this->ensure($row->minutes > 0 && !$row->returned_at, 'A complete time record is required for review.');
            if ($action === 'verify_qr') {
                $this->ensure(Attendance::canVerifyQrOnly($row, $session),
                    'Attendance only requires original time-in and time-out scans for an OCA-managed session without certification.');
                DB::table('training_qr_verifications')->insert(['roster_id' => $row->id] + $stamp('verified'));
                return 'QR attendance verified. No stipend credit.';
            }
            if ($action === 'return') {
                $request->validate(['review_note' => 'required|string|max:300']);
                $entry->update($stamp('returned') + ['review_note' => $request->input('review_note')]);
                return 'Returned for correction with the review note.';
            }
            $this->ensure($session->certified_at || $session->sheet_path, 'Wait for trainer certification or a certified attendance sheet.');
            $entry->update($stamp('verified'));
            return 'Hours verified. Stipend eligibility and release are reviewed separately.';
        });
        return $this->saved($request, $id, $message);
    }

    private function saved(Request $request, int $id, string $message)
    {
        session()->flash('training_success', $message);
        $url = Attendance::url($id);
        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }
}
