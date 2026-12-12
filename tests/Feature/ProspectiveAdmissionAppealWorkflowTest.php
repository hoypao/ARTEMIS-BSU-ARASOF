<?php

namespace Tests\Feature;

use Database\Seeders\AppealPipelineSampleSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProspectiveAdmissionAppealWorkflowTest extends TestCase
{
    private const SCRATCH_ID = 991;

    protected function tearDown(): void
    {
        DB::table('admission_appeals')->where('appeal_id', self::SCRATCH_ID)->delete();
        parent::tearDown();
    }

    private function loginAsOca(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect();
    }

    /** @param array<string, mixed> $overrides */
    private function seedUnderReviewAppeal(array $overrides = []): void
    {
        DB::table('admission_appeals')->where('appeal_id', self::SCRATCH_ID)->delete();
        DB::table('admission_appeals')->insert(array_merge([
            'appeal_id' => self::SCRATCH_ID,
            'full_name' => 'Workflow Scratch Record',
            'email' => 'workflow.scratch.991@example.invalid',
            'secondary_school' => 'Workflow Test School',
            'campus' => 'ARASOF-Nasugbu',
            'discipline' => 'Music',
            'achievements_summary' => 'A temporary test record removed after every case.',
            'academic_standing_note' => 'Secondary education completed with satisfactory standing.',
            'status' => 'Under Review (OCA)',
            'remarks' => 'Initial completeness review started.',
            'submitted_at' => '2026-09-20 09:00:00',
        ], $overrides));
    }

    public function test_oca_cannot_record_a_final_decision_before_stage_four(): void
    {
        $this->loginAsOca();

        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => AppealPipelineSampleSeeder::ID_UNDER_REVIEW,
            'action' => 'reject',
            'remarks' => 'Attempted OCA final decision.',
            'decision_reference' => 'OCA-DECISION-PREMATURE',
            'decision_date' => date('Y-m-d'),
        ])->assertStatus(409)
          ->assertJsonPath('error', 'OCA can record the final result only at the OCA Decision stage.');

        $this->assertDatabaseHas('admission_appeals', [
            'appeal_id' => AppealPipelineSampleSeeder::ID_UNDER_REVIEW,
            'status' => 'Under Review (OCA)',
        ]);
    }

    public function test_oca_can_save_an_evaluation_note_because_all_active_stages_are_oca_owned(): void
    {
        $this->seedUnderReviewAppeal(['status' => 'Evaluation Stage (OCA)']);
        $this->loginAsOca();

        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'remark',
            'remarks' => 'OCA evaluation findings saved for final review.',
            'oca_evaluation_reference' => 'OCA-EVAL-TEST-991',
        ])->assertOk();

        $this->assertDatabaseHas('admission_appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'status' => 'Evaluation Stage (OCA)',
            'oca_evaluation_reference' => 'OCA-EVAL-TEST-991',
        ]);
    }

    public function test_oca_cannot_endorse_without_private_source_documents(): void
    {
        $this->seedUnderReviewAppeal();
        $this->loginAsOca();

        $this->postJson('/admin/admission-appeals', array_merge([
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'advance',
            'remarks' => 'Eligibility criteria reviewed against the submitted record.',
            'oca_screening_reference' => 'OCA-SCREEN-TEST-001',
        ], $this->completeChecklist()))->assertStatus(422)
          ->assertJsonFragment(['error' => 'Cannot complete OCA screening. Missing or inaccessible evidence: certificates or awards, trainer recommendation letter, secondary-school culture and arts statement.']);

        $this->assertDatabaseHas('admission_appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'status' => 'Under Review (OCA)',
        ]);
    }

    public function test_complete_oca_screening_creates_an_auditable_oca_evaluation_stage(): void
    {
        $source = DB::table('admission_appeals')->where('appeal_id', 1)->first();
        $this->assertNotNull($source?->certificates_path);
        $this->assertNotNull($source?->recommendation_letter_path);
        $this->assertNotNull($source?->school_statement_path);

        $this->seedUnderReviewAppeal([
            'certificates_path' => $source->certificates_path,
            'recommendation_letter_path' => $source->recommendation_letter_path,
            'school_statement_path' => $source->school_statement_path,
        ]);
        $this->loginAsOca();

        $response = $this->postJson('/admin/admission-appeals', array_merge([
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'advance',
            'remarks' => 'All Art. IV Sec. 11 eligibility evidence verified by OCA.',
            'oca_screening_reference' => 'OCA-SCREEN-TEST-002',
        ], $this->completeChecklist()))->assertOk()
          ->assertJsonPath('status', 'Evaluation Stage (OCA)');

        $response->assertJsonPath('screening.good_conduct_verified', true);
        $row = DB::table('admission_appeals')->where('appeal_id', self::SCRATCH_ID)->first();
        $this->assertSame('Evaluation Stage (OCA)', $row->status);
        $this->assertSame('OCA-SCREEN-TEST-002', $row->oca_screening_reference);
        $this->assertSame(1, (int) $row->achievement_evidence_verified);
        $this->assertSame(1, (int) $row->secondary_completion_verified);
        $this->assertSame(1, (int) $row->good_conduct_verified);
        $this->assertSame(1, (int) $row->documents_verified);
        $this->assertNotNull($row->oca_screened_by);
        $this->assertNotNull($row->oca_screened_at);
        $this->assertDatabaseHas('admission_appeal_history', [
            'appeal_id' => self::SCRATCH_ID,
            'from_status' => 'Under Review (OCA)',
            'to_status' => 'Evaluation Stage (OCA)',
            'action' => 'advanced',
            'authority_reference' => 'OCA-SCREEN-TEST-002',
        ]);
    }

    public function test_oca_evaluates_decides_and_closes_the_same_prospective_appeal(): void
    {
        $this->seedUnderReviewAppeal([
            'status' => 'Evaluation Stage (OCA)',
            'oca_screening_reference' => 'OCA-SCREEN-TEST-991',
        ]);
        $this->loginAsOca();

        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'advance',
            'remarks' => 'OCA evaluated the verified achievement and academic evidence.',
            'oca_evaluation_reference' => 'OCA-EVAL-TEST-991',
        ])->assertOk()->assertJsonPath('status', 'For OCA Decision');

        $approval = [
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'approve',
            'remarks' => 'Approved after documented OCA screening and evaluation.',
            'decision_reference' => 'OCA-DECISION-TEST-991',
            'decision_date' => date('Y-m-d'),
        ];
        $this->postJson('/admin/admission-appeals', array_replace($approval, ['decision_reference' => '']))
            ->assertUnprocessable();
        $this->postJson('/admin/admission-appeals', $approval)->assertOk()->assertJsonPath('status', 'Approved');

        $this->assertDatabaseHas('admission_appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'status' => 'Approved',
            'oca_evaluation_reference' => 'OCA-EVAL-TEST-991',
            'oca_decision_reference' => 'OCA-DECISION-TEST-991',
            'vpaa_endorsement_reference' => null,
            'president_approval_reference' => null,
            'tao_handoff_reference' => null,
        ]);
        $this->assertDatabaseHas('admission_appeal_history', [
            'appeal_id' => self::SCRATCH_ID,
            'from_status' => 'For OCA Decision',
            'to_status' => 'Approved',
            'actor_role' => 'admin',
        ]);

        $this->postJson('/admin/admission-appeals', $approval)->assertConflict();
        $this->postJson('/admin/admission-appeals', [
            'appeal_id' => self::SCRATCH_ID,
            'action' => 'record_tao_handoff',
        ])->assertConflict();
        $this->assertDatabaseMissing('admission_appeal_history', ['appeal_id' => self::SCRATCH_ID, 'action' => 'tao_handoff_recorded']);

        $email = DB::table('admission_appeals')->where('appeal_id', self::SCRATCH_ID)->value('email');
        $this->postJson('/track/lookup', [
            'application_code' => 'APPEAL-'.str_pad((string) self::SCRATCH_ID, 5, '0', STR_PAD_LEFT),
            'id_number' => $email,
        ])->assertOk()->assertJsonPath('status', 'Approved');
    }

    public function test_admin_workspace_exposes_only_oca_actions_for_active_appeals(): void
    {
        $this->loginAsOca();

        $html = $this->get('/admin/dashboard')->assertOk()->getContent();
        foreach ([
            'Prospective Appeals',
            'OCA evaluation',
            'OCA decision',
            "appealScreeningField('appealAchievementVerified'",
            'OCA screening reference',
            'Continue to OCA evaluation',
            'OCA-owned workflow',
            'Admission appeal history',
            'Legacy evidence gap',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        foreach (['appealVpaaEndorsement', 'appealPresidentApproval', 'Record TAO handoff'] as $retiredControl) {
            $this->assertStringNotContainsString($retiredControl, $html);
        }
    }

    /** @return array<string, bool> */
    private function completeChecklist(): array
    {
        return [
            'achievement_evidence_verified' => true,
            'secondary_completion_verified' => true,
            'good_conduct_verified' => true,
            'documents_verified' => true,
        ];
    }
}
