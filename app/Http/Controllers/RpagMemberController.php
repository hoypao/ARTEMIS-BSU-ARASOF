<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RpagMemberController extends Controller
{
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_id' => ['required', 'integer', 'exists:performer_profiles,profile_id'],
            'active_member' => ['required', 'boolean'],
            'membership_started_at' => ['nullable', 'required_with:membership_verified_at', 'date', 'before_or_equal:today'],
            'active_semesters' => ['nullable', 'integer', 'min:0', 'max:30'],
            'membership_certificate_reference' => ['nullable', 'string', 'max:150'],
            'membership_verified_at' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:membership_started_at'],
            'member_role' => ['nullable', 'string', 'max:100'],
            'standing_status' => ['required', Rule::in(['Needs Verification', 'Good Standing', 'Development Support', 'Inactive'])],
            'development_goal' => ['nullable', 'string', 'max:1500'],
            'next_review_at' => ['nullable', 'date'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }
        $validated = $validator->validated();

        $active = (bool) $validated['active_member'];
        $reference = trim((string) ($validated['membership_certificate_reference'] ?? ''));
        $verifiedAt = $validated['membership_verified_at'] ?? null;
        $standing = $active ? $validated['standing_status'] : 'Inactive';

        if (($reference === '') !== ($verifiedAt === null)) {
            return response()->json(['error' => 'Membership verification date and certification reference must be recorded together.'], 422);
        }
        if ($standing === 'Good Standing' && (!$active || $reference === '' || $verifiedAt === null || ($validated['active_semesters'] ?? null) === null)) {
            return response()->json(['error' => 'Good Standing requires active status, exact active semesters, and verified membership evidence.'], 422);
        }
        if ($active && $standing === 'Inactive') {
            return response()->json(['error' => 'An active member cannot use the Inactive standing status.'], 422);
        }

        $adminId = (int) (current_user()['user_id'] ?? 0);
        $existing = DB::table('performer_profiles')->where('profile_id', $validated['profile_id'])->first();
        $verificationChanged = $existing
            && ((string) ($existing->membership_verified_at ?? '') !== (string) ($verifiedAt ?? '')
                || (string) ($existing->membership_certificate_reference ?? '') !== $reference);
        $verifiedBy = $verifiedAt
            ? ($verificationChanged ? $adminId : ($existing->membership_verified_by ?? $adminId))
            : null;
        DB::table('performer_profiles')->where('profile_id', $validated['profile_id'])->update([
            'active_member' => $active ? 1 : 0,
            'membership_started_at' => $validated['membership_started_at'] ?? null,
            'active_semesters' => $validated['active_semesters'] ?? null,
            'membership_certificate_reference' => $reference !== '' ? $reference : null,
            'membership_verified_at' => $verifiedAt,
            'membership_verified_by' => $verifiedBy,
            'member_role' => ($role = trim((string) ($validated['member_role'] ?? ''))) !== '' ? $role : null,
            'standing_status' => $standing,
            'development_goal' => ($goal = trim((string) ($validated['development_goal'] ?? ''))) !== '' ? $goal : null,
            'next_review_at' => $validated['next_review_at'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'RPAG member record updated.']);
    }

    public function storeParticipation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_id' => ['required', 'integer', 'exists:performer_profiles,profile_id'],
            'activity_type' => ['required', Rule::in([
                'Regular Training', 'Special Training', 'Rehearsal', 'Seminar / Workshop',
                'Immersion / Outreach', 'Competition', 'Performance', 'Other',
            ])],
            'title' => ['required', 'string', 'max:180'],
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'performer_role' => ['nullable', 'string', 'max:120'],
            'evidence_reference' => ['required', 'string', 'max:180'],
            'verification_status' => ['required', Rule::in(['Pending', 'Verified', 'Rejected'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }
        $validated = $validator->validated();

        $adminId = (int) (current_user()['user_id'] ?? 0);
        $isVerified = $validated['verification_status'] === 'Verified';
        $duplicate = DB::table('rpag_participation_records')
            ->where('profile_id', $validated['profile_id'])
            ->where('activity_type', $validated['activity_type'])
            ->where('title', trim($validated['title']))
            ->where('activity_date', $validated['activity_date'])
            ->where('evidence_reference', trim($validated['evidence_reference']))
            ->exists();
        if ($duplicate) {
            return response()->json(['error' => 'That participation evidence is already recorded for this member.'], 409);
        }
        $participationId = DB::table('rpag_participation_records')->insertGetId([
            'profile_id' => $validated['profile_id'],
            'activity_type' => $validated['activity_type'],
            'title' => trim($validated['title']),
            'activity_date' => $validated['activity_date'],
            'hours' => $validated['hours'] ?? null,
            'performer_role' => ($role = trim((string) ($validated['performer_role'] ?? ''))) !== '' ? $role : null,
            'evidence_reference' => trim($validated['evidence_reference']),
            'verification_status' => $validated['verification_status'],
            'verified_by' => $isVerified ? $adminId : null,
            'verified_at' => $isVerified ? now() : null,
            'notes' => ($notes = trim((string) ($validated['notes'] ?? ''))) !== '' ? $notes : null,
            'recorded_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'participation_id');

        return response()->json([
            'success' => true,
            'participation_id' => $participationId,
            'message' => 'Participation evidence recorded.',
        ]);
    }

    public function storeReview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_id' => ['required', 'integer', 'exists:performer_profiles,profile_id'],
            'review_date' => ['required', 'date', 'before_or_equal:today'],
            'progress_summary' => ['required', 'string', 'max:2500'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'development_needs' => ['required', 'string', 'max:2000'],
            'action_plan' => ['required', 'string', 'max:2500'],
            'next_review_at' => ['nullable', 'date', 'after_or_equal:review_date'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }
        $validated = $validator->validated();

        $adminId = (int) (current_user()['user_id'] ?? 0);
        $duplicate = DB::table('rpag_progress_reviews')
            ->where('profile_id', $validated['profile_id'])
            ->where('review_date', $validated['review_date'])
            ->where('progress_summary', trim($validated['progress_summary']))
            ->where('action_plan', trim($validated['action_plan']))
            ->exists();
        if ($duplicate) {
            return response()->json(['error' => 'That progress review is already recorded for this member.'], 409);
        }
        $reviewId = DB::transaction(function () use ($validated, $adminId) {
            $reviewId = DB::table('rpag_progress_reviews')->insertGetId([
                'profile_id' => $validated['profile_id'],
                'review_date' => $validated['review_date'],
                'progress_summary' => trim($validated['progress_summary']),
                'strengths' => ($strengths = trim((string) ($validated['strengths'] ?? ''))) !== '' ? $strengths : null,
                'development_needs' => trim($validated['development_needs']),
                'action_plan' => trim($validated['action_plan']),
                'next_review_at' => $validated['next_review_at'] ?? null,
                'reviewed_by' => $adminId,
                'created_at' => now(),
            ], 'review_id');

            DB::table('performer_profiles')->where('profile_id', $validated['profile_id'])->update([
                'next_review_at' => $validated['next_review_at'] ?? null,
                'updated_at' => now(),
            ]);

            return $reviewId;
        });

        return response()->json([
            'success' => true,
            'review_id' => $reviewId,
            'message' => 'Progress review recorded.',
        ]);
    }
}
