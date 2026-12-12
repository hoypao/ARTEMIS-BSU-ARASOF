<?php

namespace App\Http\Controllers;

use App\Services\AuditionOnboarding;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuditionOnboardingController extends Controller
{
    public function show(int $applicationId)
    {
        $entry = AuditionOnboarding::adminRecord($applicationId);
        abort_unless($entry, 404);

        return response()->view('partials.admin_rpag_onboarding_form', compact('entry'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, int $applicationId)
    {
        abort_if($request->boolean('practice_onboarding'), 404);
        $connection = DB::connection();
        $back = AuditionOnboarding::reviewUrl($applicationId);

        try {
            $data = $request->validate([
                'revision' => ['required', 'integer', 'min:0'],
                'action' => ['required', 'in:save,confirm'],
                'evaluation_reference' => ['nullable', 'required_if:action,confirm', 'string', 'max:150'],
                'orientation_date' => ['nullable', 'required_if:action,confirm', 'date_format:Y-m-d', 'before_or_equal:today'],
                'performer_profile_reference' => ['nullable', 'required_if:action,confirm', 'string', 'max:150'],
                'certificate_reference' => ['nullable', 'required_if:action,confirm', 'string', 'max:150'],
                'certificate_issued_on' => [
                    'nullable', 'required_if:action,confirm', 'date_format:Y-m-d', 'before_or_equal:today',
                    Rule::when($request->filled('orientation_date'), 'after_or_equal:orientation_date'),
                ],
            ], [
                'required_if' => 'Enter the :attribute to confirm membership.',
                'certificate_issued_on.after_or_equal' => 'The certificate issue date must be on or after orientation.',
            ], [
                'evaluation_reference' => 'evaluation form reference',
                'orientation_date' => 'orientation date',
                'performer_profile_reference' => 'performer profile reference',
                'certificate_reference' => 'membership certificate reference',
                'certificate_issued_on' => 'certificate issue date',
            ]);

            $confirmed = $data['action'] === 'confirm';
            $adminId = (int) current_user()['user_id'];

            $profileId = $connection->transaction(function () use ($connection, $applicationId, $data, $confirmed, $adminId): ?int {
                $application = AuditionOnboarding::acceptedApplications($connection)
                    ->where('a.application_id', $applicationId)
                    ->lockForUpdate()
                    ->first(['a.user_id', 'c.rpag_group', 'd.decision_date']);

                if (!$application) {
                    throw ValidationException::withMessages(['application' => 'Onboarding requires a released acceptance linked to an audition call and an official decision reference.']);
                }
                if ($connection->table('users')->where('user_id', $application->user_id)->lockForUpdate()->first(['graduation_archived_at'])->graduation_archived_at !== null) {
                    throw ValidationException::withMessages(['application' => 'This student is in the graduation archive.']);
                }

                $record = $connection->table('audition_onboarding_records')->where('application_id', $applicationId)->first();
                if ($record?->confirmed_at) {
                    throw ValidationException::withMessages(['application' => 'OCA has already confirmed membership for this audition.']);
                }
                if ((int) ($record->revision ?? 0) !== (int) $data['revision']) {
                    throw ValidationException::withMessages(['application' => 'This record changed in another session. Review the latest entries before saving.']);
                }
                if (isset($data['orientation_date']) && $data['orientation_date'] < $application->decision_date) {
                    throw ValidationException::withMessages(['orientation_date' => 'Orientation must be on or after the recorded acceptance date.']);
                }
                if (isset($data['certificate_issued_on']) && $data['certificate_issued_on'] < $application->decision_date) {
                    throw ValidationException::withMessages(['certificate_issued_on' => 'The certificate issue date must be on or after the recorded acceptance date.']);
                }

                $profileId = $confirmed ? $this->confirmMembership($connection, $application, $data['certificate_reference'], $adminId) : null;

                $entry = [
                    'evaluation_reference' => $data['evaluation_reference'] ?? null,
                    'orientation_date' => $data['orientation_date'] ?? null,
                    'performer_profile_reference' => $data['performer_profile_reference'] ?? null,
                    'certificate_reference' => $data['certificate_reference'] ?? null,
                    'certificate_issued_on' => $data['certificate_issued_on'] ?? null,
                    'recorded_by' => $adminId,
                    'confirmed_by' => $confirmed ? $adminId : null,
                    'confirmed_at' => $confirmed ? now() : null,
                    'revision' => (int) $data['revision'] + 1,
                    'updated_at' => now(),
                ];

                if ($record) {
                    $connection->table('audition_onboarding_records')->where('application_id', $applicationId)->update($entry);
                } else {
                    $connection->table('audition_onboarding_records')->insert($entry + [
                        'application_id' => $applicationId,
                        'created_at' => now(),
                    ]);
                }
                return $profileId;
            }, 3);
        } catch (ValidationException $exception) {
            $input = array_key_exists('application', $exception->errors()) ? [] : $request->except(['_token', 'csrf_token']);
            return redirect($back)->withErrors($exception->validator, 'onboarding')
                ->with('onboarding_application', $applicationId)->withInput($input);
        }

        return redirect($profileId ? route('admin.dashboard', ['section' => 'talent', 'rpag_member' => $profileId], false) : $back)
            ->with('onboarding_success', $confirmed
                ? 'RPAG membership confirmed from the recorded onboarding evidence.'
                : 'Onboarding evidence saved.')
            ->with('onboarding_member_profile', $profileId);
    }

    private function confirmMembership(Connection $connection, object $application, string $certificateReference, int $adminId): int
    {
        // A student can be accepted by more than one call. Serialize updates to the single RPAG profile.
        $connection->table('users')->where('user_id', $application->user_id)->lockForUpdate()->first(['user_id']);
        $profile = $connection->table('performer_profiles')->where('user_id', $application->user_id)->lockForUpdate()->first();

        if (AuditionOnboarding::membershipConflicts($profile, $application->rpag_group, $certificateReference)) {
            throw ValidationException::withMessages(['certificate_reference' => 'This student already has a different group or certificate in the RPAG profile. Review the existing membership record before confirming.']);
        }

        $membership = [
            'troupe_name' => $application->rpag_group,
            'active_member' => 1,
            'membership_certificate_reference' => $certificateReference,
            'membership_verified_at' => $profile?->membership_verified_at ?? now()->toDateString(),
            'membership_verified_by' => $profile?->membership_verified_by ?? $adminId,
            'standing_status' => $profile?->active_member ? $profile->standing_status : 'Needs Verification',
            'updated_at' => now(),
        ];

        if ($profile) {
            $connection->table('performer_profiles')->where('profile_id', $profile->profile_id)->update($membership);
            return (int) $profile->profile_id;
        }
        return $connection->table('performer_profiles')->insertGetId($membership + ['user_id' => $application->user_id, 'created_at' => now()]);
    }
}
