<?php

namespace App\Support;

/** Published training components, never a claim that a dated session is scheduled. */
final class CulturalProgramReference
{
    public const DOCUMENT = 'Culture-and-Arts-Manual_PDF (1).pdf';
    public const SHA256 = '4479a1f7a3036866719785fea9e4dd138aa1ea6ca353da3f132048fe86e99bfa';
    public const REFERENCE = 'Culture and Arts Development Manual, Appendix A, printed pages 46-48 (PDF pages 58-60)';

    public static function all(): array
    {
        return [
            ['program_code' => 'hulmahan-music', 'title' => 'Music', 'icon' => 'music-2',
                'description' => 'Develop musical skills, music theory, composition, and vocal techniques. Practice collaboration and prepare for musical presentations.'],
            ['program_code' => 'hulmahan-dance', 'title' => 'Dance', 'icon' => 'activity',
                'description' => 'Develop skills in folkloric, modern, and contemporary dance. Prepare for productions, performances, and competitions with a resident cultural group.'],
            ['program_code' => 'hulmahan-theater', 'title' => 'Theater', 'icon' => 'drama',
                'description' => 'Build acting skills, confidence, endurance, and performance technique. Identify strengths and development goals while learning with other theater performers.'],
            ['program_code' => 'hulmahan-film', 'title' => 'Film', 'icon' => 'clapperboard',
                'description' => 'Explore film production, acting, and directing. Learn cast and crew responsibilities, production techniques, and ways to work through creative challenges.'],
            ['program_code' => 'hulmahan-visual-arts', 'title' => 'Visual Arts', 'icon' => 'palette',
                'description' => 'Develop creativity, technical skills, and an individual artistic style. Set goals and improve proficiency in your chosen medium or technique.'],
        ];
    }
}
