<?php

namespace Tests\Unit;

use App\Http\Controllers\DocumentScreeningController;
use App\Services\AuditionIntelligenceService;
use App\Services\LocalDocumentScreeningService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class ResumeDocumentCorrectionTest extends TestCase
{
    private array $evidenceFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'artemis.document_screening.ocr_provider' => 'local',
            'artemis.document_screening.ollama_enabled' => false,
            'artemis.audition_intelligence.ollama_enabled' => false,
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->evidenceFiles);
        parent::tearDown();
    }

    public function test_screening_excludes_video_attachments(): void
    {
        $this->assertFalse(LocalDocumentScreeningService::supports(['document_type' => 'Dance Audition Video (minimum 1 minute)']));
        $this->assertFalse(LocalDocumentScreeningService::supports(['file_type' => 'video/quicktime']));
        $this->assertFalse(LocalDocumentScreeningService::supports(['file_name' => 'supporting-file.MP4']));
        $this->assertTrue(LocalDocumentScreeningService::supports([
            'document_type' => DocumentScreeningController::PERFORMER_RESUME,
            'file_name' => 'performer.pdf',
            'file_type' => 'application/pdf',
        ]));
    }

    public function test_screening_matches_full_applicant_details_even_when_layout_changes(): void
    {
        $statement = $this->createMock(\PDOStatement::class);
        $statement->method('fetchColumn')->willReturn(0);
        $pdo = $this->createMock(\PDO::class);
        $pdo->method('prepare')->willReturn($statement);
        $student = ['user_id' => 1, 'first_name' => 'Sample', 'last_name' => 'Performer', 'id_number' => '26-12345'];
        $service = app(LocalDocumentScreeningService::class);

        foreach ([
            ["Sample\nPerformer", 0, true],
            ['Student ID 26 – 12345', 0, false],
            ['Sample Performerson, Student ID 26-123450', 20, false],
        ] as [$text, $risk, $nameMatched]) {
            $result = $service->screen([
                'file_path' => $this->resumeFile($text),
                'document_type' => DocumentScreeningController::PERFORMER_RESUME,
            ], $student, $pdo);
            $this->assertSame($risk, $result['risk']);
            $this->assertSame('Needs Manual Verification', $result['verdict']);
            $this->assertSame($risk === 20, in_array('applicant_details_unconfirmed', array_column($result['signals'], 'code'), true));
            $this->assertSame($nameMatched, in_array('applicant_name_matched', array_column($result['signals'], 'code'), true));
        }
    }

    public function test_cross_student_duplicate_resume_receives_full_document_risk_even_when_the_name_matches(): void
    {
        $statement = $this->createMock(\PDOStatement::class);
        $statement->method('fetchColumn')->willReturn(1);
        $pdo = $this->createMock(\PDO::class);
        $pdo->method('prepare')->willReturn($statement);
        $student = ['user_id' => 1, 'first_name' => 'Sample', 'last_name' => 'Performer', 'id_number' => '26-12345'];
        $path = $this->resumeFile('Sample Performer');
        $service = app(LocalDocumentScreeningService::class);

        foreach ([DocumentScreeningController::PERFORMER_RESUME => 100, 'Supporting evidence' => 55] as $type => $risk) {
            $result = $service->screen(['file_path' => $path, 'document_type' => $type], $student, $pdo);

            $this->assertSame($risk, $result['risk']);
            $this->assertSame('Possible inconsistency detected', $result['verdict']);
            $this->assertContains('cross_student_duplicate', array_column($result['signals'], 'code'));
            $this->assertContains('applicant_name_matched', array_column($result['signals'], 'code'));
        }
    }

    public function test_oca_can_make_the_corrected_resume_active_without_changing_the_application_or_video(): void
    {
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite is required for this in-memory test.');
        }
        config([
            'database.default' => 'resume_correction_fixture',
            'database.connections.resume_correction_fixture' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        foreach ([
            'applications (application_id INTEGER PRIMARY KEY, type_id INTEGER, user_id INTEGER, status TEXT, current_stage INTEGER)',
            'application_types (type_id INTEGER PRIMARY KEY, code TEXT)',
            'users (user_id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT, id_number TEXT)',
            'application_documents (document_id INTEGER PRIMARY KEY, application_id INTEGER, file_path TEXT, file_type TEXT, document_type TEXT, superseded_at TEXT)',
            'document_screenings (document_id INTEGER PRIMARY KEY, verdict TEXT, risk_score INTEGER, signals TEXT, file_sha256 TEXT, engine TEXT, screened_by INTEGER, screened_at TEXT)',
            'talent_categories (category_id INTEGER PRIMARY KEY, name TEXT)',
            'audition_intelligence_assessments (application_id INTEGER PRIMARY KEY, consent_at TEXT, resume_document_id INTEGER, resume_status TEXT, resume_findings TEXT, confidence INTEGER, video_findings TEXT)',
            'application_status_history (application_id INTEGER, stage INTEGER, status TEXT, remarks TEXT, changed_by INTEGER)',
        ] as $schema) {
            DB::statement('CREATE TABLE '.$schema);
        }
        DB::table('application_types')->insert(['type_id' => 1, 'code' => 'audition_recruitment']);
        $application = ['application_id' => 1, 'type_id' => 1, 'user_id' => 1, 'status' => 'Approved', 'current_stage' => 5];
        DB::table('users')->insert(['user_id' => 1, 'first_name' => 'Sample', 'last_name' => 'Performer', 'id_number' => '26-12345']);
        DB::table('applications')->insert($application);
        DB::table('talent_categories')->insert(['category_id' => 1, 'name' => 'Contemporary Dance']);
        DB::table('application_documents')->insert([
            ['document_id' => 10, 'application_id' => 1, 'file_path' => 'uploads/documents/previous.docx', 'file_type' => 'docx', 'document_type' => DocumentScreeningController::PERFORMER_RESUME],
            ['document_id' => 11, 'application_id' => 1, 'file_path' => $this->resumeFile('Sample Performer, contemporary dance and choreography'), 'file_type' => 'docx', 'document_type' => DocumentScreeningController::SUPPLEMENTAL_DOCUMENT],
            ['document_id' => 12, 'application_id' => 1, 'file_path' => 'uploads/documents/performance.mp4', 'file_type' => 'mp4', 'document_type' => 'Dance Audition Video'],
        ]);
        DB::table('audition_intelligence_assessments')->insert([
            'application_id' => 1, 'consent_at' => '2026-01-01', 'resume_document_id' => 10, 'video_findings' => 'recorded-video-result',
        ]);
        session(['user' => ['user_id' => 2, 'role' => 'admin']]);

        $response = app(DocumentScreeningController::class)
            ->useCorrectedResume(11, app(AuditionIntelligenceService::class), app(LocalDocumentScreeningService::class))->getData(true);

        $this->assertSame([10], $response['supersededIds']);
        $this->assertNotNull(DB::table('application_documents')->where('document_id', 10)->value('superseded_at'));
        $this->assertSame([11, 12], DB::table('application_documents')->whereNull('superseded_at')->orderBy('document_id')->pluck('document_id')->all());
        $this->assertSame(DocumentScreeningController::PERFORMER_RESUME, DB::table('application_documents')->where('document_id', 11)->value('document_type'));
        $this->assertSame($application, (array) DB::table('applications')->first());
        $assessment = DB::table('audition_intelligence_assessments')->first();
        $this->assertSame(11, $assessment->resume_document_id);
        $this->assertSame('recorded-video-result', $assessment->video_findings);
        $this->assertSame('Contemporary Dance', $response['resumeFindings']['detectedTalents'][0]['category']);
        $this->assertSame(0, $response['screening']['riskScore']);
        $this->assertContains('applicant_name_matched', array_column($response['screening']['signals'], 'code'));
        $this->assertStringContainsString('applicant_name_matched', DB::table('document_screenings')->where('document_id', 11)->value('signals'));
        $this->assertSame(2, DB::table('application_status_history')->value('changed_by'));
    }

    private function resumeFile(string $text): string
    {
        $storedPath = 'uploads/documents/resume-test-'.bin2hex(random_bytes(12)).'.docx';
        $path = artemis_document_storage_path($storedPath);
        File::ensureDirectoryExists(dirname($path));
        $this->evidenceFiles[] = $path;
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE));
        $xml = '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</w:t></w:r></w:p></w:body></w:document>';
        $zip->addFromString('word/document.xml', $xml);
        $zip->setArchiveComment(str_repeat(' ', 1024));
        $zip->close();

        return $storedPath;
    }
}
