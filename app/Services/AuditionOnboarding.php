<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AuditionOnboarding
{
    public static function acceptedApplications(?Connection $connection = null): Builder
    {
        return ($connection ?? DB::connection())->table('applications as a')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->join('audition_calls as c', 'c.audition_call_id', '=', 'a.audition_call_id')
            ->join('application_decision_records as d', 'd.application_id', '=', 'a.application_id')
            ->where('t.code', 'audition_recruitment')
            ->where('a.status', 'Approved')
            ->where('a.current_stage', 5)
            ->whereIn('d.outcome', ['Accepted', 'Approved'])
            ->where('d.reference_number', '<>', '');
    }

    public static function records(?Connection $connection = null): Builder
    {
        return self::acceptedApplications($connection)
            ->leftJoin('audition_onboarding_records as o', 'o.application_id', '=', 'a.application_id')
            ->orderByRaw('o.confirmed_at IS NOT NULL')
            ->orderByDesc('d.decision_date')
            ->orderByDesc('a.application_id')
            ->select([
                'a.application_id', 'a.application_code', 'a.user_id', 'c.rpag_group', 'd.decision_date',
                'o.evaluation_reference', 'o.orientation_date', 'o.performer_profile_reference', 'o.certificate_reference',
                'o.certificate_issued_on', 'o.confirmed_at',
            ]);
    }

    public static function pendingItems(object $record, ?object $profile = null): array
    {
        $items = array_keys(array_filter([
            'FO-OCA-02 evaluation reference' => trim((string) $record->evaluation_reference) === '',
            'Orientation date' => !$record->orientation_date,
            'FO-OCA-03 performer profile' => trim((string) $record->performer_profile_reference) === '',
            'CE-OCA-01 certificate and issuance date' => trim((string) $record->certificate_reference) === '' || !$record->certificate_issued_on,
        ]));
        $today = now()->toDateString();
        if ($record->orientation_date && ($record->orientation_date < $record->decision_date || $record->orientation_date > $today)) {
            $items[] = 'Review orientation date';
        }
        if ($record->certificate_issued_on && ($record->certificate_issued_on > $today
            || ($record->orientation_date && $record->certificate_issued_on < $record->orientation_date))) {
            $items[] = 'Review certificate issuance date';
        }
        if (self::membershipConflicts($profile, $record->rpag_group, $record->certificate_reference)) {
            $items[] = 'Review existing RPAG group or certificate';
        }

        return $items;
    }

    public static function adminRecords(?Connection $connection = null): Builder
    {
        return self::records($connection)
            ->join('users as student', 'student.user_id', '=', 'a.user_id')
            ->leftJoin('performer_profiles as profile', 'profile.user_id', '=', 'a.user_id')
            ->addSelect(
                'student.first_name', 'student.last_name',
                'profile.troupe_name', 'profile.membership_certificate_reference', 'o.revision'
            );
    }

    public static function adminRecord(int $applicationId, ?Connection $connection = null): ?object
    {
        return self::adminRecords($connection)->where('a.application_id', $applicationId)->first();
    }

    public static function pendingQueue(): Collection
    {
        return self::adminRecords()->whereNull('student.graduation_archived_at')->whereNull('o.confirmed_at')->get()->each(function (object $entry): void {
            $entry->pending_items = self::pendingItems($entry, $entry);
        });
    }

    public static function partitionQueue(Collection $pending): array
    {
        [$pendingRpagConfirmation, $incompleteRpagOnboarding] = $pending
            ->partition(fn (object $entry): bool => $entry->pending_items === []);

        return compact('pendingRpagConfirmation', 'incompleteRpagOnboarding');
    }

    public static function membershipConflicts(?object $profile, ?string $group, ?string $certificate): bool
    {
        return ($profile?->troupe_name && strcasecmp(trim($profile->troupe_name), trim((string) $group)) !== 0)
            || ($certificate && $profile?->membership_certificate_reference && $profile->membership_certificate_reference !== $certificate);
    }

    public static function hasMembershipRecord(?object $profile): bool
    {
        return $profile && ($profile->active_member || $profile->troupe_name || $profile->membership_certificate_reference
            || $profile->membership_verified_at || $profile->membership_started_at);
    }

    public static function reviewUrl(int $applicationId): string
    {
        $params = ['section' => 'talent', 'onboarding' => $applicationId];

        return route('admin.dashboard', $params, false);
    }
}
