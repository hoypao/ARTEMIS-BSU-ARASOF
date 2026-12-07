<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PrivateDocumentAccessTest extends TestCase
{
    use DatabaseTransactions;

    /** @return array<string, mixed> */
    private function sessionUser(int $userId): array
    {
        $user = (array) DB::table('users')->where('user_id', $userId)->first();
        return [
            'user_id' => (int) $user['user_id'],
            'role' => $user['role'],
            'id_number' => $user['id_number'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'course' => $user['course'],
            'college' => $user['college'] ?? null,
        ];
    }

    public function test_application_document_is_private_and_role_protected(): void
    {
        $document = DB::table('application_documents as d')
            ->join('applications as a', 'a.application_id', '=', 'd.application_id')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->where('t.code', '<>', 'pathfit_exemption')
            ->select('d.document_id', 'd.file_path', 'a.user_id')
            ->first();
        $this->assertNotNull($document);
        $this->assertFileExists(artemis_document_storage_path($document->file_path));
        $this->assertFileDoesNotExist(public_path($document->file_path));

        $url = route('applications.documents.view', ['documentId' => $document->document_id], false);
        $this->get($url)->assertRedirect('/login');

        $owner = $this->withSession(['user' => $this->sessionUser((int) $document->user_id)])->get($url);
        $owner->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $owner->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);

        $otherStudentId = (int) DB::table('users')->where('role', 'student')->where('user_id', '<>', $document->user_id)->value('user_id');
        $this->withSession(['user' => $this->sessionUser($otherStudentId)])->get($url)->assertForbidden();

        $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk();
    }

    public function test_pathfit_evidence_is_available_to_owner_and_oca_after_portal_retirement(): void
    {
        $document = DB::table('application_documents as d')
            ->join('applications as a', 'a.application_id', '=', 'd.application_id')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->where('t.code', 'pathfit_exemption')
            ->select('d.document_id', 'a.user_id')
            ->first();
        $this->assertNotNull($document);

        $url = route('applications.documents.view', ['documentId' => $document->document_id], false);
        $this->withSession(['user' => ['user_id' => 999999, 'role' => 'pathfit_faculty']])
            ->get($url)->assertRedirect('/login')->assertSessionMissing('user');
        $this->withSession(['user' => $this->sessionUser((int) $document->user_id)])->get($url)->assertOk();

        $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk();
    }

    public function test_prospective_appeal_evidence_is_private_to_oca(): void
    {
        $appeal = DB::table('admission_appeals')->whereNotNull('certificates_path')->first();
        $this->assertNotNull($appeal);
        $this->assertFileExists(artemis_document_storage_path($appeal->certificates_path));
        $this->assertFileDoesNotExist(public_path($appeal->certificates_path));

        $url = route('admission-appeals.documents.view', ['appealId' => $appeal->appeal_id, 'document' => 'certificates'], false);
        $this->get($url)->assertRedirect('/login');

        $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk();

        $this->withSession(['user' => ['user_id' => 999999, 'role' => 'tao_central']])
            ->get($url)->assertRedirect('/login')->assertSessionMissing('user');
    }

    public function test_stipend_completion_attachment_is_private_to_owner_and_oca(): void
    {
        $benefit = DB::table('benefit_records')->where('benefit_type', 'Stipend')->first();
        $this->assertNotNull($benefit);
        $storedPath = 'uploads/documents/tests/private-benefit-' . uniqid() . '.pdf';
        $path = artemis_document_storage_path($storedPath);
        $this->assertNotNull($path);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, "%PDF-1.4\n%%EOF");

        try {
            DB::table('benefit_records')->where('benefit_id', $benefit->benefit_id)->update(['completion_file_path' => $storedPath]);
            $url = route('benefits.completion-file.view', ['benefitId' => $benefit->benefit_id], false);
            $this->get($url)->assertRedirect('/login');
            $this->withSession(['user' => $this->sessionUser((int) $benefit->user_id)])->get($url)->assertOk();

            $otherStudentId = (int) DB::table('users')->where('role', 'student')->where('user_id', '<>', $benefit->user_id)->value('user_id');
            $this->withSession(['user' => $this->sessionUser($otherStudentId)])->get($url)->assertForbidden();

            $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
            $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk();
            $this->assertFileDoesNotExist(public_path($storedPath));
        } finally {
            File::delete($path);
        }
    }
}
