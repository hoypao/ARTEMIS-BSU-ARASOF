<?php

namespace App\Http\Controllers;

use App\Services\AuditionIntelligenceService;
use App\Services\AuditionVideoNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Trainer/Coach dashboard — the account type WI-OCA-03/04/05/10 and Art. VI
 * Sec. 17 of the Manual assign endorsement, certification, and monitoring
 * duties to, distinct from OCA (admin). A trainer sees the RPAG members
 * assigned to them (performer_profiles.trainer_id), their own Trainer Level
 * Equivalency evaluation/honorarium record, and can:
 *   - self-report training hours rendered (feeds their own honorarium), and
 *   - digitally endorse their members' applications where the type's
 *     document checklist requires a trainer endorsement (BANTOG Art. VIII
 *     Sec. 25-e / WI-OCA-10, External Invitation WI-OCA-06, Appeal WI-OCA-02)
 *     — recorded in application_endorsements and recognized by the admin's
 *     eligibility checker exactly like an uploaded endorsement letter.
 */
class TrainerDashboardController extends Controller
{
    public function index(Request $request)
    {
        $trainer = current_user();
        $pdo = getDB();

        $stmt = $pdo->prepare(
            "SELECT p.*, u.first_name, u.last_name, u.id_number, u.course
             FROM performer_profiles p
             JOIN users u ON u.user_id = p.user_id
             WHERE p.trainer_id = :tid AND u.graduation_archived_at IS NULL
             ORDER BY u.last_name, u.first_name"
        );
        $stmt->execute(['tid' => $trainer['user_id']]);
        $members = $stmt->fetchAll();

        $activeCount = 0;
        foreach ($members as $m) {
            if ($m['active_member']) {
                $activeCount++;
            }
        }

        $stmt = $pdo->prepare('SELECT * FROM trainer_evaluations WHERE trainer_user_id = :tid ORDER BY created_at DESC, evaluation_id DESC');
        $stmt->execute(['tid' => $trainer['user_id']]);
        $evaluations = $stmt->fetchAll();
        $latestEvaluation = $evaluations[0] ?? null;
        $trainerAnnouncements = $pdo->query(
            "SELECT * FROM announcements WHERE audience IN ('Trainers','All Staff')
             AND created_at <= CURRENT_TIMESTAMP ORDER BY created_at DESC, announcement_id DESC LIMIT 5"
        )->fetchAll();

        // Calls this trainer has explicitly been assigned to evaluate. This is
        // operational context only; OCA still owns call authorization and status.
        $stmt = $pdo->prepare(
            "SELECT c.*,
                    COUNT(DISTINCT a.application_id) AS applicant_count,
                    COUNT(DISTINCT r.application_id) AS rated_count,
                    COUNT(DISTINCT CASE WHEN a.current_stage = 3 AND a.status = 'Evaluation' THEN a.application_id END) AS evaluation_count
             FROM audition_call_evaluators ace
             JOIN audition_calls c ON c.audition_call_id = ace.audition_call_id
             LEFT JOIN applications a ON a.audition_call_id = c.audition_call_id AND a.status <> 'Archived'
                AND EXISTS (SELECT 1 FROM users student WHERE student.user_id = a.user_id AND student.graduation_archived_at IS NULL)
             LEFT JOIN audition_ratings r ON r.application_id = a.application_id AND r.trainer_id = :rating_tid AND r.video_revision = a.audition_video_revision
             WHERE ace.trainer_id = :assigned_tid
             GROUP BY c.audition_call_id
             ORDER BY (c.status = 'Published') DESC, c.audition_at DESC, c.created_at DESC"
        );
        $stmt->execute(['rating_tid' => $trainer['user_id'], 'assigned_tid' => $trainer['user_id']]);
        $assignedAuditionCalls = $stmt->fetchAll();

        // What this trainer actually coaches right now — derived live from their
        // assigned members' own recorded talents/troupes, not a one-off evaluation
        // field, so it changes automatically as member assignments/talents change.
        $stmt = $pdo->prepare(
            "SELECT DISTINCT tc.name
             FROM performer_talents pt
             JOIN performer_profiles p ON p.profile_id = pt.profile_id
             JOIN users u ON u.user_id = p.user_id
             JOIN talent_categories tc ON tc.category_id = pt.category_id
             WHERE p.trainer_id = :tid AND u.graduation_archived_at IS NULL
             ORDER BY tc.name"
        );
        $stmt->execute(['tid' => $trainer['user_id']]);
        $memberDisciplines = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        $disciplineLabel = $memberDisciplines ? implode(', ', $memberDisciplines) : 'No RPAG members assigned yet';

        // Applications belonging to this trainer's own RPAG members, with whether
        // this application's type requires a trainer endorsement and whether one
        // has already been recorded.
        $stmt = $pdo->prepare(
            "SELECT a.application_id, a.application_code, a.status, a.current_stage, a.submitted_at, t.code AS type_code, t.name AS type_name,
                    u.first_name, u.last_name, e.endorsement_id, e.endorsed_at, e.note AS endorsement_note,
                    d.reference_number AS decision_reference, d.decision_date, d.authority_role AS decision_authority
             FROM applications a
             JOIN application_types t ON t.type_id = a.type_id
             JOIN users u ON u.user_id = a.user_id
             JOIN performer_profiles p ON p.user_id = a.user_id
             LEFT JOIN application_endorsements e ON e.application_id = a.application_id AND e.trainer_user_id = :tid
             LEFT JOIN application_decision_records d ON d.application_id = a.application_id
             WHERE p.trainer_id = :tid3 AND u.graduation_archived_at IS NULL AND a.status <> 'Archived'
             ORDER BY a.submitted_at DESC"
        );
        $stmt->execute(['tid' => $trainer['user_id'], 'tid3' => $trainer['user_id']]);
        $memberApplications = $stmt->fetchAll();

        $endorsementRequirement = application_document_requirements();
        foreach ($memberApplications as &$app) {
            $app['requires_endorsement'] = (bool) ($endorsementRequirement[$app['type_code']]['endorsement'] ?? false);
            $app['endorsed'] = $app['endorsement_id'] !== null;
            $app['can_endorse'] = $app['requires_endorsement'] && !$app['endorsed'] && self::endorsementIsOpen($app['status']);
        }
        unset($app);

        // Real breakdowns for the dashboard charts — counted from the same
        // member-applications list the table below renders, never a separate
        // hardcoded figure.
        $memberStatusCounts = ['Approved' => 0, 'Pending' => 0, 'Under Review' => 0, 'Evaluation' => 0, 'Incomplete' => 0, 'Rejected' => 0];
        $memberTypeCounts = [];
        foreach ($memberApplications as $app) {
            $memberStatusCounts[$app['status']] = ($memberStatusCounts[$app['status']] ?? 0) + 1;
            $memberTypeCounts[$app['type_name']] = ($memberTypeCounts[$app['type_name']] ?? 0) + 1;
        }
        arsort($memberTypeCounts);

        $trainerId = (int) $trainer['user_id'];
        $auditionApplications = $this->auditionApplications($pdo, $trainerId);
        $auditionReplacementAlerts = array_column(AuditionVideoNotifications::forTrainer($trainerId), null, 'applicationId');
        $auditionPendingCount = 0;
        $auditionRecordedCount = 0;
        $auditionWaitingCount = 0;
        foreach ($auditionApplications as &$aa) {
            $aa['rubric_scores'] = json_decode($aa['rubric_scores'] ?: 'null', true);
            $aa['rating_lock_reason'] = audition_rating_lock_reason($aa);
            $aa['is_legacy'] = $aa['audition_call_id'] === null;
            $stages = application_progress_stages('audition_recruitment');
            $stage = max(1, min(count($stages), (int) $aa['current_stage']));
            $aa['progress_stage'] = $stage;
            $aa['progress_label'] = $stages[$stage - 1];
            if ($aa['status'] === 'Incomplete') {
                $aa['trainer_action_label'] = 'Waiting for student correction';
                $aa['trainer_action_text'] = $aa['rating_lock_reason'];
                $aa['trainer_action_tone'] = 'waiting';
            } elseif (in_array($aa['status'], ['Approved', 'Rejected'], true)) {
                $aa['trainer_action_label'] = 'Final result recorded';
                $aa['trainer_action_text'] = 'OCA recorded the final result: ' . ($aa['status'] === 'Approved' ? 'Accepted' : 'Not Accepted') . '.';
                $aa['trainer_action_tone'] = 'complete';
            } elseif ($stage < 3) {
                $aa['trainer_action_label'] = 'Waiting for OCA';
                $aa['trainer_action_text'] = 'OCA must complete screening and move this application to Audition Evaluation.';
                $aa['trainer_action_tone'] = 'waiting';
            } elseif ($stage === 3 && $aa['rating_lock_reason'] !== null) {
                $aa['trainer_action_label'] = 'Evaluation unavailable';
                $aa['trainer_action_text'] = $aa['rating_lock_reason'];
                $aa['trainer_action_tone'] = 'waiting';
            } elseif ($stage === 3 && $aa['rating_id'] === null && isset($aa['automatic_score'])) {
                $aa['trainer_action_label'] = 'AI rating complete';
                $aa['trainer_action_text'] = $aa['automatic_score'].'/100 · Trainer feedback is optional. OCA records the decision.';
                $aa['trainer_action_tone'] = 'complete';
            } elseif ($stage === 3 && $aa['rating_id'] === null) {
                $aa['trainer_action_label'] = 'Your evaluation is required';
                $aa['trainer_action_text'] = 'Record your rating and Pass/Fail recommendation for the OCA decision.';
                $aa['trainer_action_tone'] = 'action';
            } elseif ($stage === 3) {
                $aa['trainer_action_label'] = 'Evaluation recorded';
                $aa['trainer_action_text'] = 'Your recommendation is saved and ready for OCA decision review.';
                $aa['trainer_action_tone'] = 'complete';
            } elseif ($stage === 4) {
                $aa['trainer_action_label'] = 'With OCA for decision';
                $aa['trainer_action_text'] = 'Evaluation is complete. OCA is recording and releasing the confirmed result.';
                $aa['trainer_action_tone'] = 'complete';
            } else {
                $aa['trainer_action_label'] = 'Waiting for OCA result';
                $aa['trainer_action_text'] = 'OCA will release the final result.';
                $aa['trainer_action_tone'] = 'waiting';
            }
            if ($aa['rating_id'] === null && $aa['rating_lock_reason'] === null && !isset($aa['automatic_score'])) {
                $auditionPendingCount++;
                $aa['queue_state'] = 'action';
            } elseif ($aa['status'] !== 'Incomplete' && ($aa['rating_id'] !== null || ($stage >= 3 && isset($aa['automatic_score'])))) {
                $auditionRecordedCount++;
                $aa['queue_state'] = 'recorded';
            } else {
                $auditionWaitingCount++;
                $aa['queue_state'] = 'waiting';
            }
        }
        unset($aa);
        $pendingByCall = array_count_values(array_column(array_filter($auditionApplications,
            fn ($application) => $application['queue_state'] === 'action'), 'audition_call_id'));
        foreach ($assignedAuditionCalls as &$assignedCall) {
            $assignedCall['pending_rating_count'] = $pendingByCall[$assignedCall['audition_call_id']] ?? 0;
        }
        unset($assignedCall);

        // Contract evidence, verified service attendance, and honorarium claim
        // states stay visible to the trainer without granting approval rights.
        $stmt = $pdo->prepare(
            'SELECT * FROM trainer_service_engagements WHERE trainer_user_id=:trainer
             ORDER BY start_date DESC,engagement_id DESC'
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerEngagements = $stmt->fetchAll();
        $eligibleEngagements = array_filter($trainerEngagements, static fn (array $engagement): bool =>
            in_array($engagement['status'], ['Approved', 'Active', 'Completed'], true));

        $stmt = $pdo->prepare(
            'SELECT a.*,e.contract_reference FROM trainer_service_attendance a
             JOIN trainer_service_engagements e ON e.engagement_id=a.engagement_id
             WHERE a.trainer_user_id=:trainer ORDER BY a.service_date DESC,a.attendance_id DESC'
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerAttendance = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            'SELECT c.*,e.contract_reference FROM honorarium_claims c
             JOIN trainer_service_engagements e ON e.engagement_id=c.engagement_id
             WHERE c.trainer_user_id=:trainer ORDER BY c.created_at DESC,c.claim_id DESC'
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerHonorariumClaims = $stmt->fetchAll();
        $latestHonorariumClaim = $trainerHonorariumClaims[0] ?? null;

        $stmt = $pdo->prepare(
            "SELECT d.*,e.contract_reference,
                    EXISTS(SELECT 1 FROM stipend_attendance_entries a WHERE a.trainer_document_id=d.document_id AND a.verification_status='Verified') AS has_verified_stipend
             FROM trainer_documents d
             LEFT JOIN trainer_service_engagements e ON e.engagement_id=d.engagement_id
             WHERE d.trainer_user_id=:trainer ORDER BY d.created_at DESC,d.document_id DESC"
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerDocuments = $stmt->fetchAll();

        // Stipend activity evidence is submitted by the assigned trainer as a
        // batch, then independently verified by OCA before it becomes payable.
        $stmt = $pdo->prepare(
            "SELECT a.application_id,a.application_code,a.status AS application_status,
                    u.user_id,u.first_name,u.last_name,u.id_number,u.course,
                    COALESCE(s.status,'Evidence Review') AS stipend_status,
                    COALESCE(s.verified_hours,0) AS verified_hours,
                    COALESCE(s.computed_amount,0) AS computed_amount
             FROM performer_profiles p
             JOIN users u ON u.user_id=p.user_id
             JOIN applications a ON a.user_id=u.user_id
             JOIN application_types t ON t.type_id=a.type_id AND t.code='stipend'
             LEFT JOIN stipend_disbursements s ON s.application_id=a.application_id
             WHERE p.trainer_id=:trainer AND u.graduation_archived_at IS NULL AND a.status <> 'Rejected'
               AND COALESCE(s.status,'Evidence Review') <> 'Released'
               AND a.application_id=(
                   SELECT MAX(a2.application_id) FROM applications a2
                   JOIN application_types t2 ON t2.type_id=a2.type_id
                   WHERE a2.user_id=u.user_id AND t2.code='stipend' AND a2.status <> 'Rejected'
               )
             ORDER BY u.last_name,u.first_name"
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerStipendMembers = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT s.*,a.application_code,CONCAT(u.first_name,' ',u.last_name) student_name,
                    d.original_name,d.verification_status AS document_status,
                    (COALESCE(p.trainer_id,0)=s.trainer_user_id AND a.status<>'Rejected' AND COALESCE(sd.status,'Evidence Review')<>'Released') AS can_correct
             FROM stipend_attendance_entries s
             JOIN applications a ON a.application_id=s.application_id
             JOIN users u ON u.user_id=s.student_user_id
             LEFT JOIN trainer_documents d ON d.document_id=s.trainer_document_id
             LEFT JOIN performer_profiles p ON p.user_id=s.student_user_id
             LEFT JOIN stipend_disbursements sd ON sd.application_id=s.application_id
             WHERE s.trainer_user_id=:trainer
             ORDER BY (s.verification_status='Returned' AND can_correct) DESC,s.activity_date DESC,s.attendance_id DESC LIMIT 100"
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $trainerStudentActivities = $stmt->fetchAll();

        $latestCorrectionIds = DB::table('trainer_record_corrections')->where('trainer_user_id', $trainer['user_id'])
            ->selectRaw('MAX(id) AS id')->groupBy('record_kind', 'record_id');
        $trainerCorrections = DB::table('trainer_record_corrections')
            ->whereIn('id', $latestCorrectionIds)
            ->get(['id', 'record_kind', 'record_id', 'return_reason', 'correction_note', 'resubmitted_at'])
            ->keyBy(fn (object $entry) => $entry->record_kind . '-' . $entry->record_id);

        $trainerActivityEvents = $pdo->query(
            'SELECT event_id,title,event_date,status FROM events ORDER BY event_date DESC,event_id DESC LIMIT 60'
        )->fetchAll();

        $fullName = trim($trainer['first_name'] . ' ' . $trainer['last_name']);
        $initials = strtoupper(mb_substr($trainer['first_name'], 0, 1) . mb_substr($trainer['last_name'], 0, 1));

        $pageTitle = 'Trainer Dashboard';

        return view('pages.trainer_dashboard', get_defined_vars());
    }

    /** Trainer self-reports their own hours rendered this period — recomputes honorarium if a rate is already on file. */
    public function updateHours(Request $request)
    {
        flash_set('error', 'Aggregate hours are no longer accepted. Submit each dated service entry with its DTR/IAWAAR reference in Service Records.');
        return redirect()->route('trainer.dashboard', ['tab' => 'records']);
    }

    /** Digitally endorse one of this trainer's own members' applications (WI-OCA-10/06/02 endorsement requirement). */
    public function endorseApplication(Request $request)
    {
        $trainer = current_user();
        $pdo = getDB();
        $applicationId = (int) $request->input('application_id', 0);
        $note = $request->input('note', '');
        $back = redirect()->route('trainer.dashboard', ['tab' => 'applications']);

        if ($applicationId <= 0) {
            flash_set('error', 'Invalid application.');
            return $back;
        }
        if ($note !== null && (!is_string($note) || mb_strlen($note) > 1000)) {
            flash_set('error', 'Keep the endorsement note within 1,000 characters.');
            return $back->with('trainer_endorsement_retry', $applicationId)
                ->withInput(['note' => is_string($note) ? mb_substr($note, 0, 1001) : '']);
        }
        $note = trim((string) $note);

        [$level, $message] = DB::transaction(function () use ($pdo, $applicationId, $trainer, $note): array {
            $stmt = $pdo->prepare(
                "SELECT a.status, t.code AS type_code
                 FROM applications a
                 JOIN application_types t ON t.type_id = a.type_id
                 JOIN performer_profiles p ON p.user_id = a.user_id
                 JOIN users u ON u.user_id = a.user_id
                 WHERE a.application_id = :aid AND p.trainer_id = :tid AND u.graduation_archived_at IS NULL FOR UPDATE"
            );
            $key = ['aid' => $applicationId, 'tid' => $trainer['user_id']];
            $stmt->execute($key);
            $app = $stmt->fetch();

            if (!$app) {
                return ['error', 'That application is not assigned to you.'];
            }
            if (empty(application_document_requirements()[$app['type_code']]['endorsement'])) {
                return ['error', 'This application type does not require a trainer endorsement.'];
            }

            $stmt = $pdo->prepare('SELECT 1 FROM application_endorsements WHERE application_id=:aid AND trainer_user_id=:tid FOR UPDATE');
            $stmt->execute($key);
            if ($stmt->fetchColumn()) {
                return ['success', 'Your endorsement was already recorded.'];
            }
            if (!self::endorsementIsOpen($app['status'])) {
                return ['error', 'This application is no longer available for trainer endorsement.'];
            }

            $stmt = $pdo->prepare('INSERT INTO application_endorsements (application_id, trainer_user_id, note) VALUES (:aid, :tid, :note)');
            $stmt->execute($key + ['note' => $note !== '' ? $note : null]);
            return ['success', 'Endorsement recorded for OCA review.'];
        }, 3);

        flash_set($level, $message);
        return $level === 'success'
            ? $back->with('trainer_endorsement_result', $applicationId)
            : $back->with('trainer_endorsement_retry', $applicationId)->withInput(['note' => $note]);
    }

    private static function endorsementIsOpen(string $status): bool
    {
        return in_array($status, ['Pending', 'Under Review', 'Evaluation'], true);
    }

    /** Records/updates this trainer's score, Pass/Fail decision, and remarks for an audition/recruitment applicant (WI-OCA-03). */
    private function auditionApplications(\PDO $pdo, int $trainerId): array
    {
        // Audition/Recruitment applicants awaiting a rating — WI-OCA-03 has the
        // trainer (with RPAG officers) rate and deliberate on every audition
        // applicant, not just this trainer's own already-assigned members, so
        // this is intentionally NOT scoped to performer_profiles.trainer_id.
        // New submissions use application-scoped declarations so a trainer sees
        // exactly what the applicant declared for this call. The profile list is
        // retained only as a fallback for pre-workflow legacy records.
        $stmt = $pdo->prepare(
            "SELECT a.application_id, a.application_code, a.audition_call_id, a.status, a.current_stage, a.submitted_at, a.audition_video_revision,
                    c.call_code AS audition_call_code, c.title AS audition_call_title, c.audition_at, c.venue AS audition_venue,
                    c.registration_opens_at, c.registration_closes_at, c.status AS call_status,
                    u.user_id, u.first_name, u.last_name, u.id_number, u.course,
                    COALESCE(GROUP_CONCAT(DISTINCT tc.name ORDER BY d.is_primary DESC, tc.name SEPARATOR ', '),
                      (SELECT GROUP_CONCAT(DISTINCT legacy_tc.name ORDER BY legacy_tc.name SEPARATOR ', ')
                       FROM performer_profiles legacy_p JOIN performer_talents legacy_pt ON legacy_pt.profile_id=legacy_p.profile_id
                       JOIN talent_categories legacy_tc ON legacy_tc.category_id=legacy_pt.category_id WHERE legacy_p.user_id=a.user_id)) AS talent_categories,
                    MAX(CASE WHEN LOWER(tc.name) LIKE '%dance%' THEN 1 ELSE 0 END) AS is_dance_application,
                    r.rating_id, r.score, r.rubric_scores, r.decision, r.remarks, r.intelligence_review, r.rated_at
             FROM applications a
             JOIN application_types t ON t.type_id = a.type_id
             JOIN users u ON u.user_id = a.user_id
             LEFT JOIN application_talent_declarations d ON d.application_id = a.application_id
             LEFT JOIN talent_categories tc ON tc.category_id = d.category_id
              LEFT JOIN audition_ratings r ON r.application_id = a.application_id AND r.trainer_id = :tid AND r.video_revision = a.audition_video_revision
              LEFT JOIN audition_calls c ON c.audition_call_id = a.audition_call_id
              WHERE t.code = 'audition_recruitment' AND u.graduation_archived_at IS NULL AND a.status <> 'Archived'
                AND (a.audition_call_id IS NULL OR EXISTS (
                    SELECT 1 FROM audition_call_evaluators ace
                    WHERE ace.audition_call_id = a.audition_call_id AND ace.trainer_id = :assigned_tid
                ))
             GROUP BY a.application_id
             ORDER BY (r.rating_id IS NULL) DESC, a.submitted_at DESC"
        );
        $stmt->execute(['tid' => $trainerId, 'assigned_tid' => $trainerId]);
        $auditionApplications = $stmt->fetchAll();
        $auditionDocumentsByApp = [];
        $auditionIntelligenceByApp = [];
        if ($auditionApplications) {
            $applicationIds = array_map('intval', array_column($auditionApplications, 'application_id'));
            $placeholders = implode(',', array_fill(0, count($applicationIds), '?'));
            $stmt = $pdo->prepare("SELECT document_id,application_id,document_type,file_name,file_type FROM application_documents WHERE application_id IN ($placeholders) AND superseded_at IS NULL AND document_type IN ('Unstructured Performer Résumé','Dancer Professional Presentation Photo','Dance Audition Video','Music Audition Video','Dance Audition Video (minimum 1 minute)') ORDER BY uploaded_at");
            $stmt->execute($applicationIds);
            foreach ($stmt->fetchAll() as $document) $auditionDocumentsByApp[(int) $document['application_id']][] = $document;

            $stmt = $pdo->prepare("SELECT * FROM audition_intelligence_assessments WHERE application_id IN ($placeholders)");
            $stmt->execute($applicationIds);
            foreach ($stmt->fetchAll() as $assessment) {
                foreach (['resume_findings','presentation_findings','video_findings'] as $field) {
                    $assessment[$field] = json_decode($assessment[$field] ?: 'null', true);
                }
                $auditionIntelligenceByApp[(int) $assessment['application_id']] = $assessment;
            }
        }
        foreach ($auditionApplications as &$application) {
            $id = (int) $application['application_id'];
            $application['audition_documents'] = $auditionDocumentsByApp[$id] ?? [];
            $application['intelligence'] = $auditionIntelligenceByApp[$id] ?? null;
            $assessment = $application['intelligence'];
            $document = (int) ($assessment['dance_video_document_id'] ?? 0);
            if (!empty($assessment['consent_at']) && $assessment['video_status'] === \App\Services\AuditionScore::COMPLETE
                && in_array($document, array_column($application['audition_documents'], 'document_id'))) {
                $application['automatic_score'] = \App\Services\AuditionScore::automaticRating(
                    $assessment['video_findings'] ?? [], (float) $assessment['video_duration_seconds'],
                    (int) $application['audition_video_revision'], $document
                );
            }
        }

        return $auditionApplications;
    }

    public function rateAudition(Request $request)
    {
        $trainer = current_user();
        $applicationId = (int) $request->input('application_id', 0);
        abort_if($request->boolean('practice'), 404);
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $videoRevision = (int) $request->input('video_revision', 1);
        $score = trim((string) $request->input('score', ''));
        $decision = $request->input('decision', '');
        $remarks = trim((string) $request->input('remarks', ''));
        $intelligenceReview = (string) $request->input('intelligence_review', '');

        if ($applicationId <= 0) {
            flash_set('error', 'Invalid application.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if (!in_array($decision, ['Pass', 'Fail'], true)) {
            flash_set('error', 'Please select a Pass or Fail decision.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if ($score !== '' && (!is_numeric($score) || (float) $score < 0 || (float) $score > 100)) {
            flash_set('error', 'Score must be a number between 0 and 100.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        $score = $score !== '' ? round((float) $score, 2) : null;

        $stmt = $pdo->prepare(
            "SELECT a.application_id, a.audition_call_id, a.status, a.current_stage, a.audition_video_revision, c.status AS call_status,
                    ai.application_id IS NOT NULL AS has_intelligence, ai.video_findings, ai.video_duration_seconds,
                    EXISTS(SELECT 1 FROM application_talent_declarations d JOIN talent_categories tc ON tc.category_id=d.category_id WHERE d.application_id=a.application_id AND LOWER(tc.name) LIKE '%dance%') AS is_dance_application
             FROM applications a
             JOIN application_types t ON t.type_id = a.type_id
             LEFT JOIN audition_calls c ON c.audition_call_id = a.audition_call_id
             LEFT JOIN audition_intelligence_assessments ai ON ai.application_id = a.application_id
             WHERE a.application_id = :aid AND t.code = 'audition_recruitment'"
        );
        $stmt->execute(['aid' => $applicationId]);
        $auditionApplication = $stmt->fetch();
        if (!$auditionApplication) {
            flash_set('error', 'That application is not an Audition/Recruitment application.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if ($videoRevision !== (int) $auditionApplication['audition_video_revision']) {
            flash_set('error', 'A replacement video was submitted. Open the current audition review before scoring.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        $findings = json_decode($auditionApplication['video_findings'] ?? '', true) ?: [];
        $musicReview = !empty($findings['discipline']) && $findings['discipline'] !== 'Dance';
        $rubricScores = null;
        $suggestions = null;
        if ((int) $auditionApplication['has_intelligence'] === 1 && ($musicReview || (int) $auditionApplication['is_dance_application'] === 1)) {
            $rubricScores = [];
            foreach (array_keys(AuditionIntelligenceService::performanceRubric($musicReview)) as $criterion) {
                $value = $request->input('rubric_'.$criterion);
                if ($value === null || $value === '' || !is_numeric($value) || (float) $value < 0 || (float) $value > 20) {
                    flash_set('error', 'Complete every performance rubric criterion using a score from 0 to 20.');
                    return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
                }
                $rubricScores[$criterion] = round((float) $value, 2);
            }
            $score = round(array_sum($rubricScores), 2);
            $suggestions = array_intersect_key(AuditionIntelligenceService::supportedRubricSuggestions(
                $findings, $auditionApplication['video_duration_seconds']
            ), $rubricScores);
            $pendingReview = $request->input('pending_video_review');
            if ($suggestions && is_string($pendingReview) && $pendingReview !== '') {
                try {
                    $openedWhilePending = \Illuminate\Support\Facades\Crypt::decryptString($pendingReview)
                        === "audition-video:{$applicationId}:{$trainer['user_id']}:{$videoRevision}";
                } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                    $openedWhilePending = false;
                }
                if ($openedWhilePending) {
                    $suggestions = [];
                }
            }
            $adjusted = array_filter($suggestions, fn ($value, $key) => $value !== $rubricScores[$key], ARRAY_FILTER_USE_BOTH);
            if ($adjusted && $remarks === '') {
                flash_set('error', 'Briefly explain the changed AI scores in Evaluator notes.');
                return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
            }
            if ($intelligenceReview !== 'Needs Better Evidence') {
                $intelligenceReview = $adjusted ? 'AI suggestions adjusted' : ($suggestions ? 'AI suggestions accepted' : 'Scored by trainer');
            }
        } elseif ((int) $auditionApplication['has_intelligence'] === 1
            && !in_array($intelligenceReview, ['Confirmed', 'Partially Confirmed', 'Disagreed', 'Needs Better Evidence'], true)) {
            flash_set('error', 'Please record how the uploaded evidence compares with your human evaluation.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if (in_array($intelligenceReview, ['Disagreed', 'Needs Better Evidence'], true) && $remarks === '') {
            flash_set('error', 'Add a short remark when disagreeing with the advisory analysis or requesting better evidence.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if ($lockReason = audition_rating_lock_reason($auditionApplication)) {
            flash_set('error', $lockReason);
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }
        if ($auditionApplication['audition_call_id'] !== null) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM audition_call_evaluators e JOIN audition_calls c ON c.audition_call_id=e.audition_call_id
                 WHERE e.audition_call_id=:call AND e.trainer_id=:trainer AND c.status="Published"'
            );
            $stmt->execute(['call' => $auditionApplication['audition_call_id'], 'trainer' => $trainer['user_id']]);
            if (!(int) $stmt->fetchColumn()) {
                flash_set('error', 'You are not an assigned evaluator for this published audition call.');
                return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
            }
        }

        $rating = [
            'aid' => $applicationId,
            'tid' => $trainer['user_id'],
            'video_revision' => $videoRevision,
            'score' => $score,
            'rubric_scores' => $rubricScores ? json_encode($rubricScores, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'suggestions' => $suggestions === null ? null : json_encode((object) $suggestions),
            'decision' => $decision,
            'remarks' => $remarks !== '' ? $remarks : null,
            'intelligence_review' => $intelligenceReview !== '' ? $intelligenceReview : null,
            'intelligence_reviewed_at' => $intelligenceReview !== '' ? date('Y-m-d H:i:s') : null,
        ];
        $saved = $connection->transaction(function () use ($pdo, $connection, $auditionApplication, $applicationId, $videoRevision, $rating) {
            $current = $connection->table('applications')->where('application_id', $applicationId)->lockForUpdate()->first();
            if (!$current || (int) $current->audition_video_revision !== $videoRevision
                || $current->status !== $auditionApplication['status']
                || (int) $current->current_stage !== (int) $auditionApplication['current_stage']) {
                return false;
            }
            if ($connection->table('users')->where('user_id', $current->user_id)->lockForUpdate()->first(['graduation_archived_at'])->graduation_archived_at !== null) {
                return false;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO audition_ratings (application_id, trainer_id, video_revision, score, rubric_scores, ai_suggestions_at_review, decision, remarks, intelligence_review, intelligence_reviewed_at)
                 VALUES (:aid, :tid, :video_revision, :score, :rubric_scores, :suggestions, :decision, :remarks, :intelligence_review, :intelligence_reviewed_at)
                 ON DUPLICATE KEY UPDATE score = VALUES(score), rubric_scores = VALUES(rubric_scores), ai_suggestions_at_review = VALUES(ai_suggestions_at_review), decision = VALUES(decision), remarks = VALUES(remarks), intelligence_review = VALUES(intelligence_review), intelligence_reviewed_at = VALUES(intelligence_reviewed_at), rated_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute($rating);
            return true;
        });
        if (!$saved) {
            flash_set('error', 'This application has changed. Reopen the current audition review before scoring.');
            return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
        }

        flash_set('success', 'Trainer evaluation saved. Your rating is now ready for OCA decision review.');
        return redirect()->route('trainer.dashboard', ['tab' => 'auditions']);
    }
}
