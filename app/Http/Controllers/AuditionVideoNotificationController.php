<?php

namespace App\Http\Controllers;

use App\Services\AuditionVideoNotifications;

class AuditionVideoNotificationController extends Controller
{
    public function __invoke()
    {
        $user = current_user();
        $userId = (int) $user['user_id'];
        $items = match ($user['role']) {
            'admin' => AuditionVideoNotifications::forAdmin(),
            'student' => AuditionVideoNotifications::forStudent($userId),
            'trainer' => AuditionVideoNotifications::forTrainer($userId),
        };

        return response()->view('partials.workspace_notification_items', ['notifItems' => $items])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Artemis-Notification-Scope', $user['role'] . ':' . $userId);
    }
}
