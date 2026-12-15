<?php

namespace App\Services;

final class EventRegistration
{
    public const PRACTICE_SOURCE_KEY = 'cegt-daegu-nasugbu-2026';
    public const BANTOG_PRACTICE_SOURCE = 'bantog-pista-sa-nayon-pb-2026';
    public const DEFENSE_FEATURED_SOURCE = self::BANTOG_PRACTICE_SOURCE;
    public const PRACTICE_END_DATE = '2026-12-25';
    private const ORIGINAL_DEFENSE_END_DATE = '2026-12-20';
    private const ARCHIVE_PRACTICE_END_DATE = '2026-12-12';
    private const OPEN_ARTS_DAY_SOURCE = 'artemis-open-arts-day-2026';
    private const OPEN_ARTS_DAY_RSVP_DEADLINES = [
        '2026-12-21' => self::ORIGINAL_DEFENSE_END_DATE,
        '2026-12-26' => self::PRACTICE_END_DATE,
    ];
    public const DEFENSE_SAMPLE_SOURCES = [
        'artemis-defense-visual-arts-gallery-2026',
        'artemis-defense-stage-workshop-2026',
        'artemis-defense-vocal-practice-2026',
        'artemis-defense-folk-dance-workshop-2026',
    ];
    public const PRACTICE_SOURCES = [
        self::PRACTICE_SOURCE_KEY,
        self::DEFENSE_FEATURED_SOURCE,
        'reel-or-real-ddt-pb-2026',
        'wikamalayan-ddt-pb-2026',
        'isvsp-ddt-cultural-performance-pb-2026',
        'tuloy-be-a-borbonian-2026',
        '123rd-charter-day-pb-2026',
        'paskong-red-spartans-pb-2019',
        'strasuc-caf-closing-pb-2022',
        'pssfns3-2026',
        'nbdb-book-nook-visit-nasugbu-2026',
        'steam-library-book-fair-pb-2026',
        '58th-commencement-nasugbu-2026',
        ...self::DEFENSE_SAMPLE_SOURCES,
    ];

    public static function practiceWindowIsOpen(?array $event = null): bool
    {
        $today = now('Asia/Manila')->toDateString();
        if ($event === null) {
            return $today <= self::PRACTICE_END_DATE;
        }
        if (!self::isDefenseSample($event)) {
            return app()->isLocal() && $today <= self::ARCHIVE_PRACTICE_END_DATE;
        }

        // Recognize both schedules while the hosted records are being updated.
        $end = $event['event_end_date'] ?? $event['event_date'] ?? '';
        return (app()->isLocal() || in_array($end, [self::ORIGINAL_DEFENSE_END_DATE, self::PRACTICE_END_DATE], true))
            && $today <= $end && $today <= self::PRACTICE_END_DATE;
    }

    public static function isDefenseSample(array $event): bool
    {
        return in_array($event['source_key'] ?? null, self::DEFENSE_SAMPLE_SOURCES, true);
    }

    public static function practiceRequiresRpag(array $event): bool
    {
        return ($event['source_key'] ?? null) === self::BANTOG_PRACTICE_SOURCE;
    }

    public static function canPractice(array $event, bool $hasActiveRpagMembership = false): bool
    {
        $status = $event['status'] ?? '';
        $eligibleStatus = self::isDefenseSample($event)
            ? in_array($status, ['Upcoming', 'Ongoing'], true)
            : $status === 'Completed';

        return self::practiceWindowIsOpen($event)
            && in_array($event['source_key'] ?? null, self::PRACTICE_SOURCES, true)
            && $eligibleStatus
            && ($event['registration_mode'] ?? null) === 'closed'
            && (!self::practiceRequiresRpag($event) || $hasActiveRpagMembership)
            && PublicFeedVisibility::event($event);
    }

    public static function registrationDeadline(array $event): ?string
    {
        if (($event['registration_mode'] ?? '') === 'internal') {
            if (($event['source_key'] ?? '') !== self::OPEN_ARTS_DAY_SOURCE) {
                return null;
            }

            return self::OPEN_ARTS_DAY_RSVP_DEADLINES[$event['event_date'] ?? ''] ?? self::ORIGINAL_DEFENSE_END_DATE;
        }
        if (self::isDefenseSample($event)) {
            return min(self::PRACTICE_END_DATE, $event['event_end_date'] ?? $event['event_date'] ?? self::PRACTICE_END_DATE);
        }
        return in_array($event['source_key'] ?? null, self::PRACTICE_SOURCES, true)
            ? self::ARCHIVE_PRACTICE_END_DATE : null;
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
        $deadline = self::registrationDeadline($event);
        if ($deadline !== null && $today > $deadline) return 'The RSVP deadline has passed.';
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

    public static function sourceUrl(array $event): ?string
    {
        $url = $event['source_url'] ?? null;
        if ($url === null || !preg_match('~^https?://~i', $url)) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH);
        return is_string($path) && str_ends_with(strtolower($path), '.pdf')
            ? explode('#', $url, 2)[0]
            : $url;
    }

    public static function externalJoinUrl(array $event, string $today): ?string
    {
        $url = self::sourceUrl($event) ?? '';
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
