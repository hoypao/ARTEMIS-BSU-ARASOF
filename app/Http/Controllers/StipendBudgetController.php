<?php

namespace App\Http\Controllers;

use App\Services\StipendBudget;
use App\Services\StudentRecordsSchema;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StipendBudgetController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'budget_year' => 'required|integer|between:2000,'.(today()->year + 1),
            'allocation' => ['required', 'numeric', 'min:0.01', 'regex:/^[0-9]{1,12}(\.[0-9]{1,2})?$/'],
            'reference' => 'required|string|max:150',
            'revision' => 'required|integer|min:0',
        ]);
        StudentRecordsSchema::budgets();
        $year = (int) $data['budget_year'];
        $back = redirect()->route('admin.stipends.index', $year === today()->year ? [] : ['budgetYear' => $year]);
        try {
            $saved = DB::transaction(function () use ($data) {
                $previous = DB::table('stipend_budget_revisions')->where('campus', StipendBudget::CAMPUS)
                    ->where('budget_year', $data['budget_year'])->orderByDesc('revision')->lockForUpdate()->first();
                if ((int) $previous?->revision !== (int) $data['revision']) {
                    return false;
                }
                DB::table('stipend_budget_revisions')->insert([
                    'campus' => StipendBudget::CAMPUS, 'budget_year' => $data['budget_year'], 'revision' => $data['revision'] + 1,
                    'reference' => $data['reference'], 'allocation' => $data['allocation'],
                    'officer_id' => current_user()['user_id'], 'recorded_at' => now(),
                ]);
                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $saved = false;
        }
        $back->with($saved ? 'budget_success' : 'budget_error', $saved
            ? 'Annual campus allocation saved. Payment records are unchanged.'
            : 'The allocation changed while you were editing. Check the latest amount before saving.');
        return $request->expectsJson() ? response()->json(['redirect' => $back->getTargetUrl()]) : $back;
    }
}
