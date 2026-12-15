<?php
/**
 * Rule-based eligibility inference for OCA application types. Checks a
 * student's performer profile and submitted documents against the criteria
 * stated in the Manual (Art. IV Sec. 11, Art. VIII Sec. 22, Art. IX Sec. 30,
 * Art. X Sec. 35) so OCA staff see a pass/fail breakdown instead of having
 * to re-derive it by hand from each applicant's records.
 *
 * A check's `pass` is tri-state: true/false, or null when there is not enough
 * evidence to verify it. Unknown evidence produces Needs Verification.
 */


function evaluate_application_eligibility(string $typeCode, ?array $profile, array $uploadedDocTypes): array
{
    $checks = [];

    // Check 1: does the applicant have every document this type requires (from the
    // same catalog apply_action.php validates against), regardless of the manual criteria below.
    if ($typeCode !== 'pathfit_exemption') {
        $required = application_document_requirements()[$typeCode] ?? [];
        $requiresDocuments = in_array(true, $required, true);
        $missingDocs = missing_required_application_documents($typeCode, $uploadedDocTypes);
        $noAuditionUploadGate = $typeCode === 'audition_recruitment' && !$requiresDocuments;
        $checks[] = [
            'label' => $noAuditionUploadGate ? 'Policy-confirmed registration requirements' : 'Required documents submitted',
            'pass' => $noAuditionUploadGate ? true : (!$requiresDocuments ? null : empty($missingDocs)),
            'detail' => $noAuditionUploadGate
                ? 'WI-OCA-03 does not require COR, grades, a portfolio, recommendation, or waiver before an audition. OCA reviews the linked call and evaluator record.'
                : (!$requiresDocuments
                    ? 'This application type has no required-document checklist.'
                    : (empty($missingDocs) ? 'All required supporting documents are on file.' : 'Missing: ' . implode(', ', $missingDocs))),
        ];
    }

    $activeMember = $profile !== null && (int) ($profile['active_member'] ?? 0) === 1;
    $activeSemesters = $profile !== null && ($profile['active_semesters'] ?? null) !== null
        ? (int) $profile['active_semesters']
        : null;
    $membershipVerified = $profile !== null
        && !empty($profile['membership_verified_at'])
        && trim((string) ($profile['membership_certificate_reference'] ?? '')) !== '';
    $verifiedActiveMember = $profile === null
        ? null
        : (!$activeMember ? false : ($membershipVerified ? true : null));

    // A GWA cannot prove that every subject was passed. Only the latest OCA-
    // verified grade report may answer a no-failing-grade requirement.
    $verifiedFailingGrades = $profile !== null && ($profile['verified_has_failing_grade'] ?? null) !== null
        ? (int) $profile['verified_has_failing_grade'] === 1
        : null;
    $academicStandingPass = $verifiedFailingGrades === null ? null : !$verifiedFailingGrades;
    $academicStandingDetail = $verifiedFailingGrades === null
        ? 'No OCA-verified grade report is on file for this check.'
        : ($verifiedFailingGrades
            ? 'The latest OCA-verified grade report records a failing grade.'
            : 'The latest OCA-verified grade report records no failing grade.');
    $verifiedParticipationCount = $profile !== null
        ? (int) ($profile['verified_participation_count'] ?? 0)
        : 0;

    switch ($typeCode) {
        case 'stipend':
            $checks[] = [
                'label' => 'Active RPAG member (Art. IX Sec. 30-b)',
                'pass' => $verifiedActiveMember,
                'detail' => $profile === null
                    ? 'No performer profile is on file.'
                    : (!$activeMember
                        ? 'The performer profile is not marked active.'
                        : ($membershipVerified ? 'Active membership has an OCA verification reference.' : 'Active status still needs an OCA membership verification reference.')),
            ];
            $semesterPass = $profile === null || !$activeMember || !$membershipVerified || $activeSemesters === null
                ? ($profile !== null && !$activeMember ? false : null)
                : $activeSemesters >= 2;
            $checks[] = [
                'label' => 'Member for at least two consecutive semesters (Art. IX Sec. 30-b)',
                'pass' => $semesterPass,
                'detail' => $activeSemesters === null
                    ? 'Exact active-semester evidence has not been recorded.'
                    : (!$membershipVerified
                        ? "{$activeSemesters} semester(s) are recorded but membership certification is not yet verified."
                        : "{$activeSemesters} verified active semester(s) are recorded."),
            ];
            $checks[] = ['label' => 'No failing grades (Art. IX Sec. 30-d)', 'pass' => $academicStandingPass, 'detail' => $academicStandingDetail];
            break;

        case 'pathfit_exemption':
            // WI-OCA-04 relies on documentary evidence and a human PATHFit
            // Faculty determination. A GWA is not proof of good standing/no
            // failing grades, and a talent profile is not proof of training.
            $initialLabels = array_map(fn ($key) => ARTEMIS_DOCUMENT_CATALOG[$key], ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS);
            $missingInitial = array_values(array_diff($initialLabels, $uploadedDocTypes));
            $checks[] = [
                'label' => 'Initial request evidence submitted',
                'pass' => empty($missingInitial),
                'detail' => empty($missingInitial)
                    ? 'Written request, involvement/physical-demands certification, and completed training-hours record are on file.'
                    : 'Missing: ' . implode(', ', $missingInitial),
            ];

            $membershipLabel = ARTEMIS_DOCUMENT_CATALOG['membership'];
            $membershipSubmitted = in_array($membershipLabel, $uploadedDocTypes, true);
            $checks[] = [
                'label' => 'End-of-semester active-membership certification submitted',
                'pass' => $membershipSubmitted ? true : null,
                'detail' => $membershipSubmitted
                    ? 'The active-membership and training-participation certification is on file for OCA verification.'
                    : 'Awaiting the end-of-semester OCA certification.',
            ];

            $performanceLabel = ARTEMIS_DOCUMENT_CATALOG['performance_proof'];
            $performanceSubmitted = in_array($performanceLabel, $uploadedDocTypes, true);
            $checks[] = [
                'label' => 'End-of-semester participation evidence submitted',
                'pass' => $performanceSubmitted ? true : null,
                'detail' => $performanceSubmitted
                    ? 'Evidence of performances, rehearsals, events, or competitions is on file for OCA verification.'
                    : 'Awaiting end-of-semester participation evidence.',
            ];
            break;

        case 'bantog_recognition':
            $membershipStartedAt = trim((string) ($profile['membership_started_at'] ?? ''));
            $residencyPass = null;
            if ($membershipVerified && $membershipStartedAt !== '') {
                try {
                    $residencyPass = (new DateTimeImmutable($membershipStartedAt))->modify('+2 years') <= new DateTimeImmutable('today');
                } catch (Exception) {
                    $residencyPass = null;
                }
            }
            $checks[] = [
                'label' => 'At least 2 years residency (Art. VIII Sec. 22-b)',
                'pass' => $residencyPass,
                'detail' => $membershipStartedAt === ''
                    ? 'The exact membership start date has not been recorded.'
                    : (!$membershipVerified
                        ? 'The membership start date still needs OCA certification.'
                        : 'Verified membership start date: ' . $membershipStartedAt . '.'),
            ];
            $checks[] = [
                'label' => 'Active RPAG member within 2 years (Art. VIII Sec. 22-c)',
                'pass' => $verifiedActiveMember,
                'detail' => $profile === null
                    ? 'No performer profile is on file.'
                    : (!$activeMember ? 'The performer profile is not marked active.' : ($membershipVerified ? 'Active membership has verified evidence.' : 'Active membership still needs verification.')),
            ];
            $checks[] = ['label' => 'No failing grades (Art. VIII Sec. 22-d)', 'pass' => $academicStandingPass, 'detail' => $academicStandingDetail];
            $checks[] = [
                'label' => 'Trained/participated in a discipline (Art. VIII Sec. 22-e)',
                'pass' => $verifiedParticipationCount > 0 ? true : null,
                'detail' => $verifiedParticipationCount > 0
                    ? "{$verifiedParticipationCount} verified participation record(s) are on file."
                    : 'No verified training or participation record is on file.',
            ];
            break;

        case 'appeal_admission':
            $checks[] = ['label' => 'Satisfactory academic standing (Art. IV Sec. 11-A.2)', 'pass' => $academicStandingPass, 'detail' => $academicStandingDetail];
            break;

        default:
            break;
    }

    foreach ($checks as $index => &$check) {
        // Stable within the versioned ruleset and exportable as a compact audit
        // reference alongside the full human-readable reason.
        $check['reasonCode'] = 'ELIG-' . strtoupper(str_replace('_', '-', $typeCode)) . '-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
    }
    unset($check);

    $hasFailure = false;
    $hasUnknown = false;
    foreach ($checks as $c) {
        if ($c['pass'] === false) {
            $hasFailure = true;
        } elseif ($c['pass'] === null) {
            $hasUnknown = true;
        }
    }

    $verdict = $hasFailure ? 'Not Eligible' : ($hasUnknown ? 'Needs Verification' : 'Eligible');
    $eligible = $verdict === 'Eligible';
    $evidence = summarize_decision_evidence($checks);

    $explanation = match ($verdict) {
        'Eligible' => 'Every configured rule has supporting evidence and no failing rule was detected.',
        'Not Eligible' => $evidence['failed'] . ' configured rule(s) did not pass based on the recorded evidence.',
        default => $evidence['unknown'] . ' configured rule(s) still require documentary or human verification.',
    };

    return [
        'verdict' => $verdict,
        'eligible' => $eligible,
        'checks' => $checks,
        'engine' => 'Explainable policy-rule inference',
        'rulesetVersion' => ARTEMIS_DECISION_SUPPORT_VERSION,
        'evidenceCoverage' => $evidence['evidenceCoverage'],
        'confidenceLabel' => $evidence['confidenceLabel'],
        'confidenceBasis' => 'Percentage of configured checks supported by known evidence; not a probability of approval.',
        'explanation' => $explanation,
        'requiresHumanReview' => true,
        'evidenceSummary' => $evidence,
    ];
}

