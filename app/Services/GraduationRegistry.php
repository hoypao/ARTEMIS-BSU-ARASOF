<?php

namespace App\Services;

use App\Support\StudentSrCode;
use Illuminate\Support\Facades\DB;

/** OCA is the authoritative graduation source. A confirmed graduate cannot remain active. */
final class GraduationRegistry
{
    public static function confirm(int $studentId, string $srCode, int $officerId): ?int
    {
        abort_if(in_array(strtoupper(trim($srCode)), StudentSrCode::archivedDemoIds(), true), 422);
        return self::record($studentId, $srCode, $officerId, true);
    }

    public static function restore(int $studentId, string $srCode, int $officerId): ?int
    {
        return self::record($studentId, $srCode, $officerId, false);
    }

    private static function record(int $studentId, string $srCode, int $officerId, bool $archive): ?int
    {
        $student = DB::table('users')->where('role', 'student')
            ->where('user_id', $studentId)->where('id_number', $srCode);
        StudentRecordsSchema::archive();
        return DB::transaction(function () use ($archive, $student, $studentId, $officerId) {
            $record = (clone $student)->lockForUpdate()->first(['graduation_archived_at']);
            if (!$record) return null;
            if ($archive === (bool) $record->graduation_archived_at) return 0;
            $changed = ($archive ? $student->whereNull('graduation_archived_at') : $student->whereNotNull('graduation_archived_at'))
                ->update([
                    'graduation_archived_at' => $archive ? now() : null,
                    'graduation_archived_by' => $archive ? $officerId : null,
                ]);
            if ($changed) {
                DB::table('student_archive_actions')->insert([
                    'user_id' => $studentId, 'officer_id' => $officerId,
                    'action' => $archive ? 'archive' : 'restore', 'recorded_at' => now(),
                ]);
            }
            return $changed;
        });
    }
}
