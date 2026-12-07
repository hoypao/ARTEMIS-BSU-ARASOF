<?php

const ARTEMIS_RPAG_MEMBER_STRENGTH_VERSION = 'ARTEMIS-RPAG-MEMBER-2026.09';

/**
 * Evidence-based RPAG member-development assessment.
 *
 * This reports evidence completeness and operational next steps, not an
 * approval probability or an automatic membership decision. Exact semester
 * and verification fields stay unknown until OCA records them.
 *
 * @param array<string, mixed> $profile
 * @param array<int, array<string, mixed>> $placement
 * @param array<string, mixed> $metrics
 * @return array<string, mixed>
 */
function assess_rpag_member_strength(array $profile, array $placement, array $metrics = []): array
{
    $active = (int) ($profile['active_member'] ?? 0) === 1;
    $semesters = ($profile['active_semesters'] ?? null) !== null
        ? (int) $profile['active_semesters']
        : null;
    $membershipVerified = !empty($profile['membership_verified_at'])
        && trim((string) ($profile['membership_certificate_reference'] ?? '')) !== '';
    $standing = trim((string) ($profile['standing_status'] ?? 'Needs Verification')) ?: 'Needs Verification';
    $verifiedParticipation = max(0, (int) ($metrics['verifiedParticipationCount'] ?? 0));
    $recentParticipation = max(0, (int) ($metrics['recentParticipationCount'] ?? 0));
    $trainingEvidence = max(0, (int) ($metrics['trainingEvidenceCount'] ?? 0));
    $performanceEvidence = max(0, (int) ($metrics['performanceEvidenceCount'] ?? 0));
    $lastReviewAt = $metrics['lastReviewAt'] ?? null;
    $reviewIsRecent = false;

    if ($lastReviewAt) {
        try {
            $reviewDate = new DateTimeImmutable((string) $lastReviewAt);
            $reviewIsRecent = $reviewDate >= new DateTimeImmutable('-180 days');
        } catch (Throwable) {
            $reviewIsRecent = false;
        }
    }

    $maxProficiency = 0;
    foreach ($placement as $fit) {
        $maxProficiency = max($maxProficiency, (int) ($fit['scoreComponents']['proficiency'] ?? 0));
    }

    $evidenceChecks = [
        ['key' => 'membership_status', 'label' => 'Active membership status', 'state' => $active ? 'verified' : 'not-applicable'],
        ['key' => 'membership_record', 'label' => 'Membership certification', 'state' => $membershipVerified ? 'verified' : 'missing'],
        ['key' => 'semester_record', 'label' => 'Exact active semesters', 'state' => $semesters !== null ? 'verified' : 'missing'],
        ['key' => 'progress_review', 'label' => 'Progress review within 180 days', 'state' => $reviewIsRecent ? 'verified' : 'missing'],
        ['key' => 'participation', 'label' => 'Activity history (optional)', 'state' => $verifiedParticipation > 0 ? 'verified' : 'optional'],
    ];
    $coreChecks = array_values(array_filter($evidenceChecks, fn (array $check) => $check['state'] !== 'optional' && $check['key'] !== 'participation'));
    $knownEvidence = count(array_filter($coreChecks, fn (array $check) => $check['state'] === 'verified'));
    $evidenceCompleteness = (int) round(($knownEvidence / count($coreChecks)) * 100);

    if (!$active) {
        $classification = 'Inactive profile';
        $tone = 'inactive';
        $recommendedAction = 'Keep the historical profile available; reactivate only with an authorized membership record.';
    } elseif (!$membershipVerified || $semesters === null) {
        $classification = 'Needs membership verification';
        $tone = 'verification';
        $recommendedAction = 'Record the exact semester count and membership certification before benefit or succession review.';
    } elseif ($semesters >= 4 && $maxProficiency >= 3 && $reviewIsRecent && $standing === 'Good Standing') {
        $classification = 'Core RPAG member';
        $tone = 'core';
        $recommendedAction = 'Prepare an advanced development, leadership, or succession assignment for human approval.';
    } elseif ($semesters >= 2 && $standing === 'Good Standing') {
        $classification = 'Established active member';
        $tone = 'established';
        $recommendedAction = $reviewIsRecent
            ? 'Continue role-specific training and document the next performance milestone.'
            : 'Schedule a progress review and record the next development milestone.';
    } else {
        $classification = 'Developing active member';
        $tone = 'developing';
        $recommendedAction = 'Set a focused development goal and schedule the next progress review.';
    }

    $benefitReadiness = [
        rpag_readiness_item('Stipend support', [
            [$active, 'Active RPAG membership'],
            [$semesters !== null && $semesters >= 2, 'At least two exact active semesters'],
            [$performanceEvidence > 0, 'Verified performance or competition evidence'],
            [$standing === 'Good Standing', 'Good-standing record'],
        ]),
        rpag_readiness_item('PATHFit evidence', [
            [$active, 'Active RPAG membership'],
            [$trainingEvidence + $performanceEvidence > 0, 'Verified training or performance participation'],
            [$membershipVerified, 'Certified membership reference'],
        ]),
        rpag_readiness_item('BANTOG evidence', [
            [$active, 'Active RPAG membership'],
            [!empty($profile['membership_started_at']), 'Exact membership start date'],
            [$trainingEvidence + $performanceEvidence > 0, 'Verified training, production, or performance evidence'],
        ]),
    ];

    return [
        'classification' => $classification,
        'tone' => $tone,
        'standing' => $standing,
        'evidenceCompleteness' => $evidenceCompleteness,
        'evidenceChecks' => $evidenceChecks,
        'recommendedAction' => $recommendedAction,
        'benefitReadiness' => $benefitReadiness,
        'metrics' => [
            'verifiedParticipationCount' => $verifiedParticipation,
            'recentParticipationCount' => $recentParticipation,
            'trainingEvidenceCount' => $trainingEvidence,
            'performanceEvidenceCount' => $performanceEvidence,
            'reviewIsRecent' => $reviewIsRecent,
        ],
        'rulesetVersion' => ARTEMIS_RPAG_MEMBER_STRENGTH_VERSION,
        'limitation' => 'Internal development guidance only; OCA verifies evidence and makes the final membership, benefit, and assignment decisions.',
    ];
}

/**
 * @param array<int, array{0: bool, 1: string}> $requirements
 * @return array<string, mixed>
 */
function rpag_readiness_item(string $label, array $requirements): array
{
    $missing = [];
    foreach ($requirements as [$met, $requirement]) {
        if (!$met) {
            $missing[] = $requirement;
        }
    }

    return [
        'label' => $label,
        'state' => empty($missing) ? 'Evidence ready' : 'Needs evidence',
        'missing' => $missing,
    ];
}
