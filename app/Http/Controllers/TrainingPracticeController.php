<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** A single OCA training exercise. No arbitrary accounts, names, roles or updates. */
final class TrainingPracticeController extends Controller
{
    private const GROUP = 'Panel practice 20261216';
    private const MEMBERS = [
        '22-99016001' => 'Complete', '26-99016002' => 'Incomplete',
        '26-99016003' => 'Absent', '26-99016004' => 'Excused',
    ];

    public function __invoke(Request $request)
    {
        abort_unless((current_user()['role'] ?? '') === 'admin', 403);
        $data = $request->validate([
            'action' => 'required|in:prepare,retire',
            'confirmed' => 'accepted',
            'trainer_id' => 'required_if:action,prepare|nullable|integer|min:1',
            'password' => 'required|string|min:24|max:64',
        ]);
        $prepare = $data['action'] === 'prepare';
        abort_if($prepare && now('Asia/Manila')->toDateString() !== '2026-12-16', 410);
        DB::transaction(function () use ($prepare, $data) {
            $profiles = DB::table('performer_profiles')->where('troupe_name', self::GROUP);
            if ($prepare) {
                $trainer = DB::table('users')->where('role', 'trainer')->where('status', 'active')
                    ->where('user_id', $data['trainer_id'])->first();
                abort_unless($trainer, 422);
                abort_if($profiles->exists() || DB::table('users')->whereIn('id_number', array_keys(self::MEMBERS))
                    ->orWhereIn('email', array_map(self::email(...), array_keys(self::MEMBERS)))->exists(), 409);
                foreach (self::MEMBERS as $sr => $label) {
                    $id = DB::table('users')->insertGetId([
                        'first_name' => 'Demo', 'last_name' => $label, 'role' => 'student',
                        'status' => 'active', 'id_number' => $sr, 'email' => self::email($sr),
                        'password_hash' => Hash::make($data['password']), 'qr_token' => bin2hex(random_bytes(24)),
                        'course' => 'Demo', 'year_level' => 4,
                    ]);
                    DB::table('performer_profiles')->insert([
                        'user_id' => $id, 'troupe_name' => self::GROUP, 'active_member' => 1,
                        'trainer_id' => $trainer->user_id, 'trainer_name' => $trainer->first_name.' '.$trainer->last_name,
                        'member_role' => 'Training simulation only',
                    ]);
                }
                return;
            }
            $ids = [];
            foreach (self::MEMBERS as $sr => $label) {
                $user = DB::table('users')->where('role', 'student')->where('id_number', $sr)
                    ->where('email', self::email($sr))->where('first_name', 'Demo')->where('last_name', $label)
                    ->lockForUpdate()->first();
                if (!$user || !Hash::check($data['password'], $user->password_hash)
                    || !(clone $profiles)->where('user_id', $user->user_id)->exists()) {
                    throw ValidationException::withMessages(['practice' => 'Check the practice roster and password.']);
                }
                $ids[] = $user->user_id;
            }
            $profiles->whereIn('user_id', $ids)->update(['active_member' => 0, 'standing_status' => 'Inactive']);
            DB::table('users')->whereIn('user_id', $ids)->update(['status' => 'inactive']);
        });
        $message = $prepare ? 'Four practice members added.' : 'Practice logins and memberships disabled. History preserved.';
        return $request->expectsJson() ? response()->json(['message' => $message])
            : redirect()->route('admin.dashboard', ['section' => 'training'])->with('practice_notice', $message);
    }

    private static function email(string $sr): string
    {
        return "practice-$sr@example.invalid";
    }
}
