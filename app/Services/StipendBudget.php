<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StipendBudget
{
    // This installation serves one campus. Keep years and campuses distinct.
    public const CAMPUS = 'ARASOF-Nasugbu';

    public const RELEASE_PREVIEW_APPLICATION = 'APP-2026-019';
    public const RELEASE_PREVIEW_AMOUNT = 6_000; // Centavos.
    public const RELEASE_PREVIEW_DATE = '2026-12-16';
    public const RELEASE_PREVIEW_REFERENCE = 'PREVIEW-STP-2026-019';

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
