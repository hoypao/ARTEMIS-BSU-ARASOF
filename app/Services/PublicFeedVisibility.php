<?php

namespace App\Services;

final class PublicFeedVisibility
{
    private static function isSample(array $record): bool
    {
        $title = (string) ($record['title'] ?? '');
        $content = (string) ($record['description'] ?? $record['content'] ?? '');
        return (bool) preg_match('/^\s*\[?(?:UAT|TEST|DEMO|VALIDATION|SAMPLE)\b/i', $title)
            || (bool) preg_match('/sample schedule|sample event|sample competition|system demonstration|(?:local|permanent) (?:UAT|validation) record/i', $content);
    }

    public static function announcement(array $record): bool
    {
        if (($record['audience'] ?? '') !== 'All Students' || self::isSample($record) || self::isRetiredPathfitAnnouncement($record)) {
            return false;
        }
        // Legacy reminders have no recipient field. Never publish them as general notices.
        return !preg_match('/action required|missing document|correction required|application update/i', (string) ($record['tag'] ?? '') . ' ' . $record['title'])
            && !preg_match('/\bAPP-[A-Z0-9]+(?:-[A-Z0-9]+)+\b/i', $record['title'] . ' ' . $record['content']);
    }

    public static function event(array $record): bool
    {
        $status = $record['status'] ?? '';
        if ($status === 'Planning'
            || ($status === 'Cancelled' && empty($record['publish_at']))
            || (!empty($record['publish_at']) && $record['publish_at'] > now()->toDateTimeString())) {
            return false;
        }
        if (EventRegistration::isDefenseSample($record)) {
            return EventRegistration::practiceWindowIsOpen($record);
        }
        return !self::isSample($record) || self::isRescheduledSample($record);
    }

    /** Legacy application reminders have no recipient field; match their reference to the owner. */
    public static function studentAnnouncement(array $record, array $ownedApplicationCodes, bool $hasActiveRpagMembership = false): bool
    {
        $audience = $record['audience'] ?? '';
        if (self::isSample($record) || self::isRetiredPathfitAnnouncement($record)
            || !in_array($audience, ['All Students', 'Cultural Artists', 'Active Members'], true)
            || ($audience === 'Active Members' && !$hasActiveRpagMembership)) {
            return false;
        }
        $text = ($record['title'] ?? '') . ' ' . ($record['content'] ?? '');
        preg_match_all('/\bAPP-[A-Z0-9]+(?:-[A-Z0-9]+)+\b/i', $text, $matches);
        if ($matches[0]) {
            return !array_diff(array_map('strtoupper', $matches[0]), array_map('strtoupper', $ownedApplicationCodes));
        }
        return !preg_match('/action\s*required|missing document|correction required|application update|application decision/i', ($record['tag'] ?? '') . ' ' . $text);
    }

    private static function isRetiredPathfitAnnouncement(array $record): bool
    {
        return !portal_role_is_active('pathfit_faculty')
            && strcasecmp(trim($record['title'] ?? ''), 'PATHFit Exemption Applications Accepted') === 0;
    }
    public static function isRescheduledSample(array $record): bool
    {
        $titles = array_column(\App\Support\PolicyEventSamples::all(), 'title');
        return in_array($record['title'] ?? '', $titles, true)
            && str_contains((string) ($record['description'] ?? ''), 'Updated sample schedule:');
    }
}
