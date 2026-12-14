<?php

namespace App\Services;

final class BenefitChecklist
{
    public static function forStudent(?array $profile, array $reports, array $participation, array $applications,
        array $documents, array $events): array
    {
        $member = !empty($profile['active_member']);
        $certified = $member && !empty($profile['membership_verified_at']) && trim((string) ($profile['membership_certificate_reference'] ?? '')) !== '';
        $verified = collect($reports)->where('verification_status', 'Verified')->sortByDesc('submitted_at');
        $finals = $verified->where('term', 'Final')->filter(fn ($r) => $r['academic_year'] && $r['semester'] && $r['has_failing_grade'] !== null)
            ->sortByDesc(fn ($r) => $r['academic_year'].'-'.$r['semester'])
            ->unique(fn ($r) => $r['academic_year'].'-'.$r['semester'])->take(2);
        if ($profile) {
            $profile['verified_has_failing_grade'] = $verified->first()['has_failing_grade'] ?? null;
            $profile['verified_participation_count'] = collect($participation)->where('verification_status', 'Verified')->count();
        }
        $services = [
            'stipend' => ['Student stipend', '₱60 per verified hour for qualifying training and performances.', 'wallet'],
            'pathfit_exemption' => ['PATHFit exemption', 'Ask OCA to review qualifying training for a PATHFit exemption.', 'activity'],
            'bantog_recognition' => ['BANTOG recognition', 'Request recognition for documented cultural achievements.', 'award'],
            'support' => ['Academic support', 'Request an excuse for a class conflict during an official activity.', 'calendar-check'],
        ];
        $result = [];
        foreach ($services as $code => [$title, $summary, $icon]) {
            $app = collect($applications)->firstWhere('type_code', $code);
            $files = array_column($documents[$app['application_id'] ?? 0] ?? [], 'document_type');
            $checks = [];
            $add = function ($label, $pass, $detail) use (&$checks) {
                $checks[] = compact('label', 'pass', 'detail');
            };
            if ($code === 'support') {
                $add('Eligible registered event', count($events) > 0, $events
                    ? count($events).' registered event(s) meet the five-day notice period.'
                    : 'Register for an official event at least five days ahead.');
                $add('Class conflict', null, 'Check your schedule and submit the affected classes for OCA review.');
            } else {
                $add('Active RPAG membership', $certified ? true : ($member ? null : false),
                    $certified ? 'Membership verified by OCA.' : ($member ? 'Ask OCA to verify your membership certificate.' : 'Start with an audition and complete RPAG onboarding.'));
                $rules = evaluate_application_eligibility($code, $profile, $files)['checks'];
                if ($code === 'stipend') {
                    $add('Two consecutive active semesters', $rules[2]['pass'], $rules[2]['detail']);
                    $add('Academic standing', $finals->contains('has_failing_grade', 1) ? false : null,
                        $finals->count().'/2 verified final reports on file. OCA checks the two prior semesters for failing grades.');
                    $add('Enrollment and performance', null, 'OCA checks undergraduate enrollment and the trainer-certified list of key competition roles.');
                } elseif ($code === 'bantog_recognition') {
                    $add('Two years of university residency', null, 'OCA verifies university enrollment dates separately from your RPAG start date.');
                    $add('Academic standing', $rules[3]['pass'], $rules[3]['detail']);
                    $add('Training and participation', $rules[4]['pass'], $rules[4]['detail'].' Include achievements for your award category.');
                } else {
                    $add('Training and physical demands', $rules[0]['pass'] ?: null, $rules[0]['detail']);
                    $add('End-of-semester evidence', ($rules[1]['pass'] && $rules[2]['pass']) ?: null, 'Provide membership certification and participation evidence after initial review.');
                }
                if ($code !== 'pathfit_exemption') {
                    $add('Application evidence', $rules[0]['pass'] ?: null, $rules[0]['detail']);
                }
            }
            $blocked = !$member && $code !== 'support';
            $status = match (true) {
                $blocked => 'Check membership',
                $code === 'support' => $events ? 'Event available' : 'Event required',
                (bool) $app => 'Latest · '.$app['status'],
                in_array(false, array_column($checks, 'pass'), true) => 'Check eligibility',
                default => 'Review requirements',
            };
            $result[$code] = compact('title', 'summary', 'icon', 'checks', 'status', 'blocked', 'app');
        }
        return $result;
    }
}
