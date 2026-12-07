<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DocumentScreeningAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_oca_admin_can_request_document_screening(): void
    {
        $this->postJson('/admin/documents/screen', ['document_id' => 1])->assertRedirect('/login');

        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->postJson('/admin/documents/screen', ['document_id' => 1])->assertRedirect('/student/dashboard');
    }

    public function test_admin_receives_not_found_for_unknown_document(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->postJson('/admin/documents/screen', ['document_id' => 999999999])
            ->assertNotFound()
            ->assertJson(['error' => 'Document not found.']);
    }

    public function test_unreadable_scan_returns_and_saves_a_manual_review_notice_for_oca(): void
    {
        config([
            'artemis.document_screening.tesseract_path' => '',
            'artemis.document_screening.ocr_provider' => 'local',
        ]);
        $storedPath = 'uploads/documents/tests/ocr-unavailable-'.uniqid().'.png';
        $path = artemis_document_storage_path($storedPath);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jEccAAAAASUVORK5CYII='));

        try {
            $documentId = DB::table('application_documents')->insertGetId([
                'application_id' => DB::table('applications')->value('application_id'),
                'document_type' => 'Supporting evidence',
                'file_name' => 'scan.png',
                'file_path' => $storedPath,
                'file_type' => 'image/png',
            ], 'document_id');

            $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
            $this->postJson('/admin/documents/screen', ['document_id' => $documentId])->assertOk()
                ->assertJsonPath('screening.engine', 'local-ocr-unavailable-v1')
                ->assertJsonPath('screening.signals.0.code', 'manual_document_review');

            $signals = DB::table('document_screenings')->where('document_id', $documentId)->value('signals');
            $this->assertSame('manual_document_review', json_decode($signals, true, flags: JSON_THROW_ON_ERROR)[0]['code']);
        } finally {
            File::delete($path);
        }
    }
}
