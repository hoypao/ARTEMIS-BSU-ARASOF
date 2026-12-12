<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class BantogPracticeRoster
{
    private const TABLE = 'event_practice_rsvps';

    public static function isAvailable(): bool
    {
        return app()->isLocal() && Schema::hasTable(self::TABLE);
    }

    public static function isRegistered(int $eventId, int $userId): bool
    {
        return DB::table(self::TABLE)->where('event_id', $eventId)->where('user_id', $userId)->exists();
    }

    public static function setRegistered(int $eventId, int $userId, bool $registered): void
    {
        if ($registered) {
            DB::table(self::TABLE)->insertOrIgnore([
                'event_id' => $eventId,
                'user_id' => $userId,
                'registered_at' => now(),
            ]);
            return;
        }

        DB::table(self::TABLE)->where('event_id', $eventId)->where('user_id', $userId)->delete();
    }

    public static function participants(int $eventId): array
    {
        return DB::table(self::TABLE . ' as practice')
            ->join('users', 'users.user_id', '=', 'practice.user_id')
            ->where('practice.event_id', $eventId)
            ->orderBy('users.last_name')->orderBy('users.first_name')->orderBy('users.user_id')
            ->get(['users.first_name', 'users.last_name', 'users.id_number', 'practice.registered_at'])
            ->map(fn ($student) => [
                'name' => trim($student->first_name . ' ' . $student->last_name),
                'idNumber' => $student->id_number,
                'registeredAt' => format_date($student->registered_at, 'M j, Y g:i A'),
            ])->all();
    }
}
