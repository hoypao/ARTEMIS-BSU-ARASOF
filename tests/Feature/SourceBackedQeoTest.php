<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceBackedQeoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reference_targets_never_create_achievements_or_change_held_pathfit(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 12:00:00', 'Asia/Manila'));
        $before = compute_qeo_kpis(getDB());
        $this->setReference([
            $this->target(1, 25, 'Semi-Annual', 1),
            $this->target(2, 999, 'Annual', 1),
            $this->target(11, 98, 'Semi-Annual', 4),
            $this->target(12, 0, 'Monthly', 4),
        ]);

        $after = compute_qeo_kpis(getDB());
        $this->assertSame(25.0, $after['metrics']['stipend']['target']);
        $this->assertSame($before['metrics']['stipend']['actual'], $after['metrics']['stipend']['actual']);
        $this->assertSame($before['metrics']['pathfit'], $after['metrics']['pathfit']);
        $this->assertSame('Semi-Annual', $after['metrics']['satisfaction']['monitoring_frequency']);
        $this->assertSame('QEO Obj. 11 (Semi-Annual)', $after['metrics']['satisfaction']['citation']);
        $this->assertSame('QEO Obj. 10 (Annual)', $after['metrics']['delegate_safety']['citation']);
        $this->assertSame(0, DB::table('qeo_measurements')->count());
        $this->assertFalse($after['metrics']['complaints']['hasEvidence']);
        $this->assertNull($after['metrics']['complaints']['actual']);
        $this->assertSame('Awaiting Evidence', $after['metrics']['complaints']['status']);
    }

    public function test_invalid_and_out_of_period_reference_values_do_not_override_targets(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 12:00:00', 'Asia/Manila'));
        DB::table('settings')->where('setting_key', 'oca_policy_reference_data')->delete();
        $before = compute_qeo_kpis(getDB());
        $old = $this->target(1, 999, 'Annual', 1);
        $old['period'] = 'January-December 2025';
        $this->setReference([
            $old,
            $this->target(1, 0, 'Annual', 1),
            $this->target(11, 101, 'Semi-Annual', 4),
            $this->target(12, -1, 'Monthly', 4),
        ]);
        $after = compute_qeo_kpis(getDB());
        foreach (['stipend', 'satisfaction', 'complaints'] as $key) {
            $this->assertSame($before['metrics'][$key]['target'], $after['metrics'][$key]['target']);
        }
    }

    public function test_stipend_objective_counts_distinct_students_by_documented_payment_date(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 12:00:00', 'Asia/Manila'));
        $studentIds = DB::table('users')->where('role', 'student')->limit(2)->pluck('user_id')->all();
        $this->assertCount(2, $studentIds);
        DB::table('stipend_disbursements')->whereIn('application_id', DB::table('applications')
            ->select('application_id')->whereIn('user_id', $studentIds))->delete();
        $before = compute_qeo_kpis(getDB())['metrics']['stipend']['actual'];
        $typeId = DB::table('application_types')->where('code', 'stipend')->value('type_id');
        $applications = [];
        foreach ([$studentIds[0], $studentIds[0], $studentIds[1]] as $studentId) {
            $applications[] = DB::table('applications')->insertGetId([
                'application_code' => 'QEO-STIP-'.uniqid(),
                'user_id' => $studentId, 'type_id' => $typeId, 'status' => 'Approved',
            ]);
        }
        DB::table('stipend_disbursements')->insert([
            ['application_id' => $applications[0], 'status' => 'Released', 'payment_date' => '2026-12-01', 'payment_reference' => 'Payment A'],
            ['application_id' => $applications[1], 'status' => 'Released', 'payment_date' => '2026-12-02', 'payment_reference' => 'Payment B'],
            ['application_id' => $applications[2], 'status' => 'For Release', 'payment_date' => null, 'payment_reference' => null],
        ]);
        $this->assertSame($before + 1, compute_qeo_kpis(getDB())['metrics']['stipend']['actual']);

        DB::table('stipend_disbursements')->where('application_id', $applications[2])->update([
            'status' => 'Released', 'payment_date' => '2026-12-03', 'payment_reference' => 'Payment C',
        ]);
        $this->assertSame($before + 1, compute_qeo_kpis(getDB())['metrics']['stipend']['actual']);
        $this->travel(1)->day();
        $this->assertSame($before + 2, compute_qeo_kpis(getDB())['metrics']['stipend']['actual']);
    }

    private function setReference(array $targets): void
    {
        DB::table('settings')->updateOrInsert(['setting_key' => 'oca_policy_reference_data'], [
            'setting_value' => json_encode(['qeo_target_reference' => $targets], JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
    }

    private function target(int $objective, int $target, string $frequency, int $page): array
    {
        return [
            'objective' => $objective, 'target' => $target, 'monitoring_frequency' => $frequency,
            'source_id' => 'qeo2026', 'period' => 'January-December 2026', 'pdf_page' => $page,
        ];
    }
}
