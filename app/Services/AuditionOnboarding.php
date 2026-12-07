<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AuditionOnboarding
{
    public static function acceptedApplications(): Builder
    {
        return DB::table('applications as a')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->join('audition_calls as c', 'c.audition_call_id', '=', 'a.audition_call_id')
            ->join('application_decision_records as d', 'd.application_id', '=', 'a.application_id')
            ->where('t.code', 'audition_recruitment')
            ->where('a.status', 'Approved')
            ->where('a.current_stage', 5)
            ->whereIn('d.outcome', ['Accepted', 'Approved'])
            ->where('d.reference_number', '<>', '');
    }

    public static function records(): Builder
    {
        return self::acceptedApplications()
            ->leftJoin('audition_onboarding_records as o', 'o.application_id', '=', 'a.application_id')
            ->orderByRaw('o.confirmed_at IS NOT NULL')
            ->orderByDesc('d.decision_date')
            ->orderByDesc('a.application_id')
            ->select([
                'a.application_id', 'a.application_code', 'c.rpag_group', 'd.decision_date',
                'o.orientation_date', 'o.performer_profile_reference', 'o.certificate_reference',
                'o.certificate_issued_on', 'o.confirmed_at',
            ]);
    }
}
