<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrainerWorkspaceWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_member_endorsement_is_available_before_the_final_decision_and_locked_after_it(): void
    {
        $trainers = DB::table('users')->where('role', 'trainer')->where('status', 'active')->orderBy('user_id')->limit(2)->get();
        $this->assertCount(2, $trainers);
        [$trainer, $otherTrainer] = $trainers->all();
        $member = DB::table('users')->where('role', 'student')->where('status', 'active')->first();
        DB::table('performer_profiles')->updateOrInsert(['user_id' => $member->user_id], ['trainer_id' => $trainer->user_id]);
        $typeId = DB::table('application_types')->where('code', 'external_invitation')->value('type_id');

        $openId = DB::table('applications')->insertGetId([
            'application_code' => 'APP-INV-' . bin2hex(random_bytes(4)), 'user_id' => $member->user_id,
            'type_id' => $typeId, 'status' => 'Evaluation', 'current_stage' => 3,
        ], 'application_id');
        $finalId = DB::table('applications')->insertGetId([
            'application_code' => 'APP-INV-' . bin2hex(random_bytes(4)), 'user_id' => $member->user_id,
            'type_id' => $typeId, 'status' => 'Approved', 'current_stage' => 5,
        ], 'application_id');
        $decisionRef = 'OCA-INV-' . bin2hex(random_bytes(4));
        DB::table('application_decision_records')->insert([
            'application_id' => $finalId, 'authority_role' => 'OCA Administrator', 'authority_name' => 'OCA Administrator',
            'reference_number' => $decisionRef, 'decision_date' => now()->toDateString(),
            'outcome' => 'Approved', 'decision_basis_snapshot' => 'Recorded decision.',
        ]);

        $page = $this->withSession(['user' => (array) $trainer])->get('/trainer/dashboard?tab=applications')->assertOk();
        $page->assertSee('Needs endorsement')->assertSee('data-needs-endorsement="yes"', false);
        $this->assertStringContainsString('Endorse application', $this->applicationDialog($page->getContent(), $openId));
        $finalDialog = $this->applicationDialog($page->getContent(), $finalId);
        $this->assertStringNotContainsString('Endorse application', $finalDialog);
        $this->assertStringContainsString('Application progress', $finalDialog);
        $this->assertStringContainsString($decisionRef, $finalDialog);

        $this->post('/trainer/endorse', ['application_id' => $finalId])
            ->assertSessionHas('flash.error');
        $this->assertDatabaseMissing('application_endorsements', ['application_id' => $finalId]);
        $this->withSession(['user' => (array) $otherTrainer])
            ->post('/trainer/endorse', ['application_id' => $openId])->assertSessionHas('flash.error');
        $this->assertDatabaseMissing('application_endorsements', ['application_id' => $openId]);

        $invalidNote = str_repeat('a', 1001);
        $this->withSession(['user' => (array) $trainer])->post('/trainer/endorse', ['application_id' => $openId, 'note' => $invalidNote])
            ->assertSessionHas('trainer_endorsement_retry', $openId)->assertSessionHasInput('note', $invalidNote);
        $retry = $this->get('/trainer/dashboard?tab=applications')->assertOk();
        $this->assertStringContainsString($invalidNote, $this->applicationDialog($retry->getContent(), $openId));

        $this->withSession(['user' => (array) $trainer])
            ->post('/trainer/endorse', ['application_id' => $openId, 'note' => 'Trainer coordination recorded.'])
            ->assertSessionHas('flash.success')->assertSessionHas('trainer_endorsement_result', $openId);
        $result = $this->get('/trainer/dashboard?tab=applications')->assertOk();
        $this->assertStringContainsString('Endorsement recorded for OCA review.', $this->applicationDialog($result->getContent(), $openId));
        $this->post('/trainer/endorse', ['application_id' => $openId, 'note' => 'A retry must not replace the record.'])
            ->assertSessionHas('flash.success', 'Your endorsement was already recorded.');
        $this->assertDatabaseHas('application_endorsements', [
            'application_id' => $openId, 'trainer_user_id' => $trainer->user_id, 'note' => 'Trainer coordination recorded.',
        ]);

        $this->withSession(['user' => (array) $trainer])->post('/trainer/service-attendance', [])
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('trainer_service_category', 'attendance');
        $this->post('/trainer/student-activity-reports', [])
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('trainer_service_category', 'students');
        $this->post('/trainer/documents', [])
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('trainer_service_category', 'documents');
        $this->post('/trainer/honorarium-claims', [])
            ->assertRedirect('/trainer/dashboard?tab=records')->assertSessionHas('trainer_service_category', 'claims');
    }

    public function test_assigned_audition_waiting_for_correction_is_not_in_the_rating_queue(): void
    {
        $assignment = DB::table('audition_call_evaluators as e')
            ->join('users as u', 'u.user_id', '=', 'e.trainer_id')
            ->join('audition_calls as c', 'c.audition_call_id', '=', 'e.audition_call_id')
            ->where('u.status', 'active')->where('c.status', 'Published')
            ->first(['e.audition_call_id', 'e.trainer_id']);
        $this->assertNotNull($assignment);
        $trainer = DB::table('users')->where('user_id', $assignment->trainer_id)->first();
        $studentId = DB::table('users')->where('role', 'student')->where('status', 'active')->value('user_id');
        $typeId = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');
        $applicationId = DB::table('applications')->insertGetId([
            'application_code' => 'APP-CORR-' . bin2hex(random_bytes(4)),
            'user_id' => $studentId, 'type_id' => $typeId, 'audition_call_id' => $assignment->audition_call_id,
            'status' => 'Incomplete', 'current_stage' => 3,
        ], 'application_id');

        $this->withSession(['user' => (array) $trainer])->get('/trainer/dashboard?tab=auditions')
            ->assertOk()->assertSee('id="review-' . $applicationId . '" class="trainer-rating-card" data-evaluation-state="waiting"', false)
            ->assertSee('Waiting for student correction');
        $this->post('/trainer/audition/rate', ['application_id' => $applicationId, 'decision' => 'Pass'])
            ->assertSessionHas('flash.error', 'Waiting for the student to submit the requested correction.');
        $this->assertDatabaseMissing('audition_ratings', ['application_id' => $applicationId]);
    }

    private function applicationDialog(string $page, int $id): string
    {
        $matched = preg_match('~<dialog id="memberApplicationDetails' . $id . '".*?</dialog>~s', $page, $result);
        $this->assertSame(1, $matched, 'Expected a trainer member application dialog.');
        return $result[0];
    }
}
