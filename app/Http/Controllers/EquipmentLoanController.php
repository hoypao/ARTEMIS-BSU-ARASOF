<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class EquipmentLoanController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'equipment_id' => ['required', 'integer', 'min:1'],
            'borrower_name' => ['required', 'string', 'max:150'],
            'borrower_group' => ['nullable', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . now()->toDateString()],
        ]);

        return DB::transaction(function () use ($data) {
            $item = DB::table('equipment_items')->where('equipment_id', $data['equipment_id'])->lockForUpdate()->first();
            if (!$item) {
                return response()->json(['message' => 'Inventory item not found.'], 404);
            }
            if ($item->condition_status !== 'Good') {
                return response()->json(['message' => 'Only serviceable equipment can be checked out.'], 409);
            }

            $alreadyBorrowed = DB::table('equipment_loans')->where('equipment_id', $item->equipment_id)
                ->whereNull('returned_at')->lockForUpdate()->first();
            $activeTransfer = DB::table('resource_share_requests')->where('equipment_id', $item->equipment_id)
                ->whereIn('status', ['Approved', 'In Transit'])->lockForUpdate()->first();
            if ($alreadyBorrowed || $activeTransfer) {
                return response()->json(['message' => 'This item is already borrowed or assigned to an active campus transfer.'], 409);
            }

            $id = DB::table('equipment_loans')->insertGetId($data + [
                'borrowed_at' => now(),
                'released_by' => current_user()['user_id'],
            ], 'loan_id');
            return response()->json(['loan_id' => $id], 201);
        });
    }

    public function receive(Request $request, int $loanId): JsonResponse
    {
        $data = $request->validate([
            'return_condition' => ['required', Rule::in(ARTEMIS_EQUIPMENT_CONDITIONS)],
            'return_notes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($data['return_condition'] === 'Lost') {
            return response()->json(['message' => 'Use the incident report to record lost equipment. A return requires the item to be received.'], 422);
        }
        $equipmentId = DB::table('equipment_loans')->where('loan_id', $loanId)->value('equipment_id');
        if (!$equipmentId) {
            return response()->json(['message' => 'Loan not found.'], 404);
        }

        return DB::transaction(function () use ($loanId, $equipmentId, $data) {
            DB::table('equipment_items')->where('equipment_id', $equipmentId)->lockForUpdate()->first();
            $loan = DB::table('equipment_loans')->where('loan_id', $loanId)->lockForUpdate()->first();
            if ($loan->returned_at !== null) {
                return response()->json(['message' => 'This return has already been recorded.'], 409);
            }
            DB::table('equipment_loans')->where('loan_id', $loanId)->update($data + [
                'returned_at' => now(),
                'received_by' => current_user()['user_id'],
            ]);
            DB::table('equipment_items')->where('equipment_id', $equipmentId)
                ->update(['condition_status' => $data['return_condition']]);
            return response()->json(['loan_id' => $loanId]);
        });
    }
}
