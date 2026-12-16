<?php

namespace Tests\Unit;

use App\Services\GraduationRegistry;
use App\Services\StipendBudget;
use App\Services\TrainingAttendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LivePanelTest extends TestCase
{
    public function test_database_timestamp_at_manila_midnight(): void
    {
        foreach (['mysql', 'mariadb'] as $driver) {
            $offset = config("database.connections.$driver.timezone");
            $this->assertSame('+08:00', $offset);
            $time = new \DateTimeImmutable('2026-12-15T18:16:37Z');
            $this->assertSame('2026-12-16 02:16', $time->setTimezone(new \DateTimeZone($offset))->format('Y-m-d H:i'));
        }
    }

    public function test_stipend_views_show_actual_expenses_and_approved_budget_metric(): void
    {
        $budget = [
            'year' => 2026, 'released' => 40000, 'pending' => 10000,
            'current' => null, 'first' => 0, 'second' => 0,
            'payments' => collect([(object) [
                'application_code' => 'APP-TEST-001', 'payment_date' => '2026-11-20',
                'payment_reference' => 'PAY-TEST-001', 'computed_amount' => '400.00',
            ]]),
        ];
        foreach (['partials.stipend_budget', 'partials.stipend_snapshot'] as $view) {
            $withoutAllocation = view($view, ['allocation' => null] + $budget + StipendBudget::amounts(null, 40000, 10000))->render();
            $this->assertStringContainsString('Not available', $withoutAllocation);
            $this->assertStringContainsString('Not set', $withoutAllocation);

            $allocation = 250000;
            $html = view($view, ['allocation' => $allocation] + $budget + StipendBudget::amounts($allocation, 40000, 10000))->render();
            $this->assertStringContainsString('Actual expenses', $html);
            $this->assertStringContainsString('Budget allocation', $html);
            $this->assertStringContainsString('Utilization rate', $html);
            $this->assertStringContainsString('₱400.00', $html);
            $this->assertStringContainsString('₱2,500.00', $html);
            $this->assertStringContainsString('16.00%', $html);
            $this->assertStringNotContainsString('Manual estimate', $html);
            $this->assertStringNotContainsString('Documented releases', $html);
            $this->assertStringNotContainsString('Estimated remaining balance', $html);
            $this->assertStringContainsString('Transaction history', $html);
        }

        $finance = view('partials.stipend_budget', ['allocation' => null] + $budget + StipendBudget::amounts(null, 40000, 10000))->render();
        $this->assertStringContainsString('APP-TEST-001', $finance);
        $this->assertStringContainsString('PAY-TEST-001', $finance);
        $this->assertStringContainsString('Nov 20, 2026', $finance);

        $renderOverview = fn ($rate) => view('partials.overview_stipend', [
            'budget' => ['year' => 2026, 'rate' => $rate],
        ])->render();
        $this->assertStringContainsString('Approved allocation pending', $renderOverview(null));
        $this->assertStringContainsString('Not available', $renderOverview(null));
        $this->assertStringContainsString('0.00%', $renderOverview(0));
    }

    public function test_stipend_demo_previews_the_manual_amount_without_an_official_allocation(): void
    {
        $budget = [
            'year' => 2026, 'released' => 0, 'pending' => 0, 'allocation' => null,
            'current' => null, 'first' => 0, 'second' => 0, 'payments' => collect(),
        ] + StipendBudget::amounts(null, 0, 0);
        $preview = ['stipendDemo' => StipendBudget::demoPreview($budget['released'])] + $budget;
        $withSample = ['stipendDemo' => StipendBudget::demoPreview($budget['released'], '355200')] + $budget;
        foreach (['partials.stipend_budget', 'partials.stipend_snapshot'] as $view) {
            $html = view($view, $preview)->render();
            $this->assertStringContainsString('Demo only', $html);
            $this->assertStringNotContainsString('Open demo with sample data', $html);
            $this->assertStringContainsString('₱3,552,000.00', $html);
            $this->assertStringContainsString('0.00%', $html);
            $this->assertStringNotContainsString('name="allocation"', $html);
            $this->assertStringNotContainsString('action="'.route('admin.stipend-budget').'"', $html);

            $sample = view($view, $withSample)->render();
            $this->assertStringContainsString('name="demo_expenses" value="355200.00"', $sample);
            $this->assertStringContainsString('₱355,200.00', $sample);
            $this->assertStringContainsString('10.00%', $sample);
            $this->assertStringContainsString('demo_expenses=355200.00', $sample);

            $official = view($view, $budget)->render();
            $this->assertStringContainsString('Not available', $official);
            $this->assertStringNotContainsString('₱3,552,000.00', $official);
            $this->assertStringNotContainsString('name="demo_expenses"', $official);
            $this->assertStringContainsString('Open demo with sample data', $official);
            $this->assertStringContainsString('stipend_demo=1&amp;demo_expenses=355200', $official);
        }

        $finance = view('partials.stipend_budget', $withSample)->render();
        $this->assertStringContainsString('Sample transaction for this preview.', $finance);
        $this->assertStringContainsString('<td>₱355,200.00</td>', $finance);
        $this->assertStringContainsString('No released stipend payments for 2026.', view('partials.stipend_budget', $budget)->render());

        $this->assertSame(1.0, StipendBudget::demoPreview(3_552_000)['rate']);
        $this->assertSame(0.0, StipendBudget::demoPreview(3_552_000, '0')['rate']);
        $this->assertSame(12345, StipendBudget::demoPreview(0, '123.45')['expenses']);
        foreach (['-1', '1e3', '0.001', '1000000000000', ['1000']] as $invalid) {
            $result = StipendBudget::demoPreview(3_552_000, $invalid);
            $this->assertTrue($result['invalidSample']);
            $this->assertNull($result['sample']);
            $this->assertSame(1.0, $result['rate']);
        }
    }

    public function test_closed_roster_keeps_missed_scans_separate_from_absences(): void
    {
        $s = (object) ['starts_at' => '09:30:00', 'ends_at' => '10:00:00', 'break_minutes' => 0, 'closed_at' => null];
        $empty = array_fill_keys(['scan_in','scan_out','corrected_in','corrected_out','corrected_at','returned_at','excused_at','verified_at'], null);
        $this->assertSame('Expected', TrainingAttendance::describe((object) $empty, $s)->label);
        $s->closed_at = '2026-12-14 10:01:00';
        $in = ['scan_in' => '2026-12-14 09:31:00'];
        $out = ['scan_out' => '2026-12-14 09:46:00'];
        $rows = collect([[], $in, $out, ['excused_at' => $s->closed_at], $in + $out + ['verified_at' => $s->closed_at]])
            ->map(fn ($row) => TrainingAttendance::describe((object) ($row + $empty), $s));
        $this->assertSame(['attended' => 1, 'absent' => 1, 'excused' => 1, 'incomplete' => 2,
            'pending' => 0, 'cancelled' => 0, 'minutes' => 15], TrainingAttendance::summary($rows));
    }

    public function test_graduation_confirmation_archives_once_and_preserves_history(): void
    {
        $schema = \Mockery::mock();
        Schema::swap($schema);
        $schema->shouldReceive('hasTable')->with('student_archive_actions')->twice()->andReturnTrue();
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($run) => $run());
        $users = \Mockery::mock();
        DB::shouldReceive('table')->with('users')->twice()->andReturn($users);
        $users->shouldReceive('where')->with('role', 'student')->twice()->andReturnSelf();
        $users->shouldReceive('where')->with('user_id', 71)->twice()->andReturnSelf();
        $users->shouldReceive('where')->with('id_number', '20-54321')->twice()->andReturnSelf();
        $users->shouldReceive('lockForUpdate')->twice()->andReturn($users);
        $users->shouldReceive('first')->twice()->andReturn((object) ['graduation_archived_at' => null],
            (object) ['graduation_archived_at' => '2026-12-14 12:00:00']);
        $users->shouldReceive('whereNull')->once()->with('graduation_archived_at')->andReturnSelf();
        $users->shouldReceive('update')->once()->withArgs(fn ($values) =>
            count($values) === 2 && $values['graduation_archived_at'] && $values['graduation_archived_by'] === 12)->andReturn(1);
        $history = \Mockery::mock();
        DB::shouldReceive('table')->once()->with('student_archive_actions')->andReturn($history);
        $history->shouldReceive('insert')->once()->withArgs(fn ($entry) =>
            $entry['action'] === 'archive' && $entry['user_id'] === 71 && $entry['officer_id'] === 12)->andReturnTrue();
        $this->assertSame(1, GraduationRegistry::confirm(71, '20-54321', 12));
        $this->assertSame(0, GraduationRegistry::confirm(71, '20-54321', 12));
    }
}
