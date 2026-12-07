<?php

namespace App\Services;

/** Display-only imagery; retain uploaded event photos and stored schedules. */
final class EventVisuals
{
    private const VERIFIED_COVERS = [
        'gad-nasugbu-commitment-wall-2026' => [
            'vaw-free-commitment-wall-2026.webp', 'Cover for the UNiTEd for a VAW-Free BatStateU Padlet',
            'Cover source · BatStateU ARASOF–Nasugbu GAD Office', true,
        ],
        'pssfns3-2026' => [
            'pssfns-3-poster.png', 'PSSFNS 3 poster featuring an illustrated coastal fishing community',
            'View full symposium poster', true,
        ],
        'bantog-pista-sa-nayon-pb-2026' => [
            'bantog-pista-sa-nayon-2026.webp', 'BANTOG 2026 Pista sa Nayon poster',
            'Poster · BatStateU Diwayanis Dance Theater', true,
        ],
        'reel-or-real-ddt-pb-2026' => [
            'reel-or-real-2026.webp', 'REEL OR REAL skills-based hiring event poster',
            'Poster · BatStateU Diwayanis Dance Theater', true, 'https://www.facebook.com/BatStateUDIWAYANIS/posts/1719988176798508/',
        ],
        'wikamalayan-ddt-pb-2026' => [
            'wikamalayan-2026.webp', 'WIKAMALAYAN 2026 poster for the cultural celebration at HEB Lobby',
            'Poster · BatStateU Diwayanis Dance Theater', true, 'https://www.facebook.com/BatStateUDIWAYANIS/posts/1713176354146357/',
        ],
        'isvsp-ddt-cultural-performance-pb-2026' => [
            'isvsp-diwayanis-2026.webp', 'Diwayanis poster for the 6th International Symposium of the Vacuum Society of the Philippines',
            'Poster · BatStateU Diwayanis Dance Theater', true, 'https://www.facebook.com/BatStateUDIWAYANIS/posts/1707051558092170/',
        ],
        '58th-commencement-nasugbu-2026' => [
            '58th-commencement-nasugbu-2026.webp', 'BatStateU 58th commencement livestream cover for the July 25 afternoon session in Nasugbu',
            'Livestream cover · Batangas State University', true,
        ],
        '123rd-charter-day-pb-2026' => [
            'batstateu-charter-day-2026-dance.webp', 'BatStateU Dance Company performing onstage at the 123rd Charter Day celebration',
            'Photo · Balisong Channel', false,
        ],
        'cegt-daegu-nasugbu-2026' => [
            'cegt-daegu-nasugbu-2026.webp', 'Participants at the cultural exchange between BatStateU ARASOF–Nasugbu and Daegu University',
            'Photo · The Fisherman / Ang SAGWAN', false,
        ],
    ];

    public static function forEvent(array $event): array
    {
        $type = strtolower((string) ($event['event_type'] ?? ''));
        $orientation = str_contains($type, 'orientation');
        $competition = str_contains($type, 'competition');
        $file = $orientation ? 'art-talk.jpg' : ($competition ? 'art-exhibit.jpg' : null);
        $invitation = $orientation
            ? 'Meet the community and learn how to get involved.'
            : ($competition ? 'Share your craft and build experience through participation.' : 'Experience campus culture and connect with fellow student artists.');
        if (($event['registration_mode'] ?? '') === 'closed') $invitation = 'Read the published event information and official source.';
        $image = (string) ($event['image_path'] ?? '');
        $representative = PublicFeedVisibility::isRescheduledSample($event) || $image === '';
        if (!$representative) {
            return ['image' => $image, 'alt' => (string) $event['title'], 'credit' => '', 'source' => '', 'poster' => false, 'invitation' => $invitation];
        }
        $sourceKey = (string) ($event['source_key'] ?? '');
        if (isset(self::VERIFIED_COVERS[$sourceKey])) {
            $cover = self::VERIFIED_COVERS[$sourceKey];
            [$filename, $alt, $credit, $poster] = $cover;
            $url = APP_URL . '/assets/images/events/' . $filename;
            return [
                'image' => $url,
                'alt' => $alt,
                'credit' => $credit,
                'source' => $sourceKey === 'pssfns3-2026' ? $url : ($cover[4] ?? $event['source_url'] ?? $url),
                'poster' => $poster,
                'invitation' => $invitation,
            ];
        }
        if ($sourceKey !== '') {
            return ['image' => null, 'alt' => '', 'credit' => '', 'source' => '', 'poster' => false, 'invitation' => $invitation];
        }
        return [
            'image' => APP_URL . ($file ? '/assets/images/events/' . $file : '/assets/images/familypic.jpg'),
            'alt' => $orientation ? 'Students attending a BatStateU art talk'
                : ($competition ? 'BatStateU students at an art exhibit' : 'BatStateU ARASOF-Nasugbu campus cultural community'),
            'credit' => $file ? 'Photo: BatStateU CSD · Representative image' : 'ARTEMIS campus photo · Representative image',
            'source' => $file ? 'https://dev-sustainability.batstate-u.edu.ph/2023/04/12/batstateu-the-neu-hosts-art-talk-and-exhibit-in-its-120th-founding-anniversary/' : APP_URL . '/assets/images/familypic.jpg',
            'poster' => false,
            'invitation' => $invitation,
        ];
    }
}
