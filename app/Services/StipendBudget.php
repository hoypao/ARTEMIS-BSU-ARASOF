<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StipendBudget
{
    // This installation serves one campus. Keep years and campuses distinct.
    public const CAMPUS = 'ARASOF-Nasugbu';
    public const DEMO_YEAR = 2026;
    public const DEMO_SAMPLE_EXPENSE_PESOS = 355_200;

    public static function amounts(?int $allocation, int $released, int $pending): array
    {
        // Arithmetic in centavos. Pending obligations never change utilization.
        $known = $allocation > 0;
        return [
            'rate' => $known ? round($released * 100 / $allocation, 2) : null,
            'remaining' => $known ? $allocation - $released : null,
            'afterPending' => $known ? $allocation - $released - $pending : null,
        ];
    }

    public static function demoPreview(int $released, mixed $sampleExpense = null): array
    {
        // Five stipend scholarship estimates from the Culture and Arts Development Manual, page 48.
        $allocation = 355_200_000;
        $expenses = $released;
        $sample = null;
        $invalidSample = false;
        if ($sampleExpense !== null) {
            if (is_string($sampleExpense) && preg_match('/\A([0-9]{1,12})(?:\.([0-9]{1,2}))?\z/', $sampleExpense, $parts)) {
                $expenses = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
                $sample = number_format($expenses / 100, 2, '.', '');
            } else {
                $invalidSample = true;
            }
        }

        return compact('allocation', 'expenses', 'sample', 'invalidSample') + [
            'rate' => self::amounts($allocation, $expenses, 0)['rate'],
        ];
    }

    public static function report(int $year): array
    {
        if ($year < 2000 || $year > today()->year + 1) {
            $year = today()->year;
        }
        $revisions = Schema::hasTable('stipend_budget_revisions')
            ? DB::table('stipend_budget_revisions as b')->where('b.campus', self::CAMPUS)->where('b.budget_year', $year)
                ->leftJoin('users as u', 'u.user_id', '=', 'b.officer_id')
                ->orderByDesc('revision')->get(['b.*', 'u.first_name', 'u.last_name'])
            : collect();
        $current = $revisions->first();
        $start = $year.'-01-01';
        $middle = $year.'-07-01';
        $end = ($year + 1).'-01-01';
        $payments = DB::table('stipend_disbursements as d')->join('applications as a', 'a.application_id', '=', 'd.application_id')
            ->where('d.status', 'Released')->whereRaw("NULLIF(TRIM(d.payment_reference),'') IS NOT NULL")
            ->where('d.payment_date', '>=', $start)->where('d.payment_date', '<', $end)
            ->where('d.payment_date', '<=', today()->toDateString())
            ->orderByDesc('d.payment_date')->orderByDesc('d.application_id')
            ->get(['a.user_id', 'a.application_code', 'd.payment_date', 'd.payment_reference', 'd.computed_amount']);
        $first = $payments->where('payment_date', '<', $middle)->unique('user_id')->count();
        $second = $payments->where('payment_date', '>=', $middle)->unique('user_id')->count();
        $allocation = $current ? (int) round($current->allocation * 100) : null;
        $released = $payments->sum(fn ($d) => (int) round($d->computed_amount * 100));
        $pending = (int) round(DB::table('stipend_disbursements')->where('status', 'For Release')
            ->where('verified_at', '>=', $start)->where('verified_at', '<', $end)->sum('computed_amount') * 100);
        return compact('year', 'current', 'revisions', 'allocation', 'released', 'pending', 'first', 'second', 'payments')
            + self::amounts($allocation, $released, $pending);
    }
}
