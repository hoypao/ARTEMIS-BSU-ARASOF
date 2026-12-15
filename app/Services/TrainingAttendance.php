<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class TrainingAttendance
{
    public static function url(?int $id = null): string
    {
        return current_user()['role'] === 'admin'
            ? route('admin.events.index', ['session_id' => $id])
            : route('trainer.dashboard', ['tab' => 'events', 'session_id' => $id]);
    }

    public static function reportUrl(?int $id = null): string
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
        return DB::table('training_sessions')->select('training_sessions.*')
            ->when(Schema::hasTable('training_cancellations'), fn ($q) => $q
                ->leftJoin('training_cancellations as c', 'c.session_id', '=', 'training_sessions.id')
                ->addSelect('c.cancelled_at', 'c.reason as cancellation_reason'))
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
                : ($sessions->first(fn ($s) => !$s->closed_at && empty($s->cancelled_at) && $s->session_date === today()->toDateString()) ?? $sessions->first());
            if ($training) {
                $roster = DB::table('training_roster as r')->join('users as u', 'u.user_id', '=', 'r.user_id')
                    ->where('r.session_id', $training->id)->orderBy('u.last_name')
                    ->select('r.*', 'u.first_name', 'u.last_name', 'u.id_number', 'u.graduation_archived_at')
                    ->when(Schema::hasTable('training_qr_verifications'), self::includeQrVerification(...))
                    ->get()
                    ->map(fn ($row) => self::describe($row, $training));
            }
        }
        // Trainings use one private roster. Never copy their members into public RSVPs.
        $trainingEvents = self::eventCards($sessions);
        return compact('groups', 'sessions', 'training', 'roster', 'isOca', 'trainingEvents');
    }

    private static function eventCards(Collection $sessions): Collection
    {
        if ($sessions->isEmpty()) {
            return collect();
        }
        $byId = $sessions->keyBy('id');
        $counts = [];
        $rows = DB::table('training_roster')->whereIn('session_id', $byId->keys())
            ->select(['session_id', 'scan_in', 'scan_out', 'corrected_in', 'corrected_out',
                'corrected_at', 'excused_at', 'returned_at', 'verified_at'])->cursor();
        foreach ($rows as $row) {
            $id = $row->session_id;
            $label = self::describe($row, $byId[$id])->label;
            $counts[$id][$label] = ($counts[$id][$label] ?? 0) + 1;
        }
        $now = now()->toDateTimeString();
        return $sessions->map(function ($session) use ($counts, $now) {
            $stats = $counts[$session->id] ?? [];
            return [
                'trainingId' => $session->id, 'eventType' => 'Training', 'title' => $session->title,
                'audience' => $session->troupe_name, 'location' => $session->venue,
                'rawDate' => $session->session_date, 'start' => $session->starts_at, 'end' => $session->ends_at,
                'status' => !empty($session->cancelled_at) ? 'Cancelled' : ($session->closed_at ? 'Completed' : ($session->session_date.' '.$session->starts_at > $now ? 'Upcoming' : 'Ongoing')),
                'members' => array_sum($stats), 'attended' => $stats['Attended'] ?? 0,
                'absent' => $stats['Absent'] ?? 0, 'checkedIn' => $stats['Checked in'] ?? 0,
            ];
        });
    }

    public static function nextTraining(Collection $history, string $today): ?object
    {
        return $history->filter(fn ($item) => empty($item->cancelled_at) && !$item->closed_at && !$item->excused_at
                && $item->session_date >= $today && !$item->scan_out)
            ->sortBy(fn ($item) => $item->session_date.' '.$item->starts_at)->first();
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
        $hasQrChecks = Schema::hasTable('training_qr_verifications');
        return DB::table('training_roster as r')->join('training_sessions as s', 's.id', '=', 'r.session_id')
            ->whereIn('r.user_id', $students)
            ->when($verifiedOnly, fn ($q) => $q->whereNotNull('r.verified_at'))
            ->orderByDesc('s.session_date')->orderByDesc('s.starts_at')
            ->select(['r.*', 's.session_date', 's.title', 's.troupe_name', 's.venue', 's.starts_at', 's.ends_at',
                's.break_minutes', 's.closed_at', 's.certified_at'])
            ->when($hasQrChecks, self::includeQrVerification(...))
            ->when(Schema::hasTable('training_cancellations'), fn ($q) => $q
                ->leftJoin('training_cancellations as c', 'c.session_id', '=', 's.id')
                ->addSelect('c.cancelled_at')
                ->when($verifiedOnly, fn ($query) => $query->whereNull('c.session_id')))
            ->when($verifiedOnly && $hasQrChecks, fn ($q) => $q->whereNull('qr.roster_id'))
            ->get()
            ->map(fn ($row) => self::describe($row, $row));
    }

    private static function includeQrVerification($query): void
    {
        $query->leftJoin('training_qr_verifications as qr', 'qr.roster_id', '=', 'r.id')
            ->addSelect('qr.verified_at as qr_verified_at');
    }

    public static function canVerifyQrOnly(object $row, object $session): bool
    {
        return empty($session->cancelled_at) && $session->closed_at && !$session->trainer_id && !$session->certified_at && !$session->sheet_path
            && $row->scan_in && $row->scan_out && $row->scan_in_by && $row->scan_out_by
            && !$row->corrected_at && !$row->corrected_in && !$row->corrected_out
            && !$row->excused_at && !$row->returned_at && !$row->verified_at && empty($row->qr_verified_at)
            && $row->minutes > 0;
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

    /** Use the same mutually exclusive outcomes on every roster and student card. */
    public static function summary(Collection $rows): array
    {
        $totals = array_fill_keys(['attended', 'absent', 'excused', 'incomplete', 'pending', 'cancelled', 'minutes'], 0);
        foreach ($rows as $row) {
            $key = match ($row->label) {
                'Attended' => 'attended',
                'Absent' => 'absent',
                'Excused' => 'excused',
                'Cancelled' => 'cancelled',
                'Missing time in', 'Missing time out', 'Needs correction', 'For review' => 'incomplete',
                default => 'pending',
            };
            ++$totals[$key];
            if ($key === 'attended' && !empty($row->attendance_verified_at)) {
                $totals['minutes'] += $row->minutes;
            }
        }
        return $totals;
    }

    public static function describe(object $row, object $session): object
    {
        // Only verified_at on the original roster can support a stipend claim.
        $row->qr_verified_at ??= null;
        $row->attendance_verified_at = $row->qr_verified_at ?? $row->verified_at ?? null;
        $row->arrival = $row->corrected_in ?? ($row->scan_in ? substr($row->scan_in, 11) : null);
        $row->departure = $row->corrected_out ?? ($row->scan_out ? substr($row->scan_out, 11) : null);
        $row->minutes = $row->arrival && $row->departure
            ? self::minutes($session->starts_at, $session->ends_at, $row->arrival, $row->departure, $session->break_minutes)
            : 0;
        $cancelled = !empty($session->cancelled_at);
        if ($cancelled) {
            $row->minutes = 0;
            $row->attendance_verified_at = null;
        }
        $row->label = match (true) {
            $cancelled => 'Cancelled',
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
            'Cancelled', 'Expected', 'Excused', 'Checked in' => 'neutral',
            default => 'wait',
        };
        $row->times = ($row->arrival ? date('g:i A', strtotime($row->arrival)) : '—').' – '.
            ($row->departure ? date('g:i A', strtotime($row->departure)) : '—');
        return $row;
    }
}
