<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditionWorkflowTest extends TestCase
{
    public static function validTransitions(): array
    {
        return [
            ['Draft', 'Endorsed for Approval'],
            ['Endorsed for Approval', 'Approved'],
            ['Endorsed for Approval', 'Rejected'],
            ['Approved', 'Published'],
            ['Published', 'Closed'],
            ['Rejected', 'Draft'],
        ];
    }

    #[DataProvider('validTransitions')]
    public function test_official_call_sequence_allows_only_the_next_recorded_step(string $from, string $to): void
    {
        $this->assertTrue(audition_call_can_transition($from, $to));
    }

    public function test_call_cannot_skip_endorsement_and_approval(): void
    {
        $this->assertFalse(audition_call_can_transition('Draft', 'Published'));
        $this->assertFalse(audition_call_can_transition('Endorsed for Approval', 'Published'));
        $this->assertFalse(audition_call_can_transition('Closed', 'Published'));
        $this->assertFalse(audition_call_can_transition('Unknown', 'Published'));
    }

    public function test_only_published_call_inside_window_accepts_registration(): void
    {
        $at = strtotime('2026-09-15 10:00:00');
        $open = ['status' => 'Published', 'registration_opens_at' => '2026-09-14 08:00:00', 'registration_closes_at' => '2026-09-16 17:00:00'];
        $early = array_merge($open, ['registration_opens_at' => '2026-09-16 08:00:00']);
        $late = array_merge($open, ['registration_closes_at' => '2026-09-14 17:00:00']);

        $this->assertTrue(audition_call_accepts_registration($open, $at));
        $this->assertFalse(audition_call_accepts_registration($early, $at));
        $this->assertFalse(audition_call_accepts_registration($late, $at));
        $this->assertFalse(audition_call_accepts_registration(array_merge($open, ['status' => 'Approved']), $at));
    }

    public function test_published_call_may_use_an_open_ended_window(): void
    {
        $this->assertTrue(audition_call_accepts_registration([
            'status' => 'Published',
            'registration_opens_at' => null,
            'registration_closes_at' => null,
        ], strtotime('2026-09-15 10:00:00')));
    }

    public function test_final_application_locks_audition_rating(): void
    {
        foreach (['Approved', 'Rejected'] as $status) {
            $reason = audition_rating_lock_reason([
                'status' => $status,
                'current_stage' => 5,
                'audition_call_id' => 10,
                'call_status' => 'Published',
            ]);

            $this->assertNotNull($reason);
            $this->assertStringContainsString('released final result', $reason);
        }
    }

    public function test_linked_application_requires_a_published_call_for_rating(): void
    {
        $this->assertNotNull(audition_rating_lock_reason([
            'status' => 'Evaluation',
            'current_stage' => 3,
            'audition_call_id' => 10,
            'call_status' => 'Closed',
        ]));

        $this->assertNull(audition_rating_lock_reason([
            'status' => 'Evaluation',
            'current_stage' => 3,
            'audition_call_id' => 10,
            'call_status' => 'Published',
        ]));
    }

    public function test_legacy_unlinked_application_remains_rateable(): void
    {
        $this->assertNull(audition_rating_lock_reason([
            'status' => 'Evaluation',
            'current_stage' => 3,
            'audition_call_id' => null,
            'call_status' => null,
        ]));
    }

    public function test_trainer_can_rate_only_during_audition_evaluation_stage(): void
    {
        $before = audition_rating_lock_reason([
            'status' => 'Under Review',
            'current_stage' => 2,
            'audition_call_id' => 10,
            'call_status' => 'Published',
        ]);
        $after = audition_rating_lock_reason([
            'status' => 'Evaluation',
            'current_stage' => 4,
            'audition_call_id' => 10,
            'call_status' => 'Published',
        ]);

        $this->assertStringContainsString('Waiting for OCA', $before);
        $this->assertStringContainsString('now with OCA for decision and release', $after);
    }
}
