<?php

namespace Tests\Unit;

use App\Services\AuditionIntelligenceService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class AuditionIntelligenceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Rule/extractor tests must not depend on whichever model the developer runs.
        config([
            'artemis.audition_intelligence.ollama_enabled' => false,
            'artemis.audition_intelligence.video_ai_enabled' => false,
            'artemis.audition_intelligence.video_ai_provider' => 'ollama',
            'artemis.document_screening.ocr_provider' => 'local',
        ]);
        Http::preventStrayRequests();
    }

    public function test_text_pdf_resume_is_read_without_an_external_executable(): void
    {
        config(['artemis.audition_intelligence.pdftotext_path' => '', 'artemis.audition_intelligence.ollama_enabled' => false]);
        $path = tempnam(sys_get_temp_dir(), 'artemis-pdf-');
        rename($path, $path .= '.pdf');
        $stream = 'BT /F1 12 Tf 72 720 Td (Dance performer and choir singer) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";
        file_put_contents($path, $pdf);
        try {
            $result = app(AuditionIntelligenceService::class)->analyzeResume($path, [
                ['category_id' => 1, 'name' => 'Contemporary Dance'], ['category_id' => 2, 'name' => 'Choir'],
            ]);
            $this->assertTrue($result['findings']['textAvailable']);
            $this->assertSame('local-php-pdf-v1', $result['engine']);
            $this->assertCount(2, $result['findings']['detectedTalents']);
        } finally {
            @unlink($path);
        }
    }

    public function test_malformed_pdf_is_returned_for_human_review(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'artemis-bad-pdf-');
        rename($path, $path .= '.pdf');
        file_put_contents($path, 'This is not a PDF.');
        try {
            $result = app(AuditionIntelligenceService::class)->analyzeResume($path, []);
            $this->assertSame('Resume text unavailable', $result['status']);
            $this->assertFalse($result['findings']['textAvailable']);
        } finally {
            @unlink($path);
        }
    }

    public function test_matching_does_not_mistake_substrings_for_talent_words(): void
    {
        config(['artemis.audition_intelligence.ollama_enabled' => false]);
        $result = app(AuditionIntelligenceService::class)->analyzeResume('not-a-file.pdf', [
            ['category_id' => 1, 'name' => 'Music'], ['category_id' => 2, 'name' => 'Theater'],
        ], 'I monitor network bandwidth and visit the cathedral.');
        $this->assertEmpty($result['findings']['detectedTalents']);
    }

    public function test_resume_can_suggest_multiple_official_talent_categories(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'artemis-resume-').'.docx';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE) === true);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="urn:test"><w:body><w:p><w:r><w:t>Dance performer and choir singer with choreography and vocal experience</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        try {
            $result = app(AuditionIntelligenceService::class)->analyzeResume($path, [
                ['category_id' => 1, 'name' => 'Contemporary Dance'],
                ['category_id' => 2, 'name' => 'Choir'],
                ['category_id' => 3, 'name' => 'Visual Arts'],
            ]);
            $names = array_column($result['findings']['detectedTalents'], 'category');
            $this->assertContains('Contemporary Dance', $names);
            $this->assertContains('Choir', $names);
            $this->assertNotContains('Visual Arts', $names);
            $this->assertSame('Analyzed', $result['status']);
        } finally {
            @unlink($path);
        }
    }

    public function test_mp4_duration_is_verified_without_inventing_a_performance_decision(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'artemis-video-').'.mp4';
        $payload = "\0\0\0\0".pack('N4', 0, 0, 1000, 65000);
        $mvhd = pack('N', 8 + strlen($payload)).'mvhd'.$payload;
        $moov = pack('N', 8 + strlen($mvhd)).'moov'.$mvhd;
        file_put_contents($path, $moov);

        try {
            $service = app(AuditionIntelligenceService::class);
            $this->assertSame(65.0, $service->videoDurationSeconds($path));
            $result = $service->inspectDanceVideo($path);
            $this->assertSame('AI processing error', $result['status']);
            $this->assertStringContainsString('OCA decides admission', $result['findings']['signals'][1]['message']);
        } finally {
            @unlink($path);
        }
    }

    public function test_short_dance_video_is_accepted_without_a_duration_minimum(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'artemis-short-video-').'.mp4';
        $payload = "\0\0\0\0".pack('N4', 0, 0, 1000, 30000);
        $mvhd = pack('N', 8 + strlen($payload)).'mvhd'.$payload;
        file_put_contents($path, pack('N', 8 + strlen($mvhd)).'moov'.$mvhd);

        try {
            config(['artemis.audition_intelligence.video_ai_enabled' => false]);
            $result = app(AuditionIntelligenceService::class)->inspectDanceVideo($path);
            $this->assertSame('AI processing error', $result['status']);
            $this->assertSame(30.0, $result['duration']);
            $this->assertStringContainsString('does not impose a performance-duration minimum', $result['findings']['signals'][0]['message']);
        } finally {
            @unlink($path);
        }
    }

    public function test_local_vision_model_returns_an_advisory_dance_rubric_not_a_decision(): void
    {
        config([
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.video_ai_model' => 'llama3.2-vision:test',
            'artemis.audition_intelligence.ollama_url' => 'http://127.0.0.1:11434',
        ]);
        Http::fakeSequence('http://127.0.0.1:11434/api/generate')
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'competent', 'evidence' => 'The arms extend evenly at shoulder height.'],
                ['criterion' => 'technique', 'level' => 'exceptional', 'evidence' => 'Both elbows stay aligned during the reach.'],
                ['criterion' => 'coordination', 'level' => 'strong', 'evidence' => 'The left arm counters the extended right leg.'],
                ['criterion' => 'stage_presence', 'level' => 'exceptional', 'evidence' => 'The camera places the dancer centrally.'],
            ]])])
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'developing', 'evidence' => 'One knee bends inward during the landing.'],
                ['criterion' => 'coordination', 'level' => 'strong', 'evidence' => 'Both arms align with the bent right knee.'],
                ['criterion' => 'stage_presence', 'level' => 'competent', 'evidence' => 'The torso faces outward during the outward reach.'],
            ]])])
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'coordination', 'level' => 'exceptional', 'evidence' => 'Both arms align with the bent right knee! This suggests exceptional coordination.'],
                ['criterion' => 'stage_presence', 'level' => 'limited', 'evidence' => 'The dancer is standing in a neutral pose with arms slightly extended.'],
                ['criterion' => 'stage_presence', 'level' => 'exceptional', 'evidence' => 'The chest faces forward during a simple step.'],
            ]])]);
        $frame = tempnam(sys_get_temp_dir(), 'artemis-frame-').'.jpg';
        file_put_contents($frame, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EB//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/EB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EB//2Q=='));

        $second = tempnam(sys_get_temp_dir(), 'artemis-frame-');
        $third = tempnam(sys_get_temp_dir(), 'artemis-frame-');
        file_put_contents($second, 'second mock frame');
        file_put_contents($third, 'third mock frame');

        try {
            $service = app(AuditionIntelligenceService::class);
            $static = $service->scoreDanceFrames([$frame, $frame], 24.17);
            $this->assertSame(1, $static['frameCount']);
            $this->assertEmpty($static['rubricScores'] ?? []);
            $dark = $service->scoreDanceFrames([null, null], 24.17);
            $this->assertSame(0, $dark['frameCount']);
            $this->assertEmpty($dark['rubricScores'] ?? []);
            Http::assertNothingSent();

            $result = $service->scoreDanceFrames([$frame, $frame.'.missing', $second, $third], 24.17, 1.90);
            $this->assertNotNull($result);
            $this->assertNull($result['score']);
            $this->assertSame(['technique' => 11.0, 'coordination' => 13.0, 'stage_presence' => 13.0], $result['rubricScores']);
            $techniqueObservations = array_filter($result['observations'], fn ($item) => $item['criterion'] === 'technique');
            $this->assertSame([4.921, 17.006], array_column($techniqueObservations, 'timestampSeconds'));
            $this->assertCount(6, $result['observations']);
            $this->assertSame('ollama-vision-sampled-frames-v9', $result['engine']);
            $this->assertArrayNotHasKey('decision', $result);
            Http::assertSentCount(3);
            Http::assertSent(fn ($request) => count($request['images']) === 1 && is_array($request['format'])
                && ($request['options']['seed'] ?? null) === 42);
        } finally {
            @unlink($frame);
            @unlink($second);
            @unlink($third);
        }
    }

    public function test_improving_a_visual_observation_never_lowers_the_result(): void
    {
        $levels = ['limited' => 5, 'developing' => 9, 'competent' => 13, 'strong' => 17, 'exceptional' => 20];
        $method = new \ReflectionMethod(AuditionIntelligenceService::class, 'visualSampleAverage');
        foreach ([[17, 17, 13], [20, 17, 13], [5, 5, 20], [20, 20], [17]] as $base) {
            $values = array_map(fn ($level) => $method->invoke(null, [...$base, $level], $levels), array_values($levels));
            $sorted = $values;
            sort($sorted);
            $this->assertSame($sorted, $values);
        }
        $this->assertSame(16.0, $method->invoke(null, [20, 20, 13, 13], $levels));
        $this->assertSame(13.0, $method->invoke(null, [20, 20], $levels));
    }

    public function test_repeatable_precision_can_score_strong_technique_without_a_difficulty_bonus(): void
    {
        config([
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.video_ai_model' => 'local-vision:test',
            'artemis.audition_intelligence.ollama_url' => 'http://127.0.0.1:11434',
        ]);
        $responses = Http::fakeSequence('http://127.0.0.1:11434/api/generate');
        $samples = [];
        try {
            foreach ([
                'The knee stays aligned as weight settles onto the front foot.',
                'The torso stays centered while the feet switch support in a side step.',
                'The dancer keeps the heel grounded and lowers the supporting knee smoothly.',
            ] as $index => $evidence) {
                $responses->push(['response' => json_encode(['dance' => true, 'observations' => [
                    ['criterion' => 'technique', 'level' => 'strong', 'evidence' => $evidence],
                ]])]);
                $sample = tempnam(sys_get_temp_dir(), 'artemis-technique-');
                $samples[] = $sample;
                file_put_contents($sample, 'Movement sample '.$index);
            }

            $result = app(AuditionIntelligenceService::class)->scoreDanceFrames($samples, 12);
            $this->assertSame(['technique' => 17.0], $result['rubricScores']);
        } finally {
            foreach ($samples as $sample) unlink($sample);
        }
    }

    public function test_dance_review_excludes_preparation_across_the_whole_sample(): void
    {
        config([
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.video_ai_model' => 'local-vision:test',
            'artemis.audition_intelligence.ollama_url' => 'http://127.0.0.1:11434',
        ]);
        Http::fakeSequence('http://127.0.0.1:11434/api/generate')
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'limited', 'evidence' => 'The performer has his hands on his jacket and his body slightly bent.'],
                ['criterion' => 'coordination', 'level' => 'strong', 'evidence' => 'The arms and shoulders also move together.'],
            ]])])
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'competent', 'evidence' => 'The dancer pivots with the supporting knee aligned and both hands on his jacket.'],
            ]])])
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'developing', 'evidence' => 'The supporting knee dips inward during the weight transfer.'],
            ]])])
            ->push(['response' => json_encode(['dance' => true, 'observations' => [
                ['criterion' => 'technique', 'level' => 'limited', 'evidence' => 'The performer is stepping back into filming position with arms down.'],
            ]])]);
        $samples = [];
        foreach (range(1, 4) as $number) {
            $file = tempnam(sys_get_temp_dir(), 'artemis-sample-');
            file_put_contents($file, "Motion sample {$number}");
            $samples[] = $file;
        }

        try {
            $result = app(AuditionIntelligenceService::class)->scoreDanceFrames($samples, 12);
            $this->assertSame(['technique' => 11.0], $result['rubricScores']);
            $this->assertSame([4.5, 7.5], array_column($result['observations'], 'timestampSeconds'));
            $this->assertStringNotContainsString('adjusting', strtolower($result['summary']));
            $this->assertSame('motion-strip', $result['samplingMode']);
        } finally {
            foreach ($samples as $sample) @unlink($sample);
        }
    }

    public function test_saved_sampled_frame_scores_cannot_suggest_timing_or_musicality(): void
    {
        $scores = ['timing' => 18, 'technique' => 9, 'musicality' => 18];
        $findings = [
            'rubricScores' => $scores,
            'engine' => 'ollama-vision-sampled-frames-v2',
            'observations' => array_map(fn ($criterion) => [
                'criterion' => $criterion,
                'timestampSeconds' => 5,
                'evidence' => 'The knee bends inward on the visible step.',
            ], array_keys($scores)),
        ];

        $this->assertSame(['technique' => 9.0], AuditionIntelligenceService::supportedRubricSuggestions($findings, 17));
    }

    public function test_local_timing_requires_measured_audio_and_multiple_timestamps(): void
    {
        $findings = [
            'engine' => 'ollama-vision-sampled-frames-v7',
            'rubricScores' => ['timing' => 10, 'musicality' => 12],
            'danceRhythm' => ['method' => \App\Services\DanceRhythmEvidence::METHOD, 'scores' => ['timing' => 10, 'musicality' => 9]],
            'observations' => [
                ['criterion' => 'timing', 'timestampSeconds' => 5, 'evidence' => 'Visible movement was tracked close to a soundtrack beat.'],
                ['criterion' => 'timing', 'timestampSeconds' => 9, 'evidence' => 'Another movement peak is near the soundtrack beat.'],
                ['criterion' => 'musicality', 'timestampSeconds' => 9, 'evidence' => 'Movement response to a stronger accent.'],
            ],
        ];

        $this->assertSame(['timing' => 10.0], AuditionIntelligenceService::supportedRubricSuggestions($findings, 17));
        array_pop($findings['observations']);
        array_pop($findings['observations']);
        $this->assertSame([], AuditionIntelligenceService::supportedRubricSuggestions($findings, 17));
    }

    public function test_pose_and_soundtrack_scores_are_available_when_both_have_timestamped_evidence(): void
    {
        $scores = ['timing' => 13.0, 'musicality' => 8.0];
        $findings = [
            'engine' => 'ollama-vision-sampled-frames-v8',
            'rubricScores' => $scores,
            'danceRhythm' => ['method' => \App\Services\DanceRhythmEvidence::TRACKED_METHOD, 'scores' => $scores],
            'observations' => [
                ['criterion' => 'timing', 'timestampSeconds' => 4, 'evidence' => 'A tracked step lands near a detected beat.'],
                ['criterion' => 'timing', 'timestampSeconds' => 8, 'evidence' => 'The next step also lands near a detected beat.'],
                ['criterion' => 'musicality', 'timestampSeconds' => 9, 'evidence' => 'The dancer responds to a strong accent.'],
                ['criterion' => 'musicality', 'timestampSeconds' => 13, 'evidence' => 'There is no visible change at another strong accent.'],
            ],
        ];

        $this->assertSame($scores, AuditionIntelligenceService::supportedRubricSuggestions($findings, 18));
    }

    public function test_pending_or_unavailable_assessment_does_not_offer_stale_scores(): void
    {
        $findings = [
            'engine' => 'ollama-vision-sampled-frames-v8',
            'rubricScores' => ['technique' => 15],
            'observations' => [
                ['criterion' => 'technique', 'timestampSeconds' => 4, 'evidence' => 'The dancer lands with a stable supporting knee.'],
                ['criterion' => 'technique', 'timestampSeconds' => 9, 'evidence' => 'The dancer transfers weight with an upright torso.'],
            ],
        ];

        $this->assertSame(['technique' => 15.0], AuditionIntelligenceService::supportedRubricSuggestions($findings, 12));
        foreach (['Pending', 'Unavailable', 'Not Configured'] as $status) {
            $this->assertSame([], AuditionIntelligenceService::supportedRubricSuggestions($findings + ['aiScoringStatus' => $status], 12));
        }
    }

    public function test_local_vision_model_rejects_numeric_only_or_blank_feedback(): void
    {
        config([
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.video_ai_model' => 'small-vision:test',
            'artemis.audition_intelligence.ollama_url' => 'http://127.0.0.1:11434',
        ]);
        Http::fake([
            'http://127.0.0.1:11434/api/generate' => Http::response([
                'response' => json_encode([
                    'observations' => [],
                    'summary' => ',',
                    'strengths' => ['20'],
                    'improvements' => ['15'],
                    'confidence' => 20,
                ]),
            ], 200),
        ]);
        $frame = tempnam(sys_get_temp_dir(), 'artemis-frame-');
        $second = tempnam(sys_get_temp_dir(), 'artemis-frame-');
        file_put_contents($frame, 'first mock frame');
        file_put_contents($second, 'second mock frame');

        try {
            $this->assertNull(app(AuditionIntelligenceService::class)->scoreDanceFrames([$frame, $second], 24.17));
            Http::assertSentCount(2);
        } finally {
            @unlink($frame);
            @unlink($second);
        }
    }
}
