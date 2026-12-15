<?php

namespace App\Http\Controllers;

use App\Services\StudentRecordsSchema;
use App\Support\StudentSrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentArchiveController extends Controller
{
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
