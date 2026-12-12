<?php

namespace App\Services;

/** Display-only imagery; retain uploaded event photos and stored schedules. */
final class EventVisuals
{
    private const EVENT_COVERS = [
        'artemis-defense-vocal-practice-2026' => [
            'rpag-music-voice-training.webp', 'A studio microphone and keyboards used for music recording',
            'Representative photo · TStudio_lv on Unsplash', false,
            'https://unsplash.com/photos/a-recording-studio-with-a-microphone-and-keyboard-gGhHU8Ji7Gs',
        ],
        'artemis-defense-folk-dance-workshop-2026' => [
            'kapeng-barako-dance-batstateu-lipa.jpg', 'BatStateU Lipa performers dancing in yellow and red costumes',
            'Representative photo · James Riv Jopia, The APEX', false,
            'https://cdnc.heyzine.com/files/uploaded/028da16ffd1bf7b1d497fa0eeec6bf81914d0583.pdf',
        ],
        'artemis-defense-stage-workshop-2026' => [
            'art-talk.jpg', 'An artist speaking to BatStateU students at an art talk',
            'Representative photo · BatStateU Center for Sustainable Development', false,
            'https://dev-sustainability.batstate-u.edu.ph/2023/04/12/batstateu-the-neu-hosts-art-talk-and-exhibit-in-its-120th-founding-anniversary/',
        ],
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
        'nbdb-book-nook-visit-nasugbu-2026' => [
            'batstateu-arasof-nasugbu-campus.webp', 'Entrance to the BatStateU ARASOF–Nasugbu campus',
            'Campus photo · Batstateupr (CC BY-SA 4.0)', false,
            'https://commons.wikimedia.org/wiki/File:BB3_-_ARASOF_Nasugbu.jpg',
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
        'tuloy-be-a-borbonian-2026' => [
            'batstateu-campus-life-students.webp', 'BatStateU students gathered by a campus fountain',
            'Campus life photo · Batangas State University', false,
            'https://batstateu.edu.ph/campus-life/',
        ],
        'steam-library-book-fair-pb-2026' => [
            'batstateu-pablo-borbon-steam-library.webp', 'Exterior of the STEAM Library at BatStateU Pablo Borbon',
            'Venue photo · BatStateU Chronicle', false,
            'https://batstateu.edu.ph/wp-content/uploads/2022/07/Vol.-VII-No.-2-April-June-2021.pdf',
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
        'strasuc-caf-closing-pb-2022' => [
            'strasuc-caf-2022.webp', 'The 2022 STRASUC Festival King and Queen posing with their trophies',
            'Festival photo · The Kingfisher / ONE SLSU', false,
            'https://www.slsu.edu.ph/wp-content/uploads/2023/05/President%20Corner/ONE%20SLSU%20magazine%20issue%204_compressed.pdf#page=29',
        ],
        'paskong-red-spartans-pb-2019' => [
            'paskong-red-spartans-2019.webp', 'The BatStateU Band performing beside the Tree of Faith during Paskong Red Spartans',
            'Photo · Roland R. Reyes, The LATHE', false,
            'https://pubhtml5.com/gbub/cpxd/basic/',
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
        if (EventRegistration::isDefenseSample($event)) $invitation = 'Sample activity for the ARTEMIS defense.';
        $image = (string) ($event['image_path'] ?? '');
        $representative = PublicFeedVisibility::isRescheduledSample($event) || $image === '';
        if (!$representative) {
            return ['image' => $image, 'alt' => (string) $event['title'], 'credit' => '', 'source' => '', 'poster' => false, 'invitation' => $invitation];
        }
        $sourceKey = (string) ($event['source_key'] ?? '');
        $sourceKey = match ($sourceKey) {
            'defense-preview-folk-dance-2026' => 'artemis-defense-folk-dance-workshop-2026',
            'defense-preview-stage-workshop-2026' => 'artemis-defense-stage-workshop-2026',
            default => $sourceKey,
        };
        if (isset(self::EVENT_COVERS[$sourceKey])) {
            $cover = self::EVENT_COVERS[$sourceKey];
            [$filename, $alt, $credit, $poster] = $cover;
            $url = APP_URL . '/assets/images/events/' . $filename;
            return [
                'image' => $url,
                'alt' => $alt,
                'credit' => $credit,
                'source' => $sourceKey === 'pssfns3-2026' ? $url : ($cover[4] ?? EventRegistration::sourceUrl($event) ?? $url),
                'poster' => $poster,
                'invitation' => $invitation,
            ];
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
