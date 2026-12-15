<?php

namespace App\Http\Controllers;

use App\Services\GraduationRegistry;
use App\Support\StudentSrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentArchiveController extends Controller
{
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
