<?php

namespace Tests\Feature;

use App\Services\StudentApplicationProgress;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentApplicationProgressTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_payload_shows_own_state_changes_and_documents_without_internal_notes(): void
    {
        $app = (array) DB::table('applications as a')->join('users as u', 'u.user_id', '=', 'a.user_id')
            ->where('u.role', 'student')->select('a.*')->first();
        $this->assertNotEmpty($app);
        DB::table('applications')->where('application_id', $app['application_id'])->update([
            'status' => 'Under Review', 'current_stage' => 2, 'remarks' => 'PRIVATE-DRAFT-MARKER',
        ]);
        DB::table('application_status_history')->where('application_id', $app['application_id'])->delete();
        foreach (['PRIVATE-AUDIT-ONE', 'PRIVATE-AI-SCORE-TWO'] as $note) {
            DB::table('application_status_history')->insert([
                'application_id' => $app['application_id'], 'stage' => 2, 'status' => 'Under Review',
                'remarks' => $note, 'changed_by' => $app['user_id'], 'changed_at' => '2026-10-03 10:00:00',
            ]);
        }
        $user = (array) DB::table('users')->where('user_id', $app['user_id'])->first();
        unset($user['password'], $user['password_hash']);
        $response = $this->withSession(['user' => $user])->get('/student/dashboard?tab=applications');
        $response->assertOk()->assertDontSee('PRIVATE-DRAFT-MARKER')->assertDontSee('PRIVATE-AUDIT-ONE')
            ->assertDontSee('PRIVATE-AI-SCORE-TWO');
        preg_match('/var APPLICATIONS = (.*);/', $response->getContent(), $matches);
        $payload = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $ownIds = DB::table('applications')->where('user_id', $app['user_id'])->pluck('application_id')->all();
        $this->assertEqualsCanonicalizing($ownIds, array_column($payload, 'id'));
        $item = collect($payload)->firstWhere('id', $app['application_id']);
        $this->assertCount(2, $item['history']);
        $this->assertSame('Application Submitted', $item['history'][0]['label']);
        $this->assertSame('Oct 3, 2026 10:00 AM', $item['history'][1]['date']);
        $this->assertArrayNotHasKey('remarks', $item['history'][1]);
        $this->assertFalse($item['actionRequired']);
        $this->assertNull($item['decisionRecord']);
        foreach ($payload as $record) {
            $this->assertCount(DB::table('application_documents')->where('application_id', $record['id'])->count(), $record['docs']);
        }
    }

    public function test_only_explicit_correction_requests_are_public_and_audition_decisions_require_release(): void
    {
        $presenter = new StudentApplicationProgress;
        $app = [
            'type_code' => 'audition_recruitment', 'status' => 'Incomplete', 'current_stage' => 2,
            'submitted_at' => '2026-10-01 08:00:00', 'remarks' => 'Private follow-up note',
            'decision_reference_number' => 'DRAFT-REFERENCE', 'official_decision_outcome' => 'Approved',
            'decision_authority_role' => 'OCA', 'official_decision_date' => '2026-10-03',
        ];
        $history = [
            ['stage' => 2, 'status' => 'Incomplete', 'changed_at' => '2026-10-02 09:00:00', 'remarks' => 'Corrections requested by OCA: Upload a readable PDF.'],
            ['stage' => 2, 'status' => 'Incomplete', 'changed_at' => '2026-10-02 10:00:00', 'remarks' => 'Private follow-up note'],
        ];
        $result = $presenter->present($app, $history);
        $this->assertSame('Upload a readable PDF.', $result['remarks']);
        $this->assertTrue($result['actionRequired']);
        $this->assertNull($result['decisionRecord']);
        $app['status'] = 'Approved';
        $app['current_stage'] = 4;
        $this->assertNull($presenter->present($app, $history)['decisionRecord']);
        $app['current_stage'] = 5;
        $approved = $presenter->present($app, $history);
        $this->assertSame('DRAFT-REFERENCE', $approved['decisionRecord']['referenceNumber']);
        $this->assertSame('Accepted', $approved['decisionRecord']['outcome']);
        $this->assertStringContainsString('My RPAG', $approved['studentAction']);
        $app['status'] = 'Rejected';
        $this->assertNull($presenter->present($app, $history)['decisionRecord']);
        $app['official_decision_outcome'] = 'Not Accepted';
        $rejected = $presenter->present($app, $history);
        $this->assertSame('Not Accepted', $rejected['decisionRecord']['outcome']);
        $this->assertStringContainsString('other opportunities', $rejected['studentAction']);
        $app['decision_reference_number'] = '0';
        $this->assertSame('0', $presenter->present($app, $history)['decisionRecord']['referenceNumber']);
        $app['current_stage'] = 2;
        $this->assertSame(2, $presenter->present($app, $history)['stage']);
        $this->assertSame('Registration', application_progress_stages('audition_recruitment')[0]);
        $this->assertSame('Final Review', StudentApplicationProgress::stages('audition_recruitment')[3]);
    }
}