/**
 * Build a concise, explainable review brief for the OCA application modal.
 * This is decision support, not an automatic decision: it reports recorded
 * facts, identifies evidence gaps, and recommends the next permitted OCA step.
 *
 * @param array<string, mixed> $eligibility
 * @param array<int, array<string, mixed>> $documents
 * @param array<int, array<string, mixed>> $auditionRatings
 * @param array<string, mixed> $context
 * @return array<string, mixed>
 */
function build_application_review_assistant(
    string $typeCode,
    int $stage,
    string $status,
    array $eligibility,
    array $documents,
    array $auditionRatings = [],
    array $context = []
): array {
    $confirmed = [];
    $attention = [];
    $verification = [];
    $blockers = [];
    $knownSignals = 0;
    $totalSignals = 0;

    foreach ($eligibility['checks'] ?? [] as $check) {
        $totalSignals++;
        if (($check['pass'] ?? null) === true) {
            $knownSignals++;
            $confirmed[] = $check['label'];
        } elseif (($check['pass'] ?? null) === false) {
            $knownSignals++;
            $attention[] = $check['label'] . ': ' . ($check['detail'] ?? 'Recorded evidence does not satisfy this configured check.');
        } else {
            $verification[] = $check['label'] . ': ' . ($check['detail'] ?? 'Human verification is required.');
        }
    }

    $screenableDocuments = array_filter($documents, static fn (array $document): bool => $document['screenable'] ?? true);
    $screenedDocuments = 0;
    $riskDocuments = 0;
    foreach ($screenableDocuments as $document) {
        $totalSignals++;
        if (!empty($document['screening'])) {
            $knownSignals++;
            $screenedDocuments++;
            if (($document['screening']['verdict'] ?? '') === 'Possible inconsistency detected') {
                $riskDocuments++;
            }
        }
    }
    $unscreenedDocuments = count($screenableDocuments) - $screenedDocuments;
    if ($riskDocuments > 0) {
        $attention[] = $riskDocuments . ' uploaded file(s) contain screening signals that OCA must inspect manually.';
    }
    if ($unscreenedDocuments > 0) {
        $verification[] = $unscreenedDocuments . ' uploaded file(s) have not been locally screened.';
    }

    if ($typeCode === 'audition_recruitment') {
        $totalSignals += 3;
        if (!empty($context['auditionCallLinked'])) {
            $knownSignals++;
            $confirmed[] = 'Linked to a controlled audition call';
        } else {
            $blockers[] = 'No controlled audition call is linked to this application.';
        }

        $assignedEvaluatorCount = (int) ($context['assignedEvaluatorCount'] ?? 0);
        if (isset($context['automaticScore'])) {
            $knownSignals++;
            $confirmed[] = 'Automatic dance evaluation completed for this video';
        } elseif ($assignedEvaluatorCount > 0) {
            $knownSignals++;
            $confirmed[] = $assignedEvaluatorCount . ' active trainer/evaluator assignment(s) recorded';
        } elseif ($stage >= 2) {
            $blockers[] = 'Select an active trainer/evaluator before moving the application to Trainer Evaluation.';
        } else {
            $verification[] = 'A trainer/evaluator will be selected during OCA Screening.';
        }

        if (isset($context['automaticScore'])) {
            $knownSignals++;
            $confirmed[] = 'AI rating '.$context['automaticScore'].'/100';
        } elseif ($auditionRatings) {
            $knownSignals++;
            $confirmed[] = count($auditionRatings) . ' evaluator record(s) available';
        } elseif ($stage >= 3) {
            $blockers[] = 'An assigned evaluator must record a rating and recommendation before the OCA decision.';
        } else {
            $verification[] = 'Evaluator evidence is expected during the Trainer Evaluation stage.';
        }
    }

    $isResolved = in_array($status, ['Approved', 'Rejected'], true);
    if ($isResolved) {
        $nextAction = 'Preserve the decision record and use the audit history for any authorized correction.';
        $state = 'complete';
        $stateLabel = 'Review complete';
    } elseif ($status === 'Incomplete') {
        $nextAction = 'Wait for the Student Artist to submit the requested correction, then verify the new evidence.';
        $state = 'attention';
        $stateLabel = 'Awaiting correction';
    } elseif ($blockers) {
        $nextAction = $blockers[0];
        $state = 'blocked';
        $stateLabel = 'Action blocked';
    } else {
        $nextAction = match ($stage) {
            1 => 'Start OCA review. No narrative note is required just to open the review.',
            2 => $typeCode === 'audition_recruitment'
                ? (isset($context['automaticScore']) ? 'Check the submitted evidence and continue to evaluation.' : 'Select an active trainer/evaluator, then move the application to Trainer Evaluation.')
                : 'Verify the recorded requirements, then document the review basis before moving to evaluation.',
            3 => $typeCode === 'audition_recruitment'
                ? 'Review the scores and move the application to OCA Decision.'
                : 'Complete the evaluation and record the basis before moving to the final review step.',
            4 => $typeCode === 'audition_recruitment'
                ? 'Record and release the OCA decision as Accepted or Not Accepted.'
                : 'Record the authorized final outcome and its documentary reference.',
            default => 'Review the audit history before taking another action.',
        };
        $state = ($attention || $verification) ? 'attention' : 'ready';
        $stateLabel = ($attention || $verification) ? 'Review advised' : 'Ready for OCA action';
    }

    $coverage = $totalSignals > 0 ? (int) round(($knownSignals / $totalSignals) * 100) : 0;
    $summary = $blockers
        ? count($blockers) . ' workflow blocker(s) must be resolved.'
        : (($attention || $verification)
            ? (count($attention) + count($verification)) . ' item(s) still need OCA attention or verification.'
            : 'All configured review signals currently have recorded evidence.');

    return [
        'title' => 'ARTEMIS Decision Support Assistant',
        'mode' => 'Explainable advisory analysis',
        'version' => ARTEMIS_DECISION_SUPPORT_VERSION,
        'state' => $state,
        'stateLabel' => $stateLabel,
        'summary' => $summary,
        'coverage' => $coverage,
        'confirmed' => array_values(array_unique($confirmed)),
        'attention' => array_values(array_unique($attention)),
        'verification' => array_values(array_unique($verification)),
        'blockers' => array_values(array_unique($blockers)),
        'nextAction' => $nextAction,
        'facts' => [
            'requirements' => count($eligibility['checks'] ?? []),
            'documents' => count($screenableDocuments),
            'screenedDocuments' => $screenedDocuments,
            'evaluatorRecords' => count($auditionRatings),
            'assignedEvaluators' => (int) ($context['assignedEvaluatorCount'] ?? 0),
        ],
        'requiresHumanReview' => true,
        'limitation' => 'Evidence coverage is not an approval probability. OCA reviews the source records and records every final action.',
    ];
}
