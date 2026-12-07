<?php

namespace App\Http\Controllers;

use App\Services\AuditionOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuditionOnboardingController extends Controller
{
    public function store(Request $request, int $applicationId)
    {
        $back = route('admin.dashboard', [
            'section' => 'audition-calls',
            'onboarding_page' => max(1, $request->integer('onboarding_page', 1)),
        ], false) . '#onboarding-' . $applicationId;

        try {
            $data = $request->validate([
                'revision' => ['required', 'integer', 'min:0'],
                'action' => ['required', 'in:save,confirm'],
                'evaluation_reference' => ['nullable', 'required_if:action,confirm', 'string', 'max:150'],
                'orientation_date' => ['nullable', 'required_if:action,confirm', 'required_with:performer_profile_reference,certificate_reference', 'date_format:Y-m-d', 'before_or_equal:today'],
                'performer_profile_reference' => ['nullable', 'required_if:action,confirm', 'required_with:certificate_reference', 'string', 'max:150'],
                'certificate_reference' => ['nullable', 'required_if:action,confirm', 'required_with:certificate_issued_on', 'string', 'max:150'],
                'certificate_issued_on' => ['nullable', 'required_if:action,confirm', 'required_with:certificate_reference', 'date_format:Y-m-d', 'after_or_equal:orientation_date', 'before_or_equal:today'],
            ]);

            $confirmed = $data['action'] === 'confirm';
            $adminId = (int) current_user()['user_id'];

            DB::transaction(function () use ($applicationId, $data, $confirmed, $adminId): void {
                $application = AuditionOnboarding::acceptedApplications()
                    ->where('a.application_id', $applicationId)
                    ->lockForUpdate()
                    ->first(['a.user_id', 'c.rpag_group', 'd.decision_date']);

                if (!$application) {
                    throw ValidationException::withMessages(['application' => 'Onboarding requires a released acceptance linked to an audition call and an official decision reference.']);
                }

                $record = DB::table('audition_onboarding_records')->where('application_id', $applicationId)->first();
                if ($record?->confirmed_at) {
                    throw ValidationException::withMessages(['application' => 'OCA has already confirmed membership for this audition.']);
                }
                if ((int) ($record->revision ?? 0) !== (int) $data['revision']) {
                    throw ValidationException::withMessages(['application' => 'This record changed in another session. Review the latest entries before saving.']);
                }
                if (isset($data['orientation_date']) && $data['orientation_date'] < $application->decision_date) {
                    throw ValidationException::withMessages(['orientation_date' => 'Orientation must be on or after the recorded acceptance date.']);
                }

                if ($confirmed) {
                    $this->confirmMembership($application, $data['certificate_reference'], $adminId);
                }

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
                    DB::table('audition_onboarding_records')->where('application_id', $applicationId)->update($entry);
                } else {
                    DB::table('audition_onboarding_records')->insert($entry + [
                        'application_id' => $applicationId,
                        'created_at' => now(),
                    ]);
                }
            }, 3);
        } catch (ValidationException $exception) {
            $input = array_key_exists('application', $exception->errors()) ? [] : $request->except(['_token', 'csrf_token']);
            return redirect($back)->withErrors($exception->validator, 'onboarding')
                ->with('onboarding_application', $applicationId)->withInput($input);
        }

        return redirect($back)->with('onboarding_success', $confirmed
            ? 'RPAG membership confirmed from the recorded onboarding evidence.'
            : 'Onboarding evidence saved.');
    }

    private function confirmMembership(object $application, string $certificateReference, int $adminId): void
    {
        // A student can be accepted by more than one call. Serialize updates to the single RPAG profile.
        DB::table('users')->where('user_id', $application->user_id)->lockForUpdate()->first(['user_id']);
        $profile = DB::table('performer_profiles')->where('user_id', $application->user_id)->lockForUpdate()->first();

        if (($profile?->troupe_name && strcasecmp(trim($profile->troupe_name), trim($application->rpag_group)) !== 0)
            || ($profile?->membership_certificate_reference && $profile->membership_certificate_reference !== $certificateReference)) {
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
            DB::table('performer_profiles')->where('profile_id', $profile->profile_id)->update($membership);
        } else {
            DB::table('performer_profiles')->insert($membership + ['user_id' => $application->user_id, 'created_at' => now()]);
        }
    }
}
