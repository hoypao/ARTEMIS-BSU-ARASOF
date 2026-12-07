<?php

namespace App\Support;

/** Document-grounded sample titles, not an official published event calendar. */
final class PolicyEventSamples
{
    public static function all(): array
    {
        return [
            'Buwan ng Wika Cultural Night' => [
                'title' => 'RPAG Culminating Performances',
                'description' => 'Performances by the Resident Performing Arts Group. Activity basis: Culture and Arts Manual, Appendix A, culminating activities and performances.',
            ],
            'Inter-Campus Folk Dance Festival' => [
                'title' => 'RPAG Folk Dance Festival',
                'description' => 'Folk dance presentations by student artists. Activity basis: Culture and Arts Manual, Article IV, Section 9(d), performances and festivals; folk dance is a recognized RPAG discipline.',
            ],
            'BANTOG: Cultural Excellence Awards Night' => [
                'title' => 'BANTOG: Natatanging Mag-aaral sa Larangan ng Kultura at Sining',
                'description' => 'Recognition of student achievements in culture and arts. Name basis: Culture and Arts Manual, Article VIII, Section 23. The annual awarding ceremony is described in Section 27; the application is covered by BatStateU-WI-OCA-10.',
            ],
            'Regional Folk Dance Competition 2026' => [
                'title' => 'Culture and Arts Competition: Folk Dance',
                'description' => 'Student artist participation in a folk dance competition. Activity basis: Culture and Arts Manual, Article XII, Sections 45-49, Culture and Arts Competition Participation. This is not a named regional competition from the documents.',
            ],
            'Student Artist Orientation and Enrollment Briefing' => [
                'title' => 'RPAG Orientation',
                'description' => 'Orientation for members of the Resident Performing Arts Group. Activity basis: Culture and Arts Manual, Appendix A, orientation.',
            ],
            'Inter-Campus Cultural Arts Competition 2026' => [
                'title' => 'Culture and Arts Competition Participation',
                'description' => 'Participation of student artists in culture and arts competitions. Activity basis: Culture and Arts Manual, Article XII, Sections 45-49. This is a sample competition, not a named inter-campus contest from the documents.',
            ],
            'RPAG General Rehearsal and Attendance Validation' => [
                'title' => 'RPAG Special Training: Rehearsal',
                'description' => 'Rehearsal for members of the Resident Performing Arts Group. Activity basis: Culture and Arts Manual, Appendix A, special training, and Article XII, Section 46, preparation and rehearsals.',
            ],
        ];
    }

    public static function description(array $sample): string
    {
        return $sample['description'].' Sample schedule for system demonstration; date, venue, and event status are not an official calendar supplied with the documents.';
    }
}
