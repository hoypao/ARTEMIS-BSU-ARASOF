<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class LandingGallery
{
    public const KEY = 'landing_about_gallery';
    public const MAX_IMAGES = 12;

    public function items(): array
    {
        return $this->decode(DB::table('settings')->where('setting_key', self::KEY)->value('setting_value'));
    }

    public function publicItems(): array
    {
        $items = $this->items();
        if ($items) return $items;
        return [
            [
                'id' => 'kapeng-barako-dance',
                'url' => APP_URL . '/assets/images/events/kapeng-barako-dance-batstateu-lipa.jpg',
                'caption' => 'Kapeng Barako dance at BatStateU’s 120th anniversary celebration in Lipa',
                'alt' => 'BatStateU Lipa performers dancing outdoors in yellow and red costumes and straw hats',
                'source_label' => 'Photo by James Riv Jopia · The APEX',
                'source_url' => 'https://cdnc.heyzine.com/files/uploaded/028da16ffd1bf7b1d497fa0eeec6bf81914d0583.pdf#page=2',
            ],
            [
                'id' => 'dangal-exhibit',
                'url' => APP_URL . '/assets/images/events/art-exhibit.jpg',
                'caption' => 'Dangal art exhibit at BatStateU’s 120th founding anniversary',
                'alt' => 'BatStateU students standing in front of paintings at the Dangal exhibit',
                'source_label' => 'Photo source · BatStateU Center for Sustainable Development',
                'source_url' => 'https://dev-sustainability.batstate-u.edu.ph/2023/04/12/batstateu-the-neu-hosts-art-talk-and-exhibit-in-its-120th-founding-anniversary/',
            ],
            [
                'id' => 'batstateu-investiture',
                'url' => APP_URL . '/assets/images/familypic.jpg',
                'caption' => 'BatStateU performers at the National Engineering University declaration and investiture',
                'alt' => 'Performers in traditional dress gathered onstage at the BatStateU declaration and investiture ceremony',
                'source_label' => 'Event source · BatStateU press release',
                'source_url' => 'https://batstateu.edu.ph/wp-content/uploads/2022/07/PRESS-RELEASE-Batangas-State-University-poised-to-lead-Philippine-Engineering-Renaissance.pdf#page=1',
            ],
            [
                'id' => 'batstateu-charter-day-dance',
                'url' => APP_URL . '/assets/images/events/batstateu-charter-day-2026-dance.webp',
                'caption' => 'BatStateU Dance Company at the 123rd Charter Day celebration',
                'alt' => 'BatStateU Dance Company performers dancing onstage under red and white lights at Pablo Borbon',
                'source_label' => 'Photo source · Balisong Channel',
                'source_url' => 'https://balisongchannel.com/2026/04/13/batstateu-ipinagdiwang-ang-123rd-charter-day-2026-core-program-inilunsad/',
            ],
            [
                'id' => 'dangal-art-talk',
                'url' => APP_URL . '/assets/images/events/art-talk.jpg',
                'caption' => 'BatStateU students attending the Dangal art talk',
                'alt' => 'An artist speaking to a room of BatStateU students during the Dangal art talk',
                'source_label' => 'Photo source · BatStateU Center for Sustainable Development',
                'source_url' => 'https://dev-sustainability.batstate-u.edu.ph/2023/04/12/batstateu-the-neu-hosts-art-talk-and-exhibit-in-its-120th-founding-anniversary/',
            ],
            [
                'id' => 'lipa-international-coffee-hour',
                'url' => APP_URL . '/assets/images/events/batstateu-lipa-international-coffee-hour.jpg',
                'caption' => 'BatStateU Lipa’s International Coffee Hour for United Nations Day',
                'alt' => 'BatStateU Lipa students, faculty, and cultural exchange guests posing together in an auditorium',
                'source_label' => 'Photo source · The APEX',
                'source_url' => 'https://cdnc.heyzine.com/files/uploaded/028da16ffd1bf7b1d497fa0eeec6bf81914d0583.pdf#page=5',
            ],
        ];
    }

    public function mutate(callable $change): array
    {
        return DB::transaction(function () use ($change) {
            DB::table('settings')->insertOrIgnore(['setting_key' => self::KEY, 'setting_value' => '[]']);
            $row = DB::table('settings')->where('setting_key', self::KEY)->lockForUpdate()->first();
            $items = array_values($change($this->decode($row->setting_value)));
            DB::table('settings')->where('setting_key', self::KEY)->update(['setting_value' => json_encode($items, JSON_THROW_ON_ERROR)]);
            return $items;
        });
    }

    public function url(array $item): string
    {
        return APP_URL . '/' . $item['path'];
    }

    private function decode(?string $json): array
    {
        $data = json_decode($json ?: '[]', true);
        if (!is_array($data)) return [];
        return array_values(array_filter($data, static fn ($item) => is_array($item)
            && preg_match('/^[a-f0-9]{32}$/', (string) ($item['id'] ?? ''))
            && preg_match('#^uploads/landing-gallery/[a-f0-9]{32}\.(?:jpg|png|webp)$#', (string) ($item['path'] ?? ''))
            && is_string($item['caption'] ?? null)));
    }
}
