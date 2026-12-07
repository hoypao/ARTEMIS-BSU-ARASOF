<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ChapterFourTrackingVerificationTest extends TestCase
{
    use DatabaseTransactions;

    private function application(): object
    {
        $row = DB::table('applications as a')
            ->join('users as u', 'u.user_id', '=', 'a.user_id')
            ->where('u.role', 'student')->whereNotNull('u.id_number')
            ->select('a.*', 'u.id_number')->first();
        $this->assertNotNull($row);
        RateLimiter::clear('track-lookup:127.0.0.1');
        return $row;
    }

    public function test_public_lookup_matches_the_stored_reference_owner_status_and_stage(): void
    {
        $app = $this->application();
        $this->postJson('/track/lookup', [
            'application_code' => $app->application_code, 'id_number' => $app->id_number,
        ])->assertOk()->assertJson([
            'kind' => 'application', 'application_code' => $app->application_code,
            'student_id' => $app->id_number, 'status' => $app->status,
            'stage' => (int) $app->current_stage,
        ]);
    }

    public function test_public_lookup_rejects_a_valid_reference_with_another_students_identifier(): void
    {
        $app = $this->application();
        $other = DB::table('users')->where('role', 'student')
            ->where('user_id', '<>', $app->user_id)->whereNotNull('id_number')->value('id_number');
        $this->assertNotNull($other);
        $this->postJson('/track/lookup', [
            'application_code' => $app->application_code, 'id_number' => $other,
        ])->assertNotFound()->assertJsonMissing(['application_code' => $app->application_code]);
    }

    public function test_public_lookup_requires_both_inputs_and_throttles_repeated_attempts(): void
    {
        $app = $this->application();
        $this->postJson('/track/lookup', ['application_code' => $app->application_code])
            ->assertStatus(400);
        RateLimiter::clear('track-lookup:127.0.0.1');
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/track/lookup', [
                'application_code' => $app->application_code, 'id_number' => 'incorrect-identifier',
            ])->assertNotFound();
        }
        $this->postJson('/track/lookup', [
            'application_code' => $app->application_code, 'id_number' => $app->id_number,
        ])->assertStatus(429);
        RateLimiter::clear('track-lookup:127.0.0.1');
    }

    public function test_public_application_tracking_does_not_reveal_internal_review_remarks(): void
    {
        $app = $this->application();
        DB::table('applications')->where('application_id', $app->application_id)->update([
            'status' => 'Under Review', 'remarks' => 'PRIVATE-OCA-REVIEW-ONLY',
        ]);
        $this->postJson('/track/lookup', [
            'application_code' => $app->application_code, 'id_number' => $app->id_number,
        ])->assertOk()->assertDontSee('PRIVATE-OCA-REVIEW-ONLY')->assertJsonPath('remarks', '');
    }

    public function test_public_application_tracking_shows_explicit_corrections_without_private_audit_notes(): void
    {
        $app = $this->application();
        DB::table('applications')->where('application_id', $app->application_id)->update([
            'status' => 'Incomplete', 'current_stage' => 2, 'remarks' => 'PRIVATE-OCA-AUDIT-ONLY',
        ]);
        DB::table('application_status_history')->insert([
            'application_id' => $app->application_id, 'stage' => 2, 'status' => 'Incomplete',
            'remarks' => 'Corrections requested by OCA: Upload a readable supporting document.',
            'changed_by' => $app->user_id, 'changed_at' => now(),
        ]);
        $this->postJson('/track/lookup', [
            'application_code' => $app->application_code, 'id_number' => $app->id_number,
        ])->assertOk()->assertDontSee('PRIVATE-OCA-AUDIT-ONLY')
            ->assertJsonPath('remarks', 'Upload a readable supporting document.');
    }

    public function test_student_dashboard_totals_reconcile_with_owned_application_records(): void
    {
        $app = $this->application();
        $user = (array) DB::table('users')->where('user_id', $app->user_id)->first();
        unset($user['password'], $user['password_hash']);
        $own = DB::table('applications')->where('user_id', $app->user_id);
        $this->withSession(['user' => $user])->get('/student/dashboard')->assertOk()
            ->assertViewHas('statTotal', (clone $own)->count())
            ->assertViewHas('statApproved', (clone $own)->where('status', 'Approved')->count())
            ->assertViewHas('statPending', (clone $own)->whereIn('status', ['Pending', 'Under Review', 'Evaluation', 'Incomplete'])->count())
            ->assertViewHas('statRejected', (clone $own)->where('status', 'Rejected')->count());
    }
}
