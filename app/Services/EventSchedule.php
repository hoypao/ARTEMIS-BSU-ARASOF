<?php

namespace App\Services;

final class EventSchedule
{
    public const QR_TIME_IN = 'Valid RSVP and eligibility checks passed.';
    public const QR_TIME_OUT = 'QR time-out recorded.';

    public static function isAttendanceDate(array $event, string $today): bool
    {
        return in_array($event['status'], ['Upcoming', 'Ongoing'], true)
            && $today >= $event['event_date']
            && !self::needsCloseout($event, $today);
    }

    public static function needsCloseout(array $event, string $today): bool
    {
        return in_array($event['status'], ['Upcoming', 'Ongoing'], true)
            && max($event['event_date'], $event['event_end_date'] ?? $event['event_date']) < $today;
    }

    public static function campusLabel(array $event): string
    {
        $location=trim((string)($event['location']??''));
        if (str_contains($location,'ARASOF-Nasugbu')) return 'ARASOF–Nasugbu';
        if (str_contains($location,'Pablo Borbon')) return 'Pablo Borbon';
        return $location?:'Venue to be announced';
    }

    public static function dateLabel(array $event): string
    {
        $start=\Illuminate\Support\Carbon::parse($event['event_date']);
        $end=\Illuminate\Support\Carbon::parse($event['event_end_date']??$event['event_date']);
        if ($start->isSameDay($end)) return $start->format('F j, Y');
        if ($start->format('Y-m')===$end->format('Y-m')) return $start->format('F j').'–'.$end->format('j, Y');
        if ($start->year===$end->year) return $start->format('M j').' – '.$end->format('M j, Y');
        return $start->format('M j, Y').' – '.$end->format('M j, Y');
    }

    /** Upcoming activities first; keep previous records in a useful recent-first archive. */
    public static function ordered(array $events, string $today): array
    {
        usort($events, function ($a, $b) use ($today) {
            $aUpcoming = in_array($a['status'], ['Upcoming', 'Ongoing'], true) && !self::needsCloseout($a, $today);
            $bUpcoming = in_array($b['status'], ['Upcoming', 'Ongoing'], true) && !self::needsCloseout($b, $today);

            // The published calendar reads forward; its archive reads backward.
            // This keeps the nearest upcoming schedule at the top, then the most
            // recently completed activity immediately after it.
            if ($aUpcoming !== $bUpcoming) {
                return $aUpcoming ? -1 : 1;
            }
            if ($aUpcoming && $a['status'] !== $b['status']) {
                return $a['status'] === 'Ongoing' ? -1 : 1;
            }

            $aDate = $aUpcoming
                ? $a['event_date']
                : ($a['event_end_date'] ?? $a['event_date']);
            $bDate = $bUpcoming
                ? $b['event_date']
                : ($b['event_end_date'] ?? $b['event_date']);
            $dateOrder = strcmp($aDate, $bDate);

            if ($dateOrder !== 0) {
                return $aUpcoming ? $dateOrder : -$dateOrder;
            }

            $timeOrder = strcmp($a['event_time'] ?? '', $b['event_time'] ?? '');
            if ($timeOrder !== 0) {
                return $aUpcoming ? $timeOrder : -$timeOrder;
            }

            return $aUpcoming
                ? ((int) $a['event_id'] <=> (int) $b['event_id'])
                : ((int) $b['event_id'] <=> (int) $a['event_id']);
        });
        return $events;
    }
}
