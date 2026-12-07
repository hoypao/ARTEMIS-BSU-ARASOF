<?php

namespace App\Services;

final class EventRegistration
{
    public const PRACTICE_SOURCE_KEY = 'cegt-daegu-nasugbu-2026';
    public const DEFENSE_FEATURED_SOURCE = 'bantog-pista-sa-nayon-pb-2026';
    public const PRACTICE_END_DATE = '2026-12-10';
    public const PRACTICE_SOURCES = [
        self::PRACTICE_SOURCE_KEY,
        self::DEFENSE_FEATURED_SOURCE,
        'reel-or-real-ddt-pb-2026',
        'wikamalayan-ddt-pb-2026',
        'isvsp-ddt-cultural-performance-pb-2026',
        'nbdb-book-nook-visit-nasugbu-2026',
        'tuloy-be-a-borbonian-2026',
        'steam-library-book-fair-pb-2026',
        '58th-commencement-nasugbu-2026',
        '123rd-charter-day-pb-2026',
    ];

    public static function canPractice(array $event): bool
    {
        return app()->isLocal()
            && now('Asia/Manila')->toDateString() <= self::PRACTICE_END_DATE
            && in_array($event['source_key'] ?? null, self::PRACTICE_SOURCES, true)
            && $event['status'] === 'Completed'
            && $event['registration_mode'] === 'closed'
            && PublicFeedVisibility::event($event);
    }

    public static function practiceSessionKey(int $userId, string $source): string
    {
        // Keep the original exchange practice state for sessions already in use.
        return $source === self::PRACTICE_SOURCE_KEY
            ? "event_rsvp_practice.{$userId}"
            : "event_rsvp_practice.events.{$userId}.{$source}";
    }

    public static function closedReason(array $event, ?string $today = null): ?string
    {
        $mode = $event['registration_mode'] ?? 'internal';
        if ($mode === 'closed') return ($event['registration_note'] ?? '') ?: 'Registration for this event is closed.';
        $now = now();
        $today ??= $now->toDateString();
        if ($mode === 'external') {
            if (self::externalWindowEnded($event, $today)) return 'The organizer’s participation window has closed.';
            return ($event['registration_note'] ?? '') ?: 'Participation is handled by the organizer. Review the official source.';
        }
        $eventDate = $event['event_date'] ?? '9999-12-31';
        $eventTime = $event['event_time'] ?? '';
        $alreadyStartedToday = $eventDate === $today && $today === $now->toDateString()
            && $eventTime !== '' && $eventTime <= $now->toTimeString();
        if ($eventDate < $today || $alreadyStartedToday) return 'This event has already started or ended. New RSVP is closed.';
        if (($event['status'] ?? '') !== 'Upcoming') return 'RSVP is available only while the event is Upcoming.';
        return null;
    }

    public static function externalWindowEnded(array $event, string $today): bool
    {
        return ($event['registration_mode'] ?? null) === 'external'
            && in_array($event['status'], ['Upcoming', 'Ongoing', 'Completed'], true)
            && ($event['event_end_date'] ?? $event['event_date']) < $today;
    }

    public static function externalJoinUrl(array $event, string $today): ?string
    {
        $url = $event['source_url'] ?? '';
        if (($event['registration_mode'] ?? null) !== 'external'
            || !in_array($event['status'], ['Upcoming', 'Ongoing'], true)
            || $event['event_date'] > $today
            || self::externalWindowEnded($event, $today)
            || !filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return null;
        }
        return $url;
    }
}
