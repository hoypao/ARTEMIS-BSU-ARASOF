<?php

namespace App\Http\Controllers;

use App\Services\AuditionOnboarding;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RpagMemberController extends Controller
{
    public function onboardingQueue()
    {
        return response()->view('partials.admin_rpag_onboarding_queue', AuditionOnboarding::partitionQueue(AuditionOnboarding::pendingQueue()))
            ->header('Cache-Control', 'no-store, private');
    }

    public function searchStudents(Request $request)
    {
        $data = $request->validate(['query' => ['required', 'string', 'min:2', 'max:60']]);
        $search = trim($data['query']);
        $students = DB::table('users')->where('role', 'student')->where('status', 'active')
            ->whereNull('graduation_archived_at')
            ->whereNotNull('id_number')->where('id_number', '<>', '');
        foreach (preg_split('/\s+/u', $search) as $term) {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $students->where(function ($match) use ($pattern): void {
                $match->whereRaw("id_number LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("first_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("last_name LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return response()->json(['students' => $students
            ->orderByRaw('CASE WHEN id_number = ? THEN 0 ELSE 1 END', [$search])
            ->orderBy('last_name')->orderBy('first_name')->orderBy('user_id')->limit(8)
            ->get(['id_number', 'first_name', 'last_name'])
            ->map(fn (object $student): array => [
                'student_number' => $student->id_number,
                'name' => trim($student->first_name.' '.$student->last_name),
            ])])->header('Cache-Control', 'no-store, private');
    }

    public function recommendMember(Request $request)
    {
        $data = $request->validate(['student_number' => ['required', 'string', 'max:20']]);
        $student = DB::table('users')->where('id_number', $data['student_number'])
            ->where('role', 'student')->where('status', 'active')->whereNull('graduation_archived_at')
            ->first(['user_id', 'first_name', 'last_name']);
        if (!$student) {
            return response()->json(['error' => 'Enter the student number of an active ARTEMIS student account.'], 422);
        }
        $name = trim($student->first_name.' '.$student->last_name);
        $profile = DB::table('performer_profiles')->where('user_id', $student->user_id)->first();
        if (AuditionOnboarding::hasMembershipRecord($profile)) {
            return response()->json([
                'student_name' => $name,
                'status' => 'recorded',
                'heading' => 'Membership already recorded',
                'description' => 'Review the existing profile to update this student’s membership.',
                'evidence' => array_values(array_filter([
                    $profile->troupe_name,
                    $profile->active_member ? 'Active membership' : 'Inactive membership',
                ])),
                'action' => [
                    'label' => 'Find member in roster',
                    'url' => route('admin.dashboard', ['section' => 'talent', 'rpag_member' => $profile->profile_id], false),
                ],
            ]);
        }

        $audition = AuditionOnboarding::records()->where('a.user_id', $student->user_id)->first();
        if ($audition) {
            $missing = AuditionOnboarding::pendingItems($audition, $profile);
            $ready = $missing === [] && !$audition->confirmed_at;
            $evidence = ['Released acceptance · '.$audition->application_code];
            if ($audition->rpag_group) {
                $evidence[] = 'Audition group · '.$audition->rpag_group;
            }
            foreach ($missing as $item) {
                $evidence[] = 'Pending · '.$item;
            }
            return response()->json([
                'student_name' => $name,
                'status' => $ready ? 'ready' : 'onboarding',
                'heading' => $audition->confirmed_at ? 'Review the confirmed onboarding record' : ($ready ? 'Ready for OCA confirmation' : 'Recommended for RPAG onboarding'),
                'description' => $audition->confirmed_at ? 'OCA confirmed this audition. Review the missing membership profile.' : ($ready
                    ? 'The audition was accepted and the required documents are recorded.'
                    : 'The audition was accepted. Complete the pending onboarding records.'),
                'evidence' => $evidence,
                'action' => [
                    'label' => 'Open onboarding',
                    'url' => AuditionOnboarding::reviewUrl($audition->application_id),
                    'onboarding_id' => $audition->application_id,
                ],
            ]);
        }

        $talents = $profile ? DB::table('performer_talents as t')
            ->join('talent_categories as c', 'c.category_id', '=', 't.category_id')
            ->where('t.profile_id', $profile->profile_id)
            ->get(['c.name as category_name', 't.proficiency_level'])
            ->map(static fn (object $row): array => (array) $row)->all() : [];
        $ranking = recommend_rpag_placement($talents, null);
        if ($ranking) {
            $top = array_filter($ranking, static fn (array $fit): bool => $fit['score'] === $ranking[0]['score']);
            return response()->json([
                'student_name' => $name,
                'status' => 'fit',
                'heading' => count($top) === 1 ? 'Suggested discipline for audition' : 'Suggested disciplines for audition',
                'description' => 'Use the recorded proficiency to guide an audition. Membership requires OCA confirmation.',
                'evidence' => array_map(static fn (array $fit): string => $fit['category'].' · '.$fit['proficiency'], $top),
            ]);
        }

        return response()->json([
            'student_name' => $name,
            'status' => 'needs-evidence',
            'heading' => 'More evidence needed',
            'description' => 'Review the student’s skills or audition results before recommending an RPAG placement.',
            'evidence' => [],
        ]);
    }

    public function storeMember(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_number' => ['required', 'string', 'max:20'],
            'troupe_name' => ['required', 'string', 'max:150'],
            'membership_certificate_reference' => ['required', 'string', 'max:150'],
            'membership_verified_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();

        try {
            return DB::transaction(function () use ($data) {
                // Serialize with audition onboarding, which also locks the student before writing the profile.
                $student = DB::table('users')->where('id_number', $data['student_number'])
                    ->where('role', 'student')->where('status', 'active')->whereNull('graduation_archived_at')
                    ->lockForUpdate()->first(['user_id']);
                if (!$student) {
                    return response()->json(['error' => 'Enter the student number of an active ARTEMIS student account.'], 422);
                }

                $query = DB::table('performer_profiles')->where('user_id', $student->user_id);
                $profile = $query->lockForUpdate()->first();
                if (AuditionOnboarding::hasMembershipRecord($profile)) {
                    return response()->json(['error' => 'This student already has a membership record. Open the existing profile to update it.'], 409);
                }

                $membership = [
                    'troupe_name' => $data['troupe_name'],
                    'membership_certificate_reference' => $data['membership_certificate_reference'],
                    'membership_verified_at' => $data['membership_verified_at'],
                    'membership_verified_by' => current_user()['user_id'],
                    'active_member' => 1,
                    'standing_status' => 'Needs Verification',
                    'updated_at' => now(),
                ];
                if ($profile) {
                    $profileId = (int) $profile->profile_id;
                    $query->update($membership);
                } else {
                    $profileId = DB::table('performer_profiles')->insertGetId($membership + [
                        'user_id' => $student->user_id,
                        'created_at' => now(),
                    ]);
                }
                return response()->json(['success' => true, 'profile_id' => $profileId, 'message' => 'RPAG member added.'], 201);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['error' => 'A profile was just created for this student. Reload the roster and try again.'], 409);
        }
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_id' => ['required', 'integer', 'exists:performer_profiles,profile_id'],
            'active_member' => ['required', 'boolean'],
            'membership_started_at' => ['nullable', 'date', 'before_or_equal:today'],
            'active_semesters' => ['nullable', 'integer', 'min:0', 'max:30'],
            'membership_certificate_reference' => ['nullable', 'string', 'max:150'],
            'membership_verified_at' => [
                'nullable', 'date', 'before_or_equal:today',
                Rule::when($request->filled('membership_started_at'), 'after_or_equal:membership_started_at'),
            ],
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
        if ($standing === 'Good Standing' && empty($validated['membership_started_at'])) {
            return response()->json(['error' => 'Good Standing requires a recorded membership start date.'], 422);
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

        return response()->json(['success' => true, 'profile_id' => (int) $validated['profile_id'], 'message' => 'RPAG member record updated.']);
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
