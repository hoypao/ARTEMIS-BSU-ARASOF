<?php

namespace Tests\Unit;

use App\Services\AuditionIntelligenceService;
use App\Services\AzureDocumentReader;
use App\Services\GeminiDanceVideoAnalyzer;
use App\Services\LocalEvidenceTextExtractor;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CloudEvidenceProvidersTest extends TestCase
{
    private array $paths = [];
    private const API = 'https://generativelanguage.googleapis.com';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'artemis.audition_intelligence.video_ai_enabled' => true,
            'artemis.audition_intelligence.video_ai_provider' => 'gemini',
            'artemis.audition_intelligence.video_ai_local_fallback' => false,
            'artemis.audition_intelligence.gemini_api_key' => 'fake-key',
            'artemis.audition_intelligence.gemini_model' => 'gemini-test',
            'artemis.audition_intelligence.gemini_poll_interval_ms' => 0,
            'artemis.audition_intelligence.gemini_poll_attempts' => 2,
            'artemis.document_screening.ocr_provider' => 'azure',
            'artemis.document_screening.azure_endpoint' => 'https://test.cognitiveservices.azure.com',
            'artemis.document_screening.azure_key' => 'fake-key',
            'artemis.document_screening.azure_poll_interval_ms' => 0,
            'artemis.document_screening.azure_poll_attempts' => 2,
            'artemis.document_screening.tesseract_path' => '',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->paths as $path) @unlink($path);
        parent::tearDown();
    }

    private function file(string $extension, string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'artemis-cloud-');
        rename($path, $path .= '.'.$extension);
        file_put_contents($path, $contents);
        $this->paths[] = $path;
        return $path;
    }

    private function video(): string
    {
        $path = $this->file('mp4', '');
        $ffmpeg = config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg';
        $process = new \Symfony\Component\Process\Process([$ffmpeg, '-nostdin', '-v', 'error', '-y',
            '-f', 'lavfi', '-i', 'testsrc2=size=64x64:rate=2', '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=8000',
            '-t', '65', '-c:v', 'mpeg4', '-c:a', 'aac', $path]);
        if ($process->run() === 127) $this->markTestSkipped('FFmpeg needed for the playable video fixture.');
        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        return $path;
    }

    public function test_metadata_only_video_cannot_receive_a_score(): void
    {
        $payload = str_repeat(chr(0), 4).pack('N4', 0, 0, 1000, 65000);
        $mvhd = pack('N', 8 + strlen($payload)).'mvhd'.$payload;
        $file = $this->file('mp4', pack('N', 24).'ftyp'.'isom'.pack('N', 512).'isomiso2'.pack('N', 8 + strlen($mvhd)).'moov'.$mvhd);
        $result = app(AuditionIntelligenceService::class)->inspectDanceVideo($file);
        $this->assertNull($result['findings']['aiScore']);
        $this->assertSame('AI processing error', $result['status']);
        Http::assertNothingSent();
    }

    private function feedback(): array
    {
        $scores = ['timing' => 17, 'technique' => 16, 'coordination' => 17, 'musicality' => 18, 'stage_presence' => 16];
        $observations = array_map(fn ($criterion) => ['criterion' => $criterion, 'timestampSeconds' => $criterion === 'coordination' ? 13 : 12, 'evidence' => 'Visible movement supports this criterion'], array_keys($scores));
        $observations[] = ['criterion' => 'musicality', 'timestampSeconds' => 16, 'evidence' => 'The dancer pauses as the audible phrase resolves.'];
        return ['sufficientEvidence' => true, 'rubricScores' => $scores,
            'summary' => 'Visible movement and audible music support these provisional observations.',
            'strengths' => ['[00:12] Clear movement control'], 'improvements' => ['[00:14] Refine the transition'], 'confidence' => 72,
            'observations' => $observations];
    }

    private function fakeGemini(array $feedback, string $state = 'ACTIVE'): void
    {
        Http::fake([
            self::API.'/upload/v1beta/files' => Http::response([], 200, ['X-Goog-Upload-URL' => self::API.'/upload/session']),
            self::API.'/upload/session' => Http::response(['file' => ['name' => 'files/test-video', 'state' => $state, 'uri' => self::API.'/v1beta/files/test-video']]),
            self::API.'/v1beta/files/test-video' => Http::response(['name' => 'files/test-video', 'state' => $state]),
            self::API.'/v1beta/interactions' => Http::response(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($feedback)]]]]]),
        ]);
    }

    public function test_music_review_requires_evidence_for_the_music_rubric(): void
    {
        $data = $this->feedback();
        foreach (['coordination'=>'ensemble_balance','stage_presence'=>'phrasing'] as $from=>$to) {
            $data['rubricScores'][$to] = $data['rubricScores'][$from];
            unset($data['rubricScores'][$from]);
            foreach ($data['observations'] as &$item) if ($item['criterion'] === $from) $item['criterion'] = $to;
            unset($item);
        }
        $this->fakeGemini($data);
        $review = app(GeminiDanceVideoAnalyzer::class)->analyze($this->video(),65,'Choir','Listen for a balanced entrance.');
        $this->assertArrayHasKey('phrasing',$review['rubricScores']);
        $this->assertArrayNotHasKey('stage_presence',$review['rubricScores']);
        Http::assertSent(fn ($request) => str_contains($request['input'][1]['text'] ?? '', 'balanced entrance'));
    }

    public function test_full_video_scores_keep_evidence_and_source_without_a_final_decision(): void
    {
        $this->fakeGemini($this->feedback());
        $result = app(AuditionIntelligenceService::class)->inspectDanceVideo($this->video());
        $this->assertSame('Scored', $result['findings']['aiScoringStatus']);
        $this->assertSame(84.0, $result['findings']['aiScore']);
        $this->assertSame('gemini', $result['findings']['provider']);
        $this->assertNull($result['findings']['frameCount']);
        $this->assertCount(6, $result['findings']['observations']);
        $this->assertArrayNotHasKey('decision', $result);
        Http::assertSent(fn ($request) => $request->url() === self::API.'/v1beta/interactions'
            && $request['store'] === false && $request['input'][0]['type'] === 'video'
            && $request['input'][0]['processing']['fps'] === 4
            && $request->hasHeader('Api-Revision', '2026-05-20')
            && isset($request['response_format']['schema']) && $request->hasHeader('x-goog-api-key', 'fake-key'));
        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request->url() === self::API.'/v1beta/files/test-video');
    }

    public static function invalidFeedbackCases(): array
    {
        return array_map(fn ($case) => [$case], ['score', 'timestamp', 'criterion', 'insufficient', 'blank', 'repeated musicality timestamp']);
    }

    #[DataProvider('invalidFeedbackCases')]
    public function test_bad_scores_and_fabricated_timestamps_are_rejected_and_upload_is_cleaned_up(string $case): void
    {
        $data = $this->feedback();
        if ($case === 'score') $data['rubricScores']['timing'] = 99;
        if ($case === 'timestamp') $data['observations'][0]['timestampSeconds'] = 999;
        if ($case === 'criterion') unset($data['observations'][0]);
        if ($case === 'repeated musicality timestamp') $data['observations'][5]['timestampSeconds'] = 12;
        if ($case === 'insufficient') $data['sufficientEvidence'] = false;
        if ($case === 'blank') $data['summary'] = '123';
        $this->fakeGemini($data);
        $this->assertNull(app(GeminiDanceVideoAnalyzer::class)->analyze($this->video(), 65));
        Http::assertSent(fn ($request) => $request->method() === 'DELETE');
    }

    public function test_processing_timeout_is_bounded_and_still_deletes_uploaded_video(): void
    {
        $this->fakeGemini($this->feedback(), 'PROCESSING');
        $this->assertNull(app(GeminiDanceVideoAnalyzer::class)->analyze($this->video(), 65));
        Http::assertSentCount(5); // start, upload, two polls, cleanup
        Http::assertNotSent(fn ($request) => $request->url() === self::API.'/v1beta/interactions');
    }

    public function test_unconfigured_or_disabled_video_analysis_sends_nothing(): void
    {
        Http::fake();
        config(['artemis.audition_intelligence.gemini_api_key' => '']);
        $this->assertNull(app(GeminiDanceVideoAnalyzer::class)->analyze($this->video(), 65));
        config(['artemis.audition_intelligence.gemini_api_key' => 'fake-key']);
        app(AuditionIntelligenceService::class)->inspectDanceVideo($this->video(), false);
        Http::assertNothingSent();
    }

    public function test_foreign_upload_url_is_never_given_video_or_credentials(): void
    {
        Http::fake([self::API.'/upload/v1beta/files' => Http::response([], 200, ['X-Goog-Upload-URL' => 'https://foreign.example/upload'])]);
        $this->assertNull(app(GeminiDanceVideoAnalyzer::class)->analyze($this->video(), 65));
        Http::assertSentCount(1);
    }

    public function test_azure_reads_unreadable_scan_and_keeps_provider_provenance(): void
    {
        $operation = 'https://test.cognitiveservices.azure.com/documentintelligence/documentModels/prebuilt-layout/analyzeResults/test?api-version=2024-11-30';
        Http::fake([
            '*:analyze?*' => Http::response([], 202, ['Operation-Location' => $operation]),
            $operation => Http::response(['status' => 'succeeded', 'analyzeResult' => ['content' => 'Student name and official ID from the scanned evidence']]),
        ]);
        $result = app(LocalEvidenceTextExtractor::class)->extract($this->file('png', 'scan-fixture'));
        $this->assertSame('azure-document-prebuilt-layout-2024-11-30', $result['engine']);
        $this->assertStringContainsString('official ID', $result['text']);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && isset($request['base64Source']) && !isset($request['urlSource']));
    }

    public function test_azure_failure_preserves_local_or_manual_review_result(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $result = app(LocalEvidenceTextExtractor::class)->extract($this->file('png', 'scan-fixture'));
        $this->assertSame('', $result['text']);
        $this->assertSame('local-ocr-unavailable-v1', $result['engine']);
        $this->assertSame('Unavailable', $result['cloudOcrStatus']);
    }

    public function test_foreign_azure_operation_never_receives_credentials(): void
    {
        Http::fake(['*' => Http::response([], 202, ['Operation-Location' => 'https://foreign.example/results'])]);
        $this->assertNull(app(AzureDocumentReader::class)->extract($this->file('png', 'scan-fixture')));
        Http::assertSentCount(1);
    }

    public function test_local_mode_and_unsupported_files_never_use_azure(): void
    {
        Http::fake();
        config(['artemis.document_screening.ocr_provider' => 'local']);
        app(LocalEvidenceTextExtractor::class)->extract($this->file('png', 'scan-fixture'));
        config(['artemis.document_screening.ocr_provider' => 'azure']);
        $this->assertNull(app(AzureDocumentReader::class)->extract($this->file('webp', 'unsupported-fixture')));
        Http::assertNothingSent();
    }
    public function test_cloud_failure_is_a_processing_error_without_a_score(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $result = app(AuditionIntelligenceService::class)->inspectDanceVideo($this->video());
        $this->assertNull($result['findings']['aiScore']);
        $this->assertSame('Unavailable', $result['findings']['aiScoringStatus']);
        $this->assertNull($result['findings']['provider']);
        $this->assertSame('AI processing error', $result['status']);
    }

    public function test_cloud_duration_budget_does_not_restrict_uploads_or_send_long_video(): void
    {
        Http::fake();
        config(['artemis.audition_intelligence.gemini_max_seconds' => 30]);
        $result = app(AuditionIntelligenceService::class)->inspectDanceVideo($this->video());
        $this->assertSame(65.0, $result['duration']);
        $this->assertNull($result['findings']['aiScore']);
        Http::assertNothingSent();
    }

    public function test_readable_local_docx_never_needs_cloud_ocr(): void
    {
        Http::fake();
        $path = $this->file('docx', '');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="urn:test"><w:p><w:t>Student evidence extracted locally</w:t></w:p></w:document>');
        $zip->close();
        $result = app(LocalEvidenceTextExtractor::class)->extract($path);
        $this->assertSame('local-docx-v1', $result['engine']);
        $this->assertStringContainsString('extracted locally', $result['text']);
        Http::assertNothingSent();
    }

    public function test_missing_azure_credentials_send_nothing_and_ocr_polling_is_bounded(): void
    {
        Http::fake([
            '*:analyze?*' => Http::response([], 202, ['Operation-Location' => 'https://test.cognitiveservices.azure.com/documentintelligence/results/test']),
            '*/results/test' => Http::response(['status' => 'running']),
        ]);
        config(['artemis.document_screening.azure_key' => '']);
        $path = $this->file('png', 'scan-fixture');
        $this->assertNull(app(AzureDocumentReader::class)->extract($path));
        Http::assertNothingSent();
        config(['artemis.document_screening.azure_key' => 'fake-key']);
        $this->assertNull(app(AzureDocumentReader::class)->extract($path));
        Http::assertSentCount(3);
    }

}
