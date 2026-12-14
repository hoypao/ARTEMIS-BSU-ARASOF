<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class TrainingAttendance
{
    public static function url(?int $id = null): string
    {
        $oca = current_user()['role'] === 'admin';
        return route($oca ? 'admin.dashboard' : 'trainer.dashboard', [
            ($oca ? 'section' : 'tab') => 'training', 'session_id' => $id,
        ]);
    }

    public static function members()
    {
        $actor = current_user();
        return DB::table('performer_profiles as p')
            ->join('users as u', 'u.user_id', '=', 'p.user_id')
            ->leftJoin('users as trainer', 'trainer.user_id', '=', 'p.trainer_id')
            ->where('u.role', 'student')->where('u.status', 'active')->whereNull('u.graduation_archived_at')
            ->where('p.active_member', 1)->whereRaw("TRIM(p.troupe_name) <> ''")
            ->when($actor['role'] !== 'admin', fn ($q) => $q->where('p.trainer_id', $actor['user_id']));
    }

    public static function groups(): Collection
    {
        return self::members()->select('p.troupe_name', 'p.trainer_id', 'trainer.first_name', 'trainer.last_name')
            ->selectRaw('COUNT(DISTINCT p.user_id) as member_count')
            ->groupBy('p.troupe_name', 'p.trainer_id', 'trainer.first_name', 'trainer.last_name')
            ->orderBy('p.troupe_name')->get()
            ->keyBy(fn ($g) => hash('sha256', $g->troupe_name.'|'.$g->trainer_id));
    }

    public static function sessions()
    {
        $actor = current_user();
        abort_unless(in_array($actor['role'], ['trainer', 'admin'], true), 403);
        return DB::table('training_sessions')
            ->when($actor['role'] === 'trainer', fn ($q) => $q->where('trainer_id', $actor['user_id']));
    }

    public static function workspace(): array
    {
        $groups = self::groups();
        $sessions = $roster = collect();
        $training = null;
        $isOca = current_user()['role'] === 'admin';
        if (Schema::hasTable('training_sessions') && Schema::hasTable('training_roster')) {
            $sessions = self::sessions()->orderByDesc('session_date')->orderByDesc('starts_at')->get();
            $training = request()->filled('session_id')
                ? $sessions->firstWhere('id', request()->integer('session_id'))
                : ($sessions->first(fn ($s) => !$s->closed_at && $s->session_date === today()->toDateString()) ?? $sessions->first());
            if ($training) {
                $roster = DB::table('training_roster as r')->join('users as u', 'u.user_id', '=', 'r.user_id')
                    ->where('r.session_id', $training->id)->orderBy('u.last_name')
                    ->get(['r.*', 'u.first_name', 'u.last_name', 'u.id_number', 'u.graduation_archived_at'])
                    ->map(fn ($row) => self::describe($row, $training));
            }
        }
        return compact('groups', 'sessions', 'training', 'roster', 'isOca');
    }

    public static function history(int $studentId): Collection
    {
        return self::records([$studentId]);
    }

    public static function verifiedForClaims(array $students): Collection
    {
        abort_unless(current_user()['role'] === 'admin', 403);
        return self::records($students, true)->groupBy('user_id');
    }

    private static function records(array $students, bool $verifiedOnly = false): Collection
    {
        if (!$students || !Schema::hasTable('training_roster')) {
            return collect();
        }
        return DB::table('training_roster as r')->join('training_sessions as s', 's.id', '=', 'r.session_id')
            ->whereIn('r.user_id', $students)
            ->when($verifiedOnly, fn ($q) => $q->whereNotNull('r.verified_at'))
            ->orderByDesc('s.session_date')->orderByDesc('s.starts_at')
            ->get(['r.*', 's.session_date', 's.title', 's.troupe_name', 's.venue', 's.starts_at', 's.ends_at',
                's.break_minutes', 's.closed_at', 's.certified_at'])
            ->map(fn ($row) => self::describe($row, $row));
    }

    public static function minutes(string $start, string $end, string $in, string $out, int $break): int
    {
        $seconds = static fn ($time) => strtotime('2000-01-01 '.substr($time, -8));
        $from = max($seconds($in), $seconds($start));
        $to = min($seconds($out), $seconds($end));
        return max(0, intdiv($to - $from, 60) - $break);
    }

    public static function duration(int $minutes): string
    {
        return ($minutes >= 60 ? intdiv($minutes, 60).' h ' : '').($minutes % 60 || !$minutes ? ($minutes % 60).' min' : '');
    }

    public static function describe(object $row, object $session): object
    {
        $row->arrival = $row->corrected_in ?? ($row->scan_in ? substr($row->scan_in, 11) : null);
        $row->departure = $row->corrected_out ?? ($row->scan_out ? substr($row->scan_out, 11) : null);
        $row->minutes = $row->arrival && $row->departure
            ? self::minutes($session->starts_at, $session->ends_at, $row->arrival, $row->departure, $session->break_minutes)
            : 0;
        $row->label = match (true) {
            (bool) $row->excused_at => 'Excused',
            (bool) $row->returned_at => 'Needs correction',
            $row->corrected_at && !$row->verified_at => 'For review',
            $row->minutes > 0 => 'Attended',
            (bool) ($row->arrival && $row->departure) => 'For review',
            (bool) $row->arrival => $session->closed_at ? 'Missing time out' : 'Checked in',
            (bool) $row->departure => 'Missing time in',
            (bool) $session->closed_at => 'Absent',
            default => 'Expected',
        };
        $row->tone = match ($row->label) {
            'Attended' => 'good',
            'Absent', 'Needs correction' => 'bad',
            'Expected', 'Excused', 'Checked in' => 'neutral',
            default => 'wait',
        };
        $row->times = ($row->arrival ? date('g:i A', strtotime($row->arrival)) : '—').' – '.
            ($row->departure ? date('g:i A', strtotime($row->departure)) : '—');
        return $row;
    }
}
