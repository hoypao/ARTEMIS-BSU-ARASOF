<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Support helpers that encode Culture and Arts Development Manual rules.
 * These are pure functions — no PDO, no request — so they are the one part of
 * ARTEMIS that can be pinned down exactly, and they are where a silent change
 * would quietly mis-grade a trainer or mis-state an inventory.
 *
 * They are loaded globally via composer.json's autoload "files" list, so no
 * Laravel bootstrap is needed here.
 */
class SupportHelpersTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function appealStatuses(): array
    {
        return [
            // status, expected 1-indexed tracker stage (Art. IV Sec. 11-C)
            'submitted'      => ['Submitted', 1],
            'oca review'     => ['Under Review (OCA)', 2],
            'evaluation'     => ['Evaluation Stage (OCA)', 3],
            'for decision'   => ['For OCA Decision', 4],
            'approved'       => ['Approved', 5],
            'rejected'       => ['Rejected', 5],
            // Anything unrecognised lands on the terminal circle rather than
            // throwing or rendering an empty tracker.
            'unknown'        => ['Endorsed to TAO Central', 5],
        ];
    }

    #[DataProvider('appealStatuses')]
    public function test_appeal_status_maps_to_tracker_stage(string $status, int $expected): void
    {
        $this->assertSame($expected, appeal_status_stage($status));
    }

    public function test_appeal_chain_matches_the_tracker_labels(): void
    {
        $stages = application_progress_stages('appeal_admission');

        $this->assertSame(['Submitted', 'OCA Review', 'OCA Evaluation', 'OCA Decision'], array_slice($stages, 0, 4));
        foreach (ARTEMIS_APPEAL_CHAIN as $index => $status) {
            $this->assertSame($index + 1, appeal_status_stage($status));
        }
        $this->assertCount(count(ARTEMIS_APPEAL_CHAIN) + 1, $stages);
    }

    public function test_individual_audition_application_uses_oca_result_stages_not_call_approval_stages(): void
    {
        $this->assertSame([
            'Registration',
            'OCA Screening',
            'Trainer Evaluation',
            'OCA Decision',
            'Result Released',
        ], application_progress_stages('audition_recruitment'));

        $this->assertNotContains('For Approval (Chancellor)', application_progress_stages('audition_recruitment'));
        foreach (application_document_requirements()['audition_recruitment'] as $required) {
            $this->assertFalse($required, 'WI-OCA-03 does not confirm an applicant-side pre-audition upload requirement.');
        }
    }

    public function test_tao_has_no_active_appeal_stage(): void
    {
        $this->assertSame([], ARTEMIS_APPEAL_TAO_STAGES);
        $this->assertNotEmpty(ARTEMIS_APPEAL_LEGACY_TAO_STAGES);
    }

    /** @return array<string, array{int, string, int}> */
    public static function trainerScores(): array
    {
        return [
            // total, expected level, expected salary grade  (Art. VI Sec. 17-A)
            'floor of band I'   => [5, 'Training Specialist I', 11],
            'top of band I'     => [8, 'Training Specialist I', 11],
            'floor of band II'  => [9, 'Training Specialist II', 15],
            'mid band III'      => [14, 'Training Specialist III', 18],
            'top of band IV'    => [20, 'Training Specialist IV', 22],
            'floor of band V'   => [21, 'Training Specialist V', 24],
            'perfect score'     => [25, 'Training Specialist V', 24],
        ];
    }

    #[DataProvider('trainerScores')]
    public function test_trainer_level_bands(int $total, string $expectedName, int $expectedGrade): void
    {
        $level = compute_trainer_level($total);

        $this->assertSame($expectedName, $level['name']);
        $this->assertSame($expectedGrade, $level['salary_grade']);
    }

    public function test_trainer_level_clamps_out_of_range_scores(): void
    {
        // Below the 5-25 rubric range (e.g. not every criterion rated yet).
        $this->assertSame('Training Specialist I', compute_trainer_level(0)['name']);
        // Above it.
        $this->assertSame('Training Specialist V', compute_trainer_level(99)['name']);
    }

    public function test_every_trainer_band_is_reachable_and_contiguous(): void
    {
        // Guards against a future edit leaving a gap between bands, which would
        // silently fall through to the clamp and mis-grade a trainer.
        $seen = [];
        for ($score = 5; $score <= 25; $score++) {
            $seen[compute_trainer_level($score)['name']] = true;
        }

        $this->assertSame(
            array_keys(ARTEMIS_TRAINER_LEVELS),
            array_keys($seen),
            'Every Training Specialist level should be reachable from some score in 5-25.'
        );
    }

    public function test_loss_report_maps_to_an_inventory_condition(): void
    {
        // Sec. 20-C.2 — the inventory condition enum only has four states, so
        // Lost/Stolen/Destroyed all collapse to 'Lost'.
        $this->assertSame('Damaged', equipment_condition_for_loss_report('Damaged'));
        $this->assertSame('Lost', equipment_condition_for_loss_report('Lost'));
        $this->assertSame('Lost', equipment_condition_for_loss_report('Stolen'));
        $this->assertSame('Lost', equipment_condition_for_loss_report('Destroyed'));
    }

    public function test_loss_report_mapping_always_yields_a_valid_condition(): void
    {
        foreach (ARTEMIS_LOSS_REPORT_TYPES as $type) {
            $this->assertContains(
                equipment_condition_for_loss_report($type),
                ARTEMIS_EQUIPMENT_CONDITIONS,
                "Report type '{$type}' must map onto the equipment condition enum."
            );
        }
    }

    public function test_equipment_summary_counts_by_condition(): void
    {
        $counts = summarize_equipment_conditions([
            ['condition_status' => 'Good'],
            ['condition_status' => 'Good'],
            ['condition_status' => 'Needs Repair'],
            ['condition_status' => 'Lost'],
        ]);

        $this->assertSame(2, $counts['Good']);
        $this->assertSame(1, $counts['Needs Repair']);
        $this->assertSame(0, $counts['Damaged']);
        $this->assertSame(1, $counts['Lost']);
    }

    public function test_equipment_summary_defaults_and_ignores_unknown_conditions(): void
    {
        $counts = summarize_equipment_conditions([
            [],                                    // missing key defaults to Good
            ['condition_status' => 'Pulverised'],  // not in the enum — ignored
        ]);

        $this->assertSame(1, $counts['Good']);
        $this->assertSame(0, array_sum($counts) - $counts['Good']);
    }

    public function test_empty_equipment_summary_is_all_zeroes(): void
    {
        $counts = summarize_equipment_conditions([]);

        $this->assertSame(ARTEMIS_EQUIPMENT_CONDITIONS, array_keys($counts));
        $this->assertSame(0, array_sum($counts));
    }

    public function test_escalation_action_matches_the_work_instruction(): void
    {
        // WI-OCA-09: first violation -> Dean's written warning;
        // repeat -> Grievance Board chaired by the Head of HRMO.
        $this->assertStringContainsString(
            'College Dean',
            escalation_recommended_action('First Violation')
        );
        $this->assertStringContainsString(
            'Grievance Board',
            escalation_recommended_action('Repeated Violation')
        );
    }

    public function test_faculty_compliance_terminal_and_actionable_states_are_explicit(): void
    {
        $this->assertContains('Endorsed to Dean', faculty_compliance_statuses());
        $this->assertContains('Referred to Chancellor', faculty_compliance_statuses());
        $this->assertContains('Decision Communicated', faculty_compliance_statuses());

        $this->assertTrue(faculty_compliance_is_dean_actionable(['status' => 'Endorsed to Dean']));
        $this->assertTrue(faculty_compliance_is_dean_actionable(['status' => 'Under Investigation']));
        $this->assertFalse(faculty_compliance_is_dean_actionable(['status' => 'Written Warning Issued']));
        $this->assertTrue(faculty_compliance_is_complete('Invalid - Closed'));
        $this->assertTrue(faculty_compliance_is_complete('Decision Communicated'));
    }

    public function test_appeal_disciplines_cover_the_manual_and_bantog_fields(): void
    {
        // Art. IV Sec. 12 disciplines plus the two BANTOG-only fields
        // (Art. VIII Sec. 22-23) the admission appeal form must offer.
        foreach (['Music', 'Dance', 'Theater Arts', 'Film', 'Visual Arts', 'Architecture', 'Literature'] as $discipline) {
            $this->assertContains($discipline, ARTEMIS_APPEAL_DISCIPLINES);
        }
    }

    public function test_decision_evidence_reports_coverage_without_presenting_it_as_approval_probability(): void
    {
        $summary = summarize_decision_evidence([
            ['pass' => true],
            ['pass' => false],
            ['pass' => null],
            ['pass' => null],
        ]);

        $this->assertSame(50, $summary['evidenceCoverage']);
        $this->assertSame('Moderate evidence coverage', $summary['confidenceLabel']);
        $this->assertSame(1, $summary['passed']);
        $this->assertSame(1, $summary['failed']);
        $this->assertSame(2, $summary['unknown']);
    }

    public function test_eligibility_result_is_versioned_explainable_and_human_reviewed(): void
    {
        $result = evaluate_application_eligibility('stipend', null, []);

        $this->assertSame(ARTEMIS_DECISION_SUPPORT_VERSION, $result['rulesetVersion']);
        $this->assertSame('Explainable policy-rule inference', $result['engine']);
        $this->assertIsInt($result['evidenceCoverage']);
        $this->assertNotSame('', $result['explanation']);
        $this->assertTrue($result['requiresHumanReview']);
        $this->assertStringContainsString('not a probability', $result['confidenceBasis']);
        $this->assertSame('ELIG-STIPEND-01', $result['checks'][0]['reasonCode']);
    }

    public function test_review_assistant_excludes_video_from_document_screening_totals(): void
    {
        $eligibility = evaluate_application_eligibility('audition_recruitment', null, []);
        $documents = [['screenable' => true, 'screening' => ['verdict' => 'Needs Manual Verification']]];
        $baseline = build_application_review_assistant('audition_recruitment', 2, 'Under Review', $eligibility, $documents);
        $documents[] = ['screenable' => false, 'screening' => ['verdict' => 'Possible inconsistency detected']];
        $this->assertSame(
            $baseline,
            build_application_review_assistant('audition_recruitment', 2, 'Under Review', $eligibility, $documents)
        );
    }

    public function test_review_assistant_explains_next_oca_action_without_auto_deciding(): void
    {
        $eligibility = evaluate_application_eligibility('audition_recruitment', null, []);
        $submitted = build_application_review_assistant(
            'audition_recruitment',
            1,
            'Pending',
            $eligibility,
            [],
            [],
            ['auditionCallLinked' => true, 'assignedEvaluatorCount' => 0]
        );

        $this->assertSame('ARTEMIS Decision Support Assistant', $submitted['title']);
        $this->assertStringContainsString('No narrative note is required', $submitted['nextAction']);
        $this->assertTrue($submitted['requiresHumanReview']);
        $this->assertStringContainsString('not an approval probability', $submitted['limitation']);

        $evaluation = build_application_review_assistant(
            'audition_recruitment',
            3,
            'Evaluation',
            $eligibility,
            [],
            [],
            ['auditionCallLinked' => true, 'assignedEvaluatorCount' => 0]
        );
        $this->assertSame('blocked', $evaluation['state']);
        $this->assertStringContainsString('active trainer/evaluator', $evaluation['blockers'][0]);

        $withRating = build_application_review_assistant(
            'audition_recruitment',
            3,
            'Evaluation',
            $eligibility,
            [],
            [['decision' => 'Pass']],
            ['auditionCallLinked' => true, 'assignedEvaluatorCount' => 1]
        );
        $this->assertSame([], $withRating['blockers']);
        $this->assertSame(1, $withRating['facts']['assignedEvaluators']);
        $this->assertStringContainsString('OCA Decision', $withRating['nextAction']);
    }

    public function test_eligibility_never_uses_legacy_gwa_or_years_active_as_exact_evidence(): void
    {
        $result = evaluate_application_eligibility('stipend', [
            'active_member' => 1,
            'years_active' => 5,
            'gwa' => 1.25,
            'active_semesters' => null,
            'membership_certificate_reference' => null,
            'membership_verified_at' => null,
            'verified_has_failing_grade' => null,
        ], [
            'List of Performances (certified by Trainer & Head of OCA)',
            'Consent Form',
            'Certified True Copy of Grades',
            'Certification of Active RPAG Membership',
            'Performer Profile / Portfolio',
        ]);

        $this->assertSame('Needs Verification', $result['verdict']);
        $this->assertNull($result['checks'][1]['pass']);
        $this->assertNull($result['checks'][2]['pass']);
        $this->assertNull($result['checks'][3]['pass']);
    }

    public function test_stipend_eligibility_accepts_exact_verified_membership_and_grade_evidence(): void
    {
        $result = evaluate_application_eligibility('stipend', [
            'active_member' => 1,
            'active_semesters' => 2,
            'membership_certificate_reference' => 'OCA-MEMBERSHIP-001',
            'membership_verified_at' => '2026-09-27',
            'verified_has_failing_grade' => 0,
        ], [
            'List of Performances (certified by Trainer & Head of OCA)',
            'Consent Form',
            'Certified True Copy of Grades',
            'Certification of Active RPAG Membership',
            'Performer Profile / Portfolio',
        ]);

        $this->assertSame('Eligible', $result['verdict']);
        $this->assertTrue($result['checks'][1]['pass']);
        $this->assertTrue($result['checks'][2]['pass']);
        $this->assertTrue($result['checks'][3]['pass']);
    }

    public function test_retrospective_validation_reports_confusion_matrix_and_small_sample_boundary(): void
    {
        $summary = summarize_decision_validation([
            ['systemVerdict' => 'Eligible', 'humanDecision' => 'Approved'],
            ['systemVerdict' => 'Eligible', 'humanDecision' => 'Rejected'],
            ['systemVerdict' => 'Not Eligible', 'humanDecision' => 'Rejected'],
            ['systemVerdict' => 'Not Eligible', 'humanDecision' => 'Approved'],
            ['systemVerdict' => 'Needs Verification', 'humanDecision' => 'Approved'],
        ]);

        $this->assertSame(5, $summary['labeledDecisionCount']);
        $this->assertSame(4, $summary['evaluatedCount']);
        $this->assertSame(80.0, $summary['coverage']);
        $this->assertSame(50.0, $summary['agreement']);
        $this->assertSame(50.0, $summary['precision']);
        $this->assertSame(50.0, $summary['recall']);
        $this->assertSame(2, $summary['humanOverrideCount']);
        $this->assertStringContainsString('Preliminary', $summary['validationState']);
        $this->assertStringContainsString('not approval probability', $summary['limitation']);
    }

    public function test_talent_ranking_explains_score_and_flags_a_tie_for_human_review(): void
    {
        $ranked = recommend_rpag_placement([
            ['category_name' => 'Choir', 'proficiency_level' => 'Advanced'],
            ['category_name' => 'Rondalla', 'proficiency_level' => 'Advanced'],
        ], ['active_member' => 1, 'years_active' => 2]);

        $this->assertSame('Tied or closely matched', $ranked[0]['rankingConfidence']);
        $this->assertTrue($ranked[0]['requiresHumanReview']);
        $this->assertSame(ARTEMIS_DECISION_SUPPORT_VERSION, $ranked[0]['rulesetVersion']);
        $this->assertSame(3, $ranked[0]['scoreComponents']['proficiency']);
        $this->assertArrayNotHasKey('activeMembership', $ranked[0]['scoreComponents']);
        $this->assertStringContainsString('member strength is assessed separately', $ranked[0]['rationale']);

        $inactiveRanking = recommend_rpag_placement([
            ['category_name' => 'Choir', 'proficiency_level' => 'Advanced'],
        ], ['active_member' => 0, 'years_active' => 0]);
        $this->assertSame($ranked[0]['score'], $inactiveRanking[0]['score']);
    }

    public function test_rpag_member_strength_requires_exact_evidence_and_never_infers_semesters_from_legacy_tenure(): void
    {
        $needsVerification = assess_rpag_member_strength([
            'active_member' => 1,
            'years_active' => 5,
            'active_semesters' => null,
            'membership_verified_at' => null,
            'membership_certificate_reference' => null,
            'standing_status' => 'Needs Verification',
        ], [['scoreComponents' => ['proficiency' => 4]]], [
            'verifiedParticipationCount' => 4,
            'recentParticipationCount' => 2,
            'trainingEvidenceCount' => 2,
            'performanceEvidenceCount' => 2,
        ]);

        $this->assertSame('Needs membership verification', $needsVerification['classification']);
        $this->assertSame(25, $needsVerification['evidenceCompleteness']);
        $this->assertSame('Needs evidence', $needsVerification['benefitReadiness'][0]['state']);

        $core = assess_rpag_member_strength([
            'active_member' => 1,
            'active_semesters' => 4,
            'membership_started_at' => '2024-08-01',
            'membership_verified_at' => date('Y-m-d'),
            'membership_certificate_reference' => 'OCA-RPAG-REG-001',
            'standing_status' => 'Good Standing',
        ], [['scoreComponents' => ['proficiency' => 3]]], [
            'verifiedParticipationCount' => 3,
            'recentParticipationCount' => 3,
            'trainingEvidenceCount' => 2,
            'performanceEvidenceCount' => 1,
            'lastReviewAt' => date('Y-m-d'),
        ]);

        $this->assertSame('Core RPAG member', $core['classification']);
        $this->assertSame(100, $core['evidenceCompleteness']);
        $this->assertSame('Evidence ready', $core['benefitReadiness'][0]['state']);
        $this->assertStringContainsString('final membership', $core['limitation']);

        $establishedWithoutActivity = assess_rpag_member_strength([
            'active_member' => 1,
            'active_semesters' => 2,
            'membership_verified_at' => date('Y-m-d'),
            'membership_certificate_reference' => 'OCA-RPAG-REG-002',
            'standing_status' => 'Good Standing',
        ], [['scoreComponents' => ['proficiency' => 2]]]);

        $this->assertSame('Established active member', $establishedWithoutActivity['classification']);
        $this->assertSame(75, $establishedWithoutActivity['evidenceCompleteness']);
        $this->assertSame('optional', $establishedWithoutActivity['evidenceChecks'][4]['state']);
    }

    public function test_application_workflow_insight_flags_internal_target_breach(): void
    {
        $now = new \DateTimeImmutable('2026-09-14 12:00:00');
        $insight = application_workflow_insight([
            'status' => 'Pending',
            'current_stage' => 1,
            'submitted_at' => '2026-09-10 12:00:00',
            'updated_at' => '2026-09-10 12:00:00',
        ], [], $now);

        $this->assertSame('Overdue', $insight['urgency']);
        $this->assertSame(2, $insight['serviceTargetDays']);
        $this->assertSame(2, $insight['overdueDays']);
        $this->assertSame(4, $insight['ageDays']);
        $this->assertStringContainsString('not a policy deadline', $insight['targetBasis']);

        $custom = application_workflow_insight([
            'status' => 'Pending',
            'current_stage' => 1,
            'submitted_at' => '2026-09-10 12:00:00',
            'updated_at' => '2026-09-10 12:00:00',
        ], [], $now, ['Pending' => 10]);
        $this->assertSame(10, $custom['serviceTargetDays']);
        $this->assertSame('On track', $custom['urgency']);
    }

    public function test_workflow_summary_reports_turnaround_oldest_queue_and_bottleneck(): void
    {
        $summary = summarize_workflow_optimization([
            ['urgency' => 'Overdue', 'turnaroundDays' => null, 'stageAgeDays' => 7, 'status' => 'Under Review', 'applicationCode' => 'APP-1'],
            ['urgency' => 'Due soon', 'turnaroundDays' => null, 'stageAgeDays' => 2, 'status' => 'Pending', 'applicationCode' => 'APP-2'],
            ['urgency' => 'Resolved', 'turnaroundDays' => 4, 'stageAgeDays' => 1, 'status' => 'Approved', 'applicationCode' => 'APP-3'],
            ['urgency' => 'Resolved', 'turnaroundDays' => 6, 'stageAgeDays' => 1, 'status' => 'Rejected', 'applicationCode' => 'APP-4'],
        ]);

        $this->assertSame(2, $summary['openCount']);
        $this->assertSame(1, $summary['overdueCount']);
        $this->assertSame(1, $summary['dueSoonCount']);
        $this->assertSame(5.0, $summary['averageTurnaroundDays']);
        $this->assertSame('APP-1', $summary['oldestOpen']['applicationCode']);
        $this->assertSame('Under Review', $summary['bottleneckStatus']);
    }

    public function test_resource_operations_report_overdue_sharing_and_do_not_fake_a_forecast(): void
    {
        $summary = summarize_resource_operations(
            [
                ['equipment_id' => 1, 'item_name' => 'Microphone', 'condition_status' => 'Good'],
                ['equipment_id' => 2, 'item_name' => 'Speaker', 'condition_status' => 'Needs Repair'],
            ],
            [
                ['equipment_id' => 1, 'status' => 'In Transit', 'requested_end_date' => '2026-09-10'],
                ['equipment_id' => 1, 'status' => 'Returned', 'requested_end_date' => '2026-09-09'],
            ],
            [['status' => 'Under Investigation']],
            [['status' => 'PR Prepared']],
            new \DateTimeImmutable('2026-09-15')
        );

        $this->assertSame(1, $summary['attentionCount']);
        $this->assertSame(1, $summary['activeShareCount']);
        $this->assertSame(1, $summary['overdueShareCount']);
        $this->assertSame(1, $summary['openLossReportCount']);
        $this->assertSame(50, $summary['utilizationCoverage']);
        $this->assertSame('Microphone', $summary['mostRequestedItem']['name']);
        $this->assertFalse($summary['forecastAvailable']);
    }

    public function test_resource_operations_project_maintenance_only_from_sufficient_dated_history(): void
    {
        $summary = summarize_resource_operations(
            [['equipment_id' => 7, 'item_name' => 'Audio Console', 'condition_status' => 'Good']],
            [], [], [], new \DateTimeImmutable('2026-09-15'),
            [
                ['equipment_id' => 7, 'maintenance_date' => '2026-03-01'],
                ['equipment_id' => 7, 'maintenance_date' => '2026-05-30'],
                ['equipment_id' => 7, 'maintenance_date' => '2026-08-28'],
            ]
        );

        $this->assertTrue($summary['forecastAvailable']);
        $this->assertCount(1, $summary['maintenanceForecasts']);
        $this->assertSame(90, $summary['maintenanceForecasts'][0]['averageIntervalDays']);
        $this->assertSame('2026-11-26', $summary['maintenanceForecasts'][0]['nextSuggestedReviewDate']);
        $this->assertTrue($summary['maintenanceForecasts'][0]['requiresHumanReview']);
        $this->assertStringContainsString('not a failure prediction', $summary['forecastLimitation']);
    }

    public function test_event_conflict_detection_ignores_cancelled_and_different_time_slots(): void
    {
        $conflicts = detect_event_schedule_conflicts([
            ['event_id' => 1, 'title' => 'Choir Rehearsal', 'event_date' => '2026-10-01', 'event_time' => '10:00:00', 'location' => 'Auditorium', 'status' => 'Upcoming'],
            ['event_id' => 2, 'title' => 'Dance Rehearsal', 'event_date' => '2026-10-01', 'event_time' => '10:00:00', 'location' => 'AUDITORIUM', 'status' => 'Planning'],
            ['event_id' => 3, 'title' => 'Later Rehearsal', 'event_date' => '2026-10-01', 'event_time' => '14:00:00', 'location' => 'Auditorium', 'status' => 'Upcoming'],
            ['event_id' => 4, 'title' => 'Cancelled Event', 'event_date' => '2026-10-01', 'event_time' => '10:00:00', 'location' => 'Auditorium', 'status' => 'Cancelled'],
        ]);

        $this->assertCount(1, $conflicts);
        $this->assertSame([1, 2], $conflicts[0]['eventIds']);
        $this->assertTrue($conflicts[0]['requiresHumanReview']);
    }
}
