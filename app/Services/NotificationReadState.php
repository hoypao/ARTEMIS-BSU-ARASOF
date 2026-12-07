<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotificationReadState
{
    public static function itemKey(array $item): string
    {
        $records = $item['records'] ?? [];
        sort($records, SORT_NUMERIC);

        return hash('sha256', json_encode([$item['id'], $item['msg'], $records], JSON_THROW_ON_ERROR));
    }

    public static function keysForUser(int $userId, ?array $keys = null): array
    {
        if ($keys === []) {
            return [];
        }

        $query = DB::table('notification_reads')->where('user_id', $userId);
        if ($keys === null) {
            $query->orderByDesc('read_at')->orderByDesc('notification_read_id')->limit(500);
        } else {
            $query->whereIn('notification_key', $keys);
        }

        return $query->pluck('notification_key')->all();
    }
}
