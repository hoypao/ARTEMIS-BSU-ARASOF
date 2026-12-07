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
            $this->assertSame('Needs Human Review', $result['status']);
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
            $this->assertStringContainsString('Human Confirmation Required', $result['status']);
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
            $this->assertSame('Video Verified - Human Evaluation Required', $result['status']);
            $this->assertStringContainsString('trainer must confirm', $result['findings']['signals'][1]['message']);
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
            $this->assertSame('Video Verified - Human Evaluation Required', $result['status']);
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
        Http::fake([
            'http://127.0.0.1:11434/api/generate' => Http::response([
                'response' => json_encode([
                    'rubricScores' => ['timing' => 17, 'technique' => 16, 'coordination' => 17, 'musicality' => 18, 'stage_presence' => 16],
                    'summary' => 'Visual estimate only; audio and continuous motion require trainer review.',
                    'observations' => [['frame' => 1, 'criterion' => 'technique', 'evidence' => 'Arms extended at shoulder height.']],
                    'strengths' => ['Clear full-body movement', 'Consistent energy'],
                    'improvements' => ['Refine transitions'],
                    'confidence' => 72,
                ]),
            ], 200),
        ]);
        $frame = tempnam(sys_get_temp_dir(), 'artemis-frame-').'.jpg';
        file_put_contents($frame, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAf/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EB//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/EB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EB//2Q=='));

        try {
            $result = app(AuditionIntelligenceService::class)->scoreDanceFrames([$frame], 24.17);
            $this->assertNotNull($result);
            $this->assertNull($result['score']);
            $this->assertSame(['technique' => 16.0], $result['rubricScores']);
            $this->assertSame(12.085, $result['observations'][0]['timestampSeconds']);
            $this->assertSame('ollama-vision-sampled-frames-v2', $result['engine']);
            $this->assertArrayNotHasKey('decision', $result);
            Http::assertSent(fn ($request) => count($request['images']) === 1 && is_array($request['format']));
        } finally {
            @unlink($frame);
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
                    'rubricScores' => ['timing' => 20, 'technique' => 20, 'coordination' => 20, 'musicality' => 20, 'stage_presence' => 20],
                    'summary' => ',',
                    'strengths' => ['20'],
                    'improvements' => ['15'],
                    'confidence' => 20,
                ]),
            ], 200),
        ]);
        $frame = tempnam(sys_get_temp_dir(), 'artemis-frame-').'.jpg';
        file_put_contents($frame, 'jpeg');

        try {
            $this->assertNull(app(AuditionIntelligenceService::class)->scoreDanceFrames([$frame], 24.17));
        } finally {
            @unlink($frame);
        }
    }
}
