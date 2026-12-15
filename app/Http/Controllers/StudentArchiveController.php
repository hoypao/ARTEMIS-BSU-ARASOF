<?php

namespace App\Http\Controllers;

use App\Services\StudentRecordsSchema;
use App\Support\StudentSrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentArchiveController extends Controller
{
    /** One approved batch only, tied to the reviewed student, calls and statuses. */
    public function archiveAuditions(Request $request)
    {
        $actor = current_user();
        abort_unless(($actor['role'] ?? null) === 'admin' && DB::table('users')
            ->where('user_id', $actor['user_id'])->where('role', 'admin')->where('status', 'active')->exists(), 403);
        $data = $request->validate([
            'sr_code' => ['required', 'string', 'max:20'],
            'applications' => ['required', 'array', 'size:8'],
            'applications.*' => ['required', 'distinct', 'string', 'regex:/^APP-[0-9]{4}-[0-9]+$/D'],
            'operation' => ['required', 'in:preview,archive'],
        ]);
        $check = static function (bool $lock) use ($data) {
            $query = DB::table('applications as a')
                ->join('users as u', 'u.user_id', '=', 'a.user_id')
                ->join('application_types as t', 't.type_id', '=', 'a.type_id')
                ->leftJoin('audition_calls as c', 'c.audition_call_id', '=', 'a.audition_call_id')
                ->where('u.id_number', $data['sr_code'])->where('u.role', 'student')
                ->where('u.status', 'active')->whereNull('u.graduation_archived_at')
                ->whereIn('a.application_code', $data['applications'])->where('t.code', 'audition_recruitment')
                ->orderBy('a.application_code');
            $rows = ($lock ? $query->lockForUpdate() : $query)->get([
                'u.id_number','u.first_name','u.last_name','a.user_id','a.application_id','a.application_code',
                'a.status','a.current_stage','c.call_code',
            ]);
            abort_unless($rows->count() === 8 && $rows->pluck('user_id')->unique()->count() === 1, 409, 'Application list changed.');
            $student = $rows->first();
            $signature = [$student->id_number, $student->first_name, $student->last_name];
            foreach ($rows as $row) {
                $signature[] = implode('|', [$row->application_code, $row->status, $row->current_stage, $row->call_code]);
            }
            abort_unless(hash_equals('bcd06865bcf90f23e2c3dbd4ddb280c71d58a01e38e1b54853fc6d8cb69c13a6', hash('sha256', implode(';', $signature))),
                409, 'Student, call or status no longer matches the authorized batch.');
            foreach (['application_decision_records','audition_onboarding_records','benefit_records','stipend_disbursements'] as $table) {
                $links = DB::table($table)->whereIn('application_id', $rows->pluck('application_id'));
                abort_if(($lock ? $links->lockForUpdate() : $links)->first(['application_id']), 409, 'Linked official record must be retained.');
            }
            return $rows;
        };
        $rows = $check(false);
        $snapshot = static function () use ($rows) {
            $ids = $rows->pluck('application_id');
            $ratings = DB::table('audition_ratings')->whereIn('application_id', $ids)->orderBy('rating_id')->get();
            $documents = DB::table('application_documents')->whereIn('application_id', $ids)->orderBy('document_id')->get();
            return ['ratings' => $ratings->count(), 'documents' => $documents->count(),
                'digest' => hash('sha256', serialize([$ratings->all(), $documents->all()]))];
        };
        if ($data['operation'] === 'preview') {
            return response()->json(['eligible' => $rows->count(), 'evidence' => $snapshot(),
                'status_type' => DB::selectOne("SHOW COLUMNS FROM applications LIKE 'status'")->Type]);
        }
        // DDL must run outside the transaction. Recheck the batch under row locks afterwards.
        StudentRecordsSchema::archivedApplicationStatus();
        return DB::transaction(function () use ($request, $actor, $check, $snapshot) {
            $rows = $check(true);
            $before = $snapshot();
            abort_unless(hash_equals($before['digest'], (string) $request->input('digest')), 409, 'Review changed evidence.');
            foreach ($rows as $row) {
                $affected = DB::table('applications')->where('application_id', $row->application_id)
                    ->where('user_id', $row->user_id)->where('status', $row->status)->update(['status' => 'Archived']);
                abort_unless($affected === 1, 409);
                DB::table('application_status_history')->insert([
                    'application_id' => $row->application_id, 'stage' => $row->current_stage,
                    'status' => 'Archived', 'event_code' => 'audition_archived', 'changed_by' => $actor['user_id'],
                    'remarks' => 'OCA demo reset. Previous status was '.$row->status.'. Evidence and ratings retained.',
                ]);
            }
            $saved = DB::table('applications')->whereIn('application_id', $rows->pluck('application_id'))
                ->where('status', 'Archived')->whereNull('active_dedup_key')->count();
            abort_unless($saved === $rows->count() && $snapshot() === $before, 409, 'Archive integrity check failed.');
            return response()->json(['archived' => $saved, 'evidence_unchanged' => true,
                'ratings' => $before['ratings'], 'documents' => $before['documents']]);
        });
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless((current_user()['role'] ?? null) === 'admin', 403);
        abort_if($request->boolean('practice_archive'), 404);
        $data = $request->validate([
            'sr_code' => ['required', 'string', 'max:20'],
            'student_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'in:archive,restore'],
            'confirm_graduation' => ['exclude_unless:action,archive', 'required', 'accepted'],
        ]);

        $archive = $data['action'] === 'archive';
        if ($archive && in_array(strtoupper(trim($data['sr_code'])), StudentSrCode::archivedDemoIds(), true)) {
            return back()->with('archive_error', 'A demo account cannot be recorded as a confirmed graduate.');
        }
        $student = DB::table('users')->where('role', 'student')
            ->where('user_id', $data['student_id'])->where('id_number', $data['sr_code']);
        StudentRecordsSchema::archive();
        $changed = DB::transaction(function () use ($archive, $student, $data) {
            $record = (clone $student)->lockForUpdate()->first(['graduation_archived_at']);
            if (!$record) return null;
            if ($archive === (bool) $record->graduation_archived_at) return 0;
            $changed = ($archive ? $student->whereNull('graduation_archived_at') : $student->whereNotNull('graduation_archived_at'))
                ->update([
                    'graduation_archived_at' => $archive ? now() : null,
                    'graduation_archived_by' => $archive ? current_user()['user_id'] : null,
                ]);
            if ($changed) {
                DB::table('student_archive_actions')->insert([
                    'user_id' => $data['student_id'], 'officer_id' => current_user()['user_id'],
                    'action' => $data['action'], 'recorded_at' => now(),
                ]);
            }
            return $changed;
        });

        return redirect()->route('admin.dashboard', ['section' => 'student-archive', 'sr_code' => $data['sr_code']])
            ->with($changed !== null ? 'archive_success' : 'archive_error', match (true) {
                $changed === null => 'The SR code no longer matches this student. Check the record and try again.',
                !$changed => $archive ? 'This student is already archived.' : 'This student is already outside the archive.',
                $archive => 'Student archived. OCA can still open the student’s records here.',
                default => 'Student restored from the graduation archive.',
            });
    }
}
