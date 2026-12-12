<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CulturalProgramController extends Controller
{
    public function interest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'program_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'in:interested,withdraw'],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
            }
            return redirect()->route('events', ['focus' => 'programs'])->withErrors($validator);
        }
        $input = $validator->validated();
        $program = DB::table('cultural_programs')->where('program_id', $input['program_id'])->first();
        abort_unless($program, 404);
        if ($input['action'] === 'interested') {
            abort_unless($program->is_active, 409, 'This program is not accepting expressions of interest.');
            DB::table('cultural_program_interests')->upsert([[
                'program_id' => $program->program_id, 'user_id' => current_user()['user_id'],
                'status' => 'Interested', 'created_at' => now(), 'updated_at' => now(),
            ]], ['program_id', 'user_id'], ['status', 'updated_at']);
            $message = 'Interest saved for '.$program->title.'. OCA still needs to announce the schedule and confirm participation.';
        } else {
            DB::table('cultural_program_interests')->where('program_id', $program->program_id)
                ->where('user_id', current_user()['user_id'])->update(['status' => 'Withdrawn', 'updated_at' => now()]);
            $message = 'Your interest in '.$program->title.' has been withdrawn.';
        }
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }
        return redirect()->route('events', ['focus' => 'programs'])->with('program_status', $message);
    }
}
