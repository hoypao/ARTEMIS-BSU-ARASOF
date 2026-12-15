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

    public function test_conflicted_audition_moves_to_a_free_time_on_the_same_day_only(): void
    {
        $now = strtotime('2026-12-16 10:00:00');
        $call = [
            'status' => 'Published', 'audition_at' => '2026-12-26 09:00:00',
            'registration_opens_at' => '2026-12-16 08:00:00', 'registration_closes_at' => '2026-12-25 23:59:00',
        ];
        $busy = [$call['audition_at'], '2026-12-26 10:00:00', '2026-12-26 10:30:00'];
        $this->assertSame('2026-12-26 09:30:00', audition_replacement_time($call, '09:30', $busy, $now));
        foreach (['09:00', '10:00', '10:30', '24:01', '2026-12-27 09:30'] as $time) {
            $this->assertNull(audition_replacement_time($call, $time, $busy, $now));
        }
        $this->assertNull(audition_replacement_time($call, '09:30', [], $now));
        $this->assertNull(audition_replacement_time(['status' => 'Closed'] + $call, '09:30', $busy, $now));
        $this->assertNull(audition_replacement_time(['registration_closes_at' => '2026-12-26 08:00:00'] + $call, '08:00', $busy, $now));
        $this->assertNull(audition_replacement_time($call, '09:30', $busy, strtotime('2026-12-26 10:00:00')));
    }

    public function test_only_an_empty_open_call_with_an_assigned_conflict_offers_a_time_change(): void
    {
        $call = [
            'title' => 'Dance', 'rpag_group' => 'Company', 'talent_category_id' => 1, 'status' => 'Published',
            'registration_opens_at' => now()->subDay()->toDateTimeString(),
            'registration_closes_at' => now()->addDay()->toDateTimeString(),
            'audition_at' => now()->addDays(2)->toDateTimeString(), 'applicant_count' => 0,
            'venue' => 'Online', 'approval_reference' => 'Demo', 'selection_criteria' => null,
        ];
        $evaluator = [['trainer_id' => 5, 'trainer_name' => 'Trainer']];
        $availability = [['trainerId' => 5, 'trainerName' => 'Trainer', 'assigned' => true, 'conflictCallCodes' => ['OTHER']]];
        $html = view('partials.admin_audition_calls', [
            'calls' => [
                ['audition_call_id' => 1, 'call_code' => 'EMPTY'] + $call,
                ['audition_call_id' => 2, 'call_code' => 'EXISTING', 'applicant_count' => 3] + $call,
                ['audition_call_id' => 3, 'call_code' => 'FREE'] + $call,
            ],
            'talentCategoriesList' => [['category_id' => 1, 'name' => 'Dance']],
            'assignmentsByCall' => [1 => $evaluator, 2 => $evaluator],
            'trainerAvailabilityByCall' => [1 => $availability, 2 => $availability], 'ratingsByCall' => [],
        ])->render();
        $this->assertSame(1, substr_count($html, '/admin/audition-calls/reschedule'));
        $this->assertMatchesRegularExpression('~audition-calls/reschedule"[^>]*>\s*<input[^>]+>\s*<input[^>]*name="audition_call_id" value="1"~', $html);
    }

    public function test_replacement_requires_an_approved_call_opening_now_at_the_same_time(): void
    {
        $at = strtotime('2026-12-16 12:00:00');
        $old = [
            'status' => 'Published', 'audition_at' => '2026-12-26 09:00:00',
            'registration_opens_at' => '2026-12-09 12:00:00', 'registration_closes_at' => '2026-12-25 23:59:00',
        ];
        $new = ['status' => 'Approved'] + $old;
        $this->assertTrue(audition_can_replace_registration($new, $old, $at));
        $this->assertFalse(audition_can_replace_registration(['status' => 'Draft'] + $new, $old, $at));
        $this->assertFalse(audition_can_replace_registration($new, ['status' => 'Closed'] + $old, $at));
        $this->assertFalse(audition_can_replace_registration($new, ['audition_at' => '2026-12-26 10:00:00'] + $old, $at));
        $this->assertFalse(audition_can_replace_registration(['registration_opens_at' => '2026-12-17 09:00:00'] + $new, $old, $at));
        $ended = ['registration_closes_at' => date('Y-m-d H:i:s', $at - 1)] + $old;
        $this->assertFalse(audition_can_replace_registration($new, $ended, $at));
        $this->assertFalse(audition_call_accepts_registration($ended, $at));
    }

    public function test_publishing_never_selects_a_registration_to_end_by_default(): void
    {
        $slot = now()->addDays(5)->toDateTimeString();
        $base = [
            'title' => 'Dance', 'rpag_group' => 'Company', 'talent_category_id' => 1, 'status' => 'Published',
            'registration_opens_at' => now()->subDay()->toDateTimeString(),
            'registration_closes_at' => now()->addDay()->toDateTimeString(), 'audition_at' => $slot,
            'applicant_count' => 0, 'venue' => 'Online', 'approval_reference' => 'Demo', 'selection_criteria' => null,
        ];
        $html = view('partials.admin_audition_calls', [
            'calls' => [
                ['audition_call_id' => 1, 'call_code' => 'PREVIOUS'] + $base,
                ['audition_call_id' => 2, 'call_code' => 'NEW', 'status' => 'Approved'] + $base,
                ['audition_call_id' => 3, 'call_code' => 'OTHER', 'audition_at' => now()->addDays(6)->toDateTimeString()] + $base,
            ],
            'talentCategoriesList' => [['category_id' => 1, 'name' => 'Dance']],
            'assignmentsByCall' => [], 'trainerAvailabilityByCall' => [], 'ratingsByCall' => [],
        ])->render();
        $this->assertSame(1, substr_count($html, 'name="replace_registration_id"'));
        $this->assertMatchesRegularExpression('/name="replace_registration_id">\s*<option value="">Keep all other registrations open<\/option>\s*<option value="1">PREVIOUS · Dance<\/option>\s*<\/select>/', $html);
    }

    public function test_student_cards_and_options_distinguish_calls_with_the_same_title(): void
    {
        $base = [
            'title' => 'Contemporary Dance Audition', 'rpag_group' => 'Dance Company',
            'registration_opens_at' => null, 'registration_closes_at' => null,
            'status' => 'Published', 'venue' => 'Online',
        ];
        $calls = $labels = [];
        foreach ([1 => '09:00', 2 => '10:00'] as $id => $time) {
            $call = $base + [
                'audition_call_id' => $id, 'call_code' => "CALL-$id",
                'audition_at' => "2026-12-26 $time:00",
            ];
            $calls[] = $call;
            $labels[$id] = student_audition_label($call, 'Contemporary Dance (Dance Company)');
        }

        $html = view('partials.student_recruitment_guide', [
            'visibleAuditionCalls' => $calls, 'publishedAuditionCalls' => $calls,
            'callOrder' => 'newest', 'auditionLabels' => $labels, 'auditionTimes' => [],
            'applicationsByCall' => [1 => ['application_id' => 42]],
        ])->render();
        $this->assertSame(2, substr_count($html, '<small>Category</small>'));
        $this->assertSame(2, substr_count($html, 'Contemporary Dance'));
        $this->assertMatchesRegularExpression('/CALL-1.*9:00 AM.*View my application.*CALL-2.*10:00 AM.*data-apply-call="2"/s', $html);
        $this->assertStringStartsWith('Contemporary Dance · 9:00 AM · CALL-1', $labels[1]['option']);
        $this->assertStringStartsWith('Contemporary Dance · 10:00 AM · CALL-2', $labels[2]['option']);
    }

    public function test_a_distinct_audition_title_is_preserved_and_missing_discipline_is_not_invented(): void
    {
        $call = ['call_code' => 'CALL-3', 'title' => 'Spring Showcase', 'rpag_group' => 'Choir', 'audition_at' => null];
        $label = student_audition_label($call, 'Choral Singing (Choir)');
        $this->assertSame('Spring Showcase', $label['title']);
        $this->assertSame('Choral Singing · CALL-3 · Spring Showcase · Choir', $label['option']);
        $this->assertSame('Spring Showcase · CALL-3 · Choir', student_audition_label($call, null)['option']);
    }

    public function test_oca_distinguishes_published_calls_from_current_registration_and_explains_dance_scoring(): void
    {
        $call = static fn (int $id, int $category, int $start, int $end, string $status = 'Published') => [
            'audition_call_id' => $id, 'call_code' => 'CALL-'.$id, 'talent_category_id' => $category,
            'status' => $status, 'title' => 'Call '.$id, 'rpag_group' => 'Group',
            'registration_opens_at' => now()->addDays($start)->toDateTimeString(),
            'registration_closes_at' => now()->addDays($end)->toDateTimeString(),
            'applicant_count' => 0, 'venue' => null, 'audition_at' => null,
            'approval_reference' => null, 'selection_criteria' => null,
        ];
        $html = view('partials.admin_audition_calls', [
            'calls' => [
                $call(1, 1, -4, -1), $call(2, 2, -1, 1), $call(3, 2, 2, 4), $call(4, 2, -1, 1, 'Closed'),
            ],
            'talentCategoriesList' => [['category_id' => 1, 'name' => 'Dance'], ['category_id' => 2, 'name' => 'Music']],
            'assignmentsByCall' => [], 'trainerAvailabilityByCall' => [], 'ratingsByCall' => [],
        ])->render();

        $this->assertStringContainsString('3 published · 1 accepting applications now', $html);
        $this->assertSame(1, substr_count($html, 'Registration open</small>'));
        $this->assertSame(1, substr_count($html, 'Registration ended'));
        $this->assertSame(1, substr_count($html, 'Registration opens '.now()->addDays(2)->format('M j, Y')));
        $this->assertSame(1, substr_count($html, 'makes trainer feedback optional'));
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
