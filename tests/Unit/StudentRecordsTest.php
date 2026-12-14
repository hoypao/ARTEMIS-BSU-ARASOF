<?php

namespace Tests\Unit;

use App\Services\BenefitChecklist;
use App\Services\StipendBudget;
use App\Services\TrainingAttendance;
use PHPUnit\Framework\TestCase;

class StudentRecordsTest extends TestCase
{
    public function test_unallocated_and_overspent_budgets_are_distinct(): void
    {
        $this->assertNull(StipendBudget::amounts(null, 60000, 2000)['rate']);
        $this->assertNull(StipendBudget::amounts(0, 0, 0)['remaining']);
        $this->assertSame([
            'rate' => 120.0, 'remaining' => -20000, 'afterPending' => -22000,
        ], StipendBudget::amounts(100000, 120000, 2000));
    }

    public function test_for_release_is_excluded_from_utilization_and_remaining(): void
    {
        $report = StipendBudget::amounts(250000, 40000, 10000);
        $this->assertSame(16.0, $report['rate']);
        $this->assertSame(210000, $report['remaining']);
        $this->assertSame(200000, $report['afterPending']);
    }

    public function test_only_complete_minutes_during_the_scheduled_slot_count(): void
    {
        $this->assertSame(105, TrainingAttendance::minutes('15:00', '17:00', '14:45:02', '17:04:30', 15));
        $this->assertSame(89, TrainingAttendance::minutes('15:00', '17:00', '15:10:20', '16:55:00', 15));
        $this->assertSame(0, TrainingAttendance::minutes('15:00', '17:00', '16:55', '17:00', 10));
    }

    public function test_absence_requires_closed_session_and_no_scans_or_excuse(): void
    {
        $session = (object) ['closed_at' => null];
        $entry = (object) ['scan_in' => null, 'scan_out' => null, 'excused_at' => null, 'corrected_at' => null, 'returned_at' => null];
        $this->assertSame('Expected', TrainingAttendance::describe($entry, $session)->label);
        $session->closed_at = '2026-12-14 17:00:00';
        $this->assertSame('Absent', TrainingAttendance::describe($entry, $session)->label);
        $entry->scan_in = '2026-12-14 15:05:09';
        $this->assertSame('Missing time out', TrainingAttendance::describe($entry, $session)->label);
        $entry->scan_in = null;
        $entry->scan_out = '2026-12-14 17:01:10';
        $this->assertSame('Missing time in', TrainingAttendance::describe($entry, $session)->label);
        $entry->scan_out = null;
        $entry->excused_at = '2026-12-14 16:03:03';
        $this->assertSame('Excused', TrainingAttendance::describe($entry, $session)->label);
    }

    public function test_correction_needs_oca_review_and_preserves_qr_time(): void
    {
        $session = (object) ['closed_at' => '2026-12-14 18:00:00', 'starts_at' => '15:00', 'ends_at' => '17:00', 'break_minutes' => 10];
        $entry = (object) ['scan_in' => '2026-12-14 15:01:00', 'scan_out' => null, 'corrected_in' => '15:05:00',
            'corrected_out' => '16:35:00', 'corrected_at' => '2026-12-14 19:00:00',
            'excused_at' => null, 'verified_at' => null, 'returned_at' => null];
        $this->assertSame('For review', TrainingAttendance::describe($entry, $session)->label);
        $entry->verified_at = '2026-12-14 19:05:00';
        $this->assertSame('Attended', TrainingAttendance::describe($entry, $session)->label);
        $this->assertSame(80, $entry->minutes);
        $this->assertSame('2026-12-14 15:01:00', $entry->scan_in);
    }

    public function test_membership_and_qualifying_event_are_separate_checks(): void
    {
        $checks = BenefitChecklist::forStudent(null, [], [], [], [], [['event_id' => 8]]);
        $this->assertTrue($checks['stipend']['blocked']);
        $this->assertFalse($checks['support']['blocked']);
        $this->assertTrue($checks['support']['checks'][0]['pass']);
        $this->assertNull($checks['stipend']['checks'][2]['pass']);
    }
}
