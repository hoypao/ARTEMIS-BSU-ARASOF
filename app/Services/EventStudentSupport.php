<?php

namespace App\Services;

/** General manual guidance; event metadata never grants a personal benefit. */
final class EventStudentSupport
{
    public static function forEvent(array $event): array
    {
        $competition = stripos((string) ($event['event_type'] ?? ''), 'Competition') !== false;
        return [
            [
                'title' => 'Build your participation record',
                'text' => 'Your verified training and performances can support future benefit applications. Keep your supporting documents; registration alone is not proof of participation.',
            ],
            [
                'title' => 'Academic support',
                'text' => $competition
                    ? 'Represent the university with academic support. Official student representatives must coordinate the approved OCA notice with faculty for excused absences and make-up work.'
                    : 'Academic support may be available to authorized participants. Ask OCA and your faculty about excused absences and catch-up activities.',
            ],
        ];
    }

    /** Keep provenance in the stored sample record; use a short public summary. */
    public static function description(string $description): string
    {
        foreach (\App\Support\PolicyEventSamples::all() as $sample) {
            if (str_starts_with($description, $sample['description'])) {
                $summary = preg_split('/ (?:Activity|Name) basis:/', $sample['description'])[0];
                return $summary . (str_contains($description, 'Sample schedule')
                    ? ' Sample event: confirm the schedule with OCA.' : '');
            }
        }
        return $description;
    }
}
