<?php

namespace App\Services;

/** Present the two imported manual references as guides, rather than dated news. */
final class PublicNoticeGuide
{
    public static function fromAnnouncement(array $notice): ?array
    {
        $key=($notice['tag']??'').'|'.($notice['title']??'');
        return match ($key) {
            'Program information|HULMAHAN: Culture and Arts Training Program' => [
                'title'=>'HULMAHAN training',
                'summary'=>'Explore music, dance, theater, film, and visual arts.',
                'body'=>'HULMAHAN is the year-round Culture and Arts Training Program. It includes auditions, orientation, regular and special training, and culminating performances. Confirm session dates and availability with OCA.',
                'source'=>'Culture and Arts Development Manual, Article IV Section 10 and Appendix A, pages 15 and 46–48.',
                'action'=>'Explore training programs', 'url'=>route('events', ['focus' => 'programs']),
            ],
            'Stipend guide|Student stipend: eligibility and supporting evidence' => [
                'title'=>'Student stipend guide',
                'summary'=>'Understand eligibility, participation records, and approvals.',
                'body'=>'Qualified members of an official Resident Performing Arts Group may receive PHP 60 per hour for regular training, special training, and actual performances. Each claim needs verified participation and the required approvals. Check eligibility and application availability with OCA.',
                'source'=>'Culture and Arts Development Manual, Article IX Section 29, page 36; BatStateU-WI-OCA-05.',
                'action'=>null, 'url'=>null,
            ],
            default=>null,
        };
    }
}
