<?php

namespace App\Http\Controllers;

use App\Services\NotificationReadState;
use Illuminate\Http\Request;

/** Cross-device read receipts for the real notification items dashboards render. */
class NotificationReadController extends Controller
{
    public function state()
    {
        return response()->json(['keys' => NotificationReadState::keysForUser((int) current_user()['user_id'])])
            ->header('Cache-Control', 'no-store');
    }

    public function mark(Request $request)
    {
        $input = $request->json()->all() ?: $request->all();
        $keys = $input['keys'] ?? [];
        if (is_string($keys)) {
            $keys = [$keys];
        }
        if (!is_array($keys) || $keys === []) {
            return response()->json(['error' => 'At least one notification key is required.'], 422);
        }

        $keys = array_values(array_unique(array_filter(array_slice($keys, 0, 200), static function ($key): bool {
            return is_string($key) && preg_match('/^[a-z0-9]{1,64}$/', $key) === 1;
        })));
        if ($keys === []) {
            return response()->json(['error' => 'No valid notification keys were supplied.'], 422);
        }

        $user = current_user();
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'INSERT INTO notification_reads (user_id,notification_key,read_at)
             VALUES (:user,:notification_key,NOW())
             ON DUPLICATE KEY UPDATE read_at=VALUES(read_at)'
        );
        foreach ($keys as $key) {
            $stmt->execute(['user' => $user['user_id'], 'notification_key' => $key]);
        }

        return response()->json(['success' => true, 'recorded' => count($keys)]);
    }
}
