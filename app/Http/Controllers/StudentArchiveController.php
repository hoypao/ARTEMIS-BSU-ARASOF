<?php

namespace App\Http\Controllers;

use App\Services\GraduationRegistry;
use App\Support\StudentSrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentArchiveController extends Controller
{
    /** One-time reset of the reviewed audition demo submissions. */
    public function archiveDemoAuditions(Request $request)
    {
        $actor = current_user();
        abort_unless(($actor['role'] ?? null) === 'admin' && DB::table('users')
            ->where('user_id', $actor['user_id'])->where('role', 'admin')->where('status', 'active')->exists(), 403);
        $data = $request->validate(['operation' => ['required', 'in:preview,archive'],
            'digest' => ['required_if:operation,archive', 'string', 'size:64']]);
        $expected = [
            571 => ['APP-2026-042', 52, 'Evaluation', 3],
            572 => ['APP-2026-043', 52, 'Pending', 1],
            573 => ['APP-2026-044', 51, 'Pending', 1],
            574 => ['APP-2026-045', 51, 'Pending', 1],
        ];
        $ids = array_keys($expected);

        return DB::transaction(function () use ($actor, $data, $expected, $ids) {
            $rows = DB::table('applications as a')
                ->join('users as u', 'u.user_id', '=', 'a.user_id')
                ->join('application_types as t', 't.type_id', '=', 'a.type_id')
                ->join('audition_calls as c', 'c.audition_call_id', '=', 'a.audition_call_id')
                ->where('u.role', 'student')->where('u.status', 'active')->whereNull('u.graduation_archived_at')
                ->where('t.code', 'audition_recruitment')->whereIn('a.application_id', $ids)
                ->orderBy('a.application_id')->lockForUpdate()->get([
                    'a.application_id', 'a.application_code', 'a.audition_call_id', 'a.status', 'a.current_stage',
                    'a.user_id', 'c.call_code', 'c.status as call_status', 'c.registration_opens_at', 'c.registration_closes_at',
                ]);
            $actual = $rows->mapWithKeys(fn ($row) => [(int) $row->application_id => [
                $row->application_code, (int) $row->audition_call_id, $row->status, (int) $row->current_stage,
            ]])->all();
            abort_unless($actual === $expected && $rows[0]->user_id === $rows[3]->user_id
                && $rows[1]->user_id === $rows[2]->user_id && $rows[0]->user_id !== $rows[1]->user_id,
                409, 'The demo audition batch changed.');

            foreach (['application_decision_records', 'audition_onboarding_records', 'benefit_records', 'stipend_disbursements'] as $table) {
                abort_if(DB::table($table)->whereIn('application_id', $ids)->lockForUpdate()->first(['application_id']),
                    409, 'An official record is linked to this batch.');
            }
            $snapshot = static function () use ($ids) {
                $ratings = DB::table('audition_ratings')->whereIn('application_id', $ids)->orderBy('rating_id')->lockForUpdate()->get();
                $documents = DB::table('application_documents')->whereIn('application_id', $ids)->orderBy('document_id')->lockForUpdate()->get();
                $assessments = DB::table('audition_intelligence_assessments')->whereIn('application_id', $ids)->orderBy('assessment_id')->lockForUpdate()->get();
                return [
                    'ratings' => $ratings->count(), 'documents' => $documents->count(), 'assessments' => $assessments->count(),
                    'digest' => hash('sha256', serialize([$ratings->all(), $documents->all(), $assessments->all()])),
                ];
            };
            $before = $snapshot();
            if ($data['operation'] === 'preview') {
                return response()->json(['records' => $rows, 'evidence' => $before])->header('Cache-Control', 'private, no-store');
            }
            abort_unless(hash_equals($before['digest'], $data['digest']), 409, 'Evidence changed after preview.');

            foreach ($rows as $row) {
                $changed = DB::table('applications')->where('application_id', $row->application_id)
                    ->where('status', $row->status)->update(['status' => 'Archived']);
                abort_unless($changed === 1, 409);
                DB::table('application_status_history')->insert([
                    'application_id' => $row->application_id, 'stage' => $row->current_stage, 'status' => 'Archived',
                    'event_code' => 'audition_archived', 'changed_by' => $actor['user_id'],
                    'remarks' => 'Demo submission archived for manual reapplication. Previous status: '.$row->status.'. Evidence retained.',
                ]);
            }
            $archived = DB::table('applications')->whereIn('application_id', $ids)
                ->where('status', 'Archived')->whereNull('active_dedup_key')->count();
            abort_unless($archived === count($ids) && $before === $snapshot(), 409, 'Archive verification failed.');

            $registration = $rows->map(function ($row) {
                $opened = audition_call_accepts_registration([
                    'status' => $row->call_status, 'registration_opens_at' => $row->registration_opens_at,
                    'registration_closes_at' => $row->registration_closes_at,
                ]);
                $alreadyApplied = DB::table('applications')->where('user_id', $row->user_id)
                    ->where('audition_call_id', $row->audition_call_id)
                    ->whereNotIn('status', ['Archived', 'Rejected'])->exists();
                return ['previous_application' => $row->application_code, 'call' => $row->call_code,
                    'accepts_registration' => $opened, 'can_reapply' => $opened && !$alreadyApplied];
            });
            return response()->json(['archived' => $archived, 'evidence' => $before, 'registration' => $registration])
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless((current_user()['role'] ?? null) === 'admin', 403);
        abort_if($request->boolean('practice_archive'), 404);
        $data = $request->validate([
            'sr_code' => ['required', 'string', 'max:20'],
            'student_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'in:confirm_graduation,archive,restore'],
            'confirm_graduation' => ['exclude_if:action,restore', 'required', 'accepted'],
        ]);

        $archive = $data['action'] !== 'restore';
        if ($archive && in_array(strtoupper(trim($data['sr_code'])), StudentSrCode::archivedDemoIds(), true)) {
            return back()->with('archive_error', 'A demo account cannot be recorded as a confirmed graduate.');
        }
        $identity = [(int) $data['student_id'], $data['sr_code'], (int) current_user()['user_id']];
        $changed = $archive ? GraduationRegistry::confirm(...$identity) : GraduationRegistry::restore(...$identity);

        return redirect()->route('admin.dashboard', ['section' => 'student-archive', 'sr_code' => $data['sr_code']])
            ->with($changed !== null ? 'archive_success' : 'archive_error', match (true) {
                $changed === null => 'The SR code no longer matches this student. Check the record and try again.',
                !$changed => $archive ? 'This student is already archived.' : 'This student is already outside the archive.',
                $archive => 'Graduation confirmed. Student archived automatically. All history remains available.',
                default => 'Student restored from the graduation archive.',
            });
    }
}
