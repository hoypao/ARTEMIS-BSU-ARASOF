<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CulturalPrograms
{
    public static function available(?int $studentId = null): array
    {
        if (!Schema::hasTable('cultural_programs')) return [];
        $programs = DB::table('cultural_programs')->where('is_active', true)->orderBy('program_id')->get();
        $interests = $studentId && Schema::hasTable('cultural_program_interests')
            ? DB::table('cultural_program_interests')->where('user_id', $studentId)->where('status', 'Interested')->pluck('program_id')->all() : [];
        return $programs->map(fn ($program) => (array) $program + [
            'interested' => in_array($program->program_id, $interests),
        ])->all();
    }

    /** Only call within the OCA administrator's authenticated dashboard. */
    public static function adminInterests(): array
    {
        if (!Schema::hasTable('cultural_program_interests')) return [];
        return DB::table('cultural_program_interests as i')
            ->join('cultural_programs as p', 'p.program_id', '=', 'i.program_id')
            ->join('users as u', 'u.user_id', '=', 'i.user_id')->where('i.status', 'Interested')
            ->orderByDesc('i.updated_at')->orderByDesc('i.interest_id')
            ->get(['i.interest_id', 'i.updated_at', 'p.title', 'u.first_name', 'u.last_name', 'u.id_number', 'u.course'])
            ->map(fn ($row) => (array) $row)->all();
    }
}
