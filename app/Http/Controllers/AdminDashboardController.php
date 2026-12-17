<?php

namespace App\Http\Controllers;

use App\Services\AuditionIntelligenceService;
use App\Services\AuditionOnboarding;
use App\Services\AuditionVideoNotifications;
use App\Services\BantogPracticeRoster;
use App\Services\LocalDocumentScreeningService;
use App\Services\StipendBudget;
use App\Support\StudentSrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Port of admin_dashboard.php — queries and pre-computes everything up front
 * (eligibility checks, trainer levels, RPAG placement, PATHFit matrix,
 * faculty escalation, QEO KPIs), which the Blade view embeds as JS globals.
 * Route middleware `role:admin` replaces require_role().
 */
class AdminDashboardController extends Controller
{
    /** Paginated directory endpoint for large application datasets. */
    public function applicationDirectory(Request $request)
    {
        $pdo = getDB();
        $query = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(10, min(100, (int) $request->query('per_page', 25)));

        if (mb_strlen($query) > 100) {
            return response()->json(['error' => 'Search text must be 100 characters or fewer.'], 422);
        }
        if ($status !== '' && !in_array($status, ['Pending', 'Under Review', 'Evaluation', 'Incomplete', 'Approved', 'Rejected'], true)) {
            return response()->json(['error' => 'Invalid application status filter.'], 422);
        }

        $where = ['u.graduation_archived_at IS NULL', "a.status <> 'Archived'"];
        $params = [];
        if ($query !== '') {
            $where[] = "(a.application_code LIKE :q1 OR u.id_number LIKE :q2 OR CONCAT(u.first_name,' ',u.last_name) LIKE :q3 OR t.name LIKE :q4)";
            foreach (range(1, 4) as $index) $params['q' . $index] = '%' . $query . '%';
        }
        if ($status !== '') {
            $where[] = 'a.status=:status';
            $params['status'] = $status;
        }
        if ($type !== '') {
            $where[] = 't.code=:type';
            $params['type'] = $type;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $fromSql = ' FROM applications a JOIN users u ON u.user_id=a.user_id JOIN application_types t ON t.type_id=a.type_id';

        $countStmt = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("SELECT a.application_id,a.application_code,a.status,a.current_stage,a.submitted_at,u.id_number,CONCAT(u.first_name,' ',u.last_name) student,u.course,t.code type_code,t.name type_name" . $fromSql . $whereSql . ' ORDER BY a.submitted_at DESC,a.application_id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return response()->json([
            'data' => $stmt->fetchAll(),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'last_page' => $lastPage],
        ]);
    }

    public function auditionVideoStatus(int $application)
    {
        $row = DB::table('applications as a')
            ->join('users as u', 'u.user_id', '=', 'a.user_id')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->join('audition_intelligence_assessments as i', 'i.application_id', '=', 'a.application_id')
            ->leftJoin('performer_profiles as p', 'p.user_id', '=', 'a.user_id')
            ->where('a.application_id', $application)->where('t.code', 'audition_recruitment')
            ->where('a.status', '<>', 'Archived')->whereNull('u.graduation_archived_at')
            ->first(['a.application_code', 'a.user_id', 'a.audition_video_revision',
                'i.video_status', 'i.video_duration_seconds', 'i.video_findings', 'p.photo_path']);
        abort_unless($row, 404);

        $assessment = (array) $row;
        $assessment['video_findings'] = json_decode($row->video_findings ?? '', true);
        $revision = (int) $row->audition_video_revision;
        $review = AuditionIntelligenceService::ocaVideoReview(
            $assessment, $row->application_code, (int) $row->user_id, $revision, $row->photo_path
        );

        return response()->json([
            'revision' => $revision,
            'intelligence' => $review,
            'panelCompletion' => ($review['videoFindings']['aiScoringStatus'] ?? null) === 'Scored'
                ? audition_evaluation_completion(getDB(), $application) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $section = $request->query('section');
        $budgetYear = StipendBudget::reportYear($request->integer('budget_year', (int) ($request->route('budgetYear') ?? today()->year)));
        $budgetYearPath = $budgetYear === today()->year ? [] : ['budgetYear' => $budgetYear];

        if ($request->routeIs('admin.dashboard')) {
            if ($section === 'events') {
                return redirect()->route('admin.events.index');
            }
            if ($section === 'finance' || ($section === null && $request->query->has('budget_year'))) {
                return redirect()->route('admin.stipends.index', array_merge($request->except(['section', 'budget_year', 'budgetYear']), $budgetYearPath));
            }
            if ($section === 'kpi') {
                return redirect()->route('admin.qeo.index', $request->except(['section', 'budget_year']));
            }
        }

        if ($request->routeIs('admin.stipends.*') && $request->query->has('budget_year')) {
            return redirect()->route($request->route()->getName(), array_merge($request->except(['section', 'budget_year', 'budgetYear']), $budgetYearPath));
        }

        $initialSection = match (true) {
            $request->routeIs('admin.events.index') => 'events',
            $request->routeIs('admin.stipends.*') => 'finance',
            $request->routeIs('admin.qeo.index') => 'kpi',
            default => null,
        };
        $openStipendHistory = $request->routeIs('admin.stipends.transactions');

        $focus = $request->query('focus');
        if ($request->query('section') === 'audition-calls' && is_string($focus)) {
            if (preg_match('/^onboarding-(\d+)$/D', $focus, $legacy)) {
                return redirect(AuditionOnboarding::reviewUrl((int) $legacy[1]));
            }
            if ($focus === 'audition-onboarding') {
                return redirect()->route('admin.dashboard', ['section' => 'talent']);
            }
        }
        $onboardingId = $request->query('section') === 'talent' ? $request->integer('onboarding') : 0;
        $selectedOnboarding = $onboardingId > 0 && !$request->boolean('practice_onboarding')
            ? AuditionOnboarding::adminRecord($onboardingId)
            : null;
        $confirmedOnboarding = AuditionOnboarding::adminRecords()->whereNotNull('o.confirmed_at')
            ->reorder('o.confirmed_at', 'desc')->orderByDesc('a.application_id')
            ->simplePaginate(12, ['*'], 'onboarding_page')
            ->appends(['section' => 'talent', 'focus' => 'rpag-onboarding-history']);
        $queue = AuditionOnboarding::partitionQueue(AuditionOnboarding::pendingQueue());
        $viewData = $this->dashboardData() + $queue + compact(
            'selectedOnboarding', 'confirmedOnboarding', 'onboardingId', 'initialSection', 'budgetYear', 'budgetYearPath', 'openStipendHistory',
        );
        $archiveSection = $request->query('section') === 'student-archive';
        if ($archiveSection) {
            $viewData += $this->studentArchiveData($request);
        }

        return $archiveSection
            ? response()->view('pages.admin_dashboard', $viewData)->header('Cache-Control', 'no-store, private')
            : view('pages.admin_dashboard', $viewData);
    }

    public function archivePane(Request $request)
    {
        $content = view('partials.admin_student_archive', $this->studentArchiveData($request))
            ->fragment('student-archive-content');

        return response($content)->header('Cache-Control', 'no-store, private');
    }

    private function studentArchiveData(Request $request): array
    {
        $input = $request->query('sr_code');
        $srCode = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $srCodeYear = now()->year;
        // Use the existing account and history without assigning graduation to a demo.
        $retiredDemos = DB::table('users')->select('user_id')
            ->where('role', 'student')->where('status', 'inactive')->whereNull('graduation_archived_at')
            ->whereIn('id_number', StudentSrCode::archivedDemoIds());
        $students = DB::table('users as u')->where('u.role', 'student')
            ->leftJoinSub($retiredDemos, 'demo', 'demo.user_id', '=', 'u.user_id')
            ->select('u.user_id', 'u.id_number', 'u.first_name', 'u.last_name', 'u.course',
                'u.graduation_archived_at', 'u.status', 'demo.user_id as demo_archive_id');
        $archiveStudent = $srCode !== '' && mb_strlen($srCode) <= 20
            ? (clone $students)->where('u.id_number', $srCode)
                ->leftJoin('users as officer', 'officer.user_id', '=', 'u.graduation_archived_by')
                ->selectRaw("CONCAT_WS(' ', officer.first_name, officer.last_name) as archived_by")->first()
            : null;
        $srCodeExpiry = StudentSrCode::expiryYear($archiveStudent?->id_number);
        $archiveFilter = match ($request->query('archive_filter')) {
            'expired' => 'expired',
            'inactive' => 'inactive',
            'archived' => 'archived',
            default => ($archiveStudent?->graduation_archived_at || $archiveStudent?->demo_archive_id) ? 'archived' : 'expired',
        };
        if ($archiveFilter === 'archived') {
            $students->where(fn ($query) => $query->whereNotNull('u.graduation_archived_at')->orWhereNotNull('demo.user_id'))
                ->orderByDesc('u.graduation_archived_at');
        } elseif ($archiveFilter === 'inactive') {
            $students->where('u.status', 'inactive')->whereNull('u.graduation_archived_at')
                ->whereNull('demo.user_id')->orderBy('u.last_name');
        } else {
            $students->where('u.status', 'inactive')->whereNull('u.graduation_archived_at')
                ->whereRaw('u.id_number REGEXP ?', ['^'.StudentSrCode::PATTERN.'$'])
                ->whereRaw('CAST(LEFT(u.id_number, 2) AS UNSIGNED) <= ?', [
                    $srCodeYear - StudentSrCode::CENTURY - StudentSrCode::VALID_YEARS,
                ])->orderBy('u.id_number');
        }
        $archiveDirectory = $students->orderByDesc('u.user_id')->simplePaginate(15, ['*'], 'archive_page')
            ->withPath(route('admin.dashboard', [], false))
            ->appends(['section' => 'student-archive', 'sr_code' => $srCode, 'archive_filter' => $archiveFilter]);
        $archiveRecords = [];

        if ($archiveStudent) {
            $connection = DB::connection();
            $studentId = $archiveStudent->user_id;
            $archiveRecords = [
                'training' => \App\Services\TrainingAttendance::history($studentId),
                'assessments' => $connection->table('audition_intelligence_assessments as i')
                    ->join('applications as a', 'a.application_id', '=', 'i.application_id')
                    ->where('a.user_id', $studentId)->whereNotNull('i.video_findings')
                    ->latest('i.analyzed_at')->get(['a.application_code', 'i.video_findings', 'i.video_duration_seconds', 'i.analyzed_at'])
                    ->map(function ($item) {
                        $f = json_decode($item->video_findings, true);
                        $scores = \App\Services\AuditionIntelligenceService::supportedRubricSuggestions(is_array($f) ? $f : [], $item->video_duration_seconds);
                        $item->total = count($scores) === 5 ? round(array_sum($scores), 2) : null;
                        unset($item->video_findings);
                        return $item;
                    }),
                'evaluations' => $connection->table('audition_ratings as r')
                    ->join('applications as a', 'a.application_id', '=', 'r.application_id')
                    ->where('a.user_id', $studentId)->latest('r.rated_at')
                    ->get(['a.application_code', 'r.video_revision', 'r.score', 'r.decision', 'r.rated_at']),
                'payments' => $connection->table('stipend_disbursements as d')
                    ->join('applications as a', 'a.application_id', '=', 'd.application_id')->where('a.user_id', $studentId)
                    ->latest('d.payment_date')->get(['a.application_code', 'd.status', 'd.payment_reference',
                        'd.payment_date', 'd.verified_hours', 'd.computed_amount']),
                'actions' => \Illuminate\Support\Facades\Schema::hasTable('student_archive_actions')
                    ? $connection->table('student_archive_actions as h')->where('h.user_id', $studentId)
                        ->leftJoin('users as o', 'o.user_id', '=', 'h.officer_id')->latest('h.id')
                        ->get(['h.action', 'h.recorded_at', 'o.first_name', 'o.last_name'])
                    : collect(),
                'applications' => $connection->table('applications as a')->where('a.user_id', $studentId)
                    ->join('application_types as t', 't.type_id', '=', 'a.type_id')
                    ->leftJoin('application_decision_records as d', 'd.application_id', '=', 'a.application_id')
                    ->latest('a.submitted_at')->get(['a.application_id', 'a.application_code', 'a.status', 'a.submitted_at', 't.name', 'd.reference_number']),
                'documents' => $connection->table('application_documents as doc')->join('applications as a', 'a.application_id', '=', 'doc.application_id')
                    ->where('a.user_id', $studentId)->orderBy('doc.uploaded_at')
                    ->get(['doc.application_id', 'doc.document_id', 'doc.document_type', 'doc.file_name', 'doc.superseded_at'])->groupBy('application_id'),
                'membership' => $connection->table('performer_profiles')->where('user_id', $studentId)
                    ->first(['troupe_name', 'membership_certificate_reference', 'membership_verified_at']),
                'attendance' => $connection->table('event_attendance as a')->join('events as e', 'e.event_id', '=', 'a.event_id')
                    ->where('a.user_id', $studentId)->latest('e.event_date')->get(['e.title', 'e.event_date', 'a.status']),
                'benefits' => $connection->table('benefit_records')->where('user_id', $studentId)->latest('granted_at')
                    ->get(['benefit_id', 'benefit_type', 'status', 'granted_at', 'completion_file_path']),
                'grades' => $connection->table('academic_monitoring_reports')->where('user_id', $studentId)->latest('submitted_at')
                    ->get(['report_id', 'term', 'academic_year', 'verification_status', 'grade_document_path']),
            ];
        }

        return compact('srCode', 'srCodeYear', 'srCodeExpiry', 'archiveDirectory', 'archiveFilter', 'archiveStudent', 'archiveRecords');
    }

    public function attention()
    {
        $data = $this->dashboardData();
        return response()->json($data['attentionSnapshot'])->header('Cache-Control', 'no-store, private');
    }

    private function dashboardData(): array
    {
        $admin = current_user();
        $pdo = getDB();
        $programInterests = \App\Services\CulturalPrograms::adminInterests();
        $culturalPrograms = \App\Services\CulturalPrograms::available();

        $stmt = $pdo->query(
            "SELECT a.*, t.name AS type_name, t.code AS type_code, u.first_name, u.last_name, u.id_number, u.course,
                    CONCAT(rv.first_name, ' ', rv.last_name) AS reviewer_name,
                    c.call_code AS audition_call_code, c.title AS audition_call_title, c.rpag_group AS audition_call_group,
                    c.audition_at AS audition_call_schedule, c.venue AS audition_call_venue,
                    c.evaluation_completion_rule AS audition_completion_rule,
                    c.minimum_evaluator_count AS audition_minimum_evaluator_count,
                    (SELECT COUNT(*) FROM audition_call_evaluators ace WHERE ace.audition_call_id = a.audition_call_id) AS audition_evaluator_count,
                    (SELECT COUNT(*)
                     FROM audition_call_evaluators ace
                     WHERE ace.audition_call_id = a.audition_call_id
                       AND c.audition_at IS NOT NULL
                       AND NOT EXISTS (
                           SELECT 1
                           FROM audition_call_evaluators other_assignment
                           JOIN audition_calls other_call ON other_call.audition_call_id = other_assignment.audition_call_id
                           WHERE other_assignment.trainer_id = ace.trainer_id
                             AND other_assignment.audition_call_id <> a.audition_call_id
                             AND other_call.status NOT IN ('Closed', 'Rejected')
                             AND other_call.audition_at = c.audition_at
                       )) AS audition_available_evaluator_count
             FROM applications a
             JOIN application_types t ON t.type_id = a.type_id
             JOIN users u ON u.user_id = a.user_id
             LEFT JOIN users rv ON rv.user_id = a.reviewed_by
             LEFT JOIN audition_calls c ON c.audition_call_id = a.audition_call_id
             WHERE u.graduation_archived_at IS NULL AND a.status <> 'Archived'
             ORDER BY a.submitted_at DESC"
        );
        $applications = $stmt->fetchAll();

        $documentsByApp = [];
        $benefitByApp = [];
        $auditionRatingsByApp = [];
        $auditionIntelligenceByApp = [];
        $talentDeclarationsByApp = [];
        $endorsementsByApp = [];
        $historyByApp = [];
        $decisionRecordByApp = [];
        $panelCompletionByApp = [];
        if ($applications) {
            $ids = array_column($applications, 'application_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $stmt = $pdo->prepare("SELECT ad.*, ds.verdict AS screening_verdict, ds.risk_score AS screening_risk_score, ds.signals AS screening_signals, ds.engine AS screening_engine, ds.screened_at FROM application_documents ad LEFT JOIN document_screenings ds ON ds.document_id=ad.document_id WHERE ad.application_id IN ($placeholders) AND ad.superseded_at IS NULL ORDER BY ad.uploaded_at");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $doc) {
                $screenable = LocalDocumentScreeningService::supports($doc);
                $documentsByApp[$doc['application_id']][] = [
                    'document_id' => (int) $doc['document_id'], 'file_name' => $doc['file_name'], 'file_path' => $doc['file_path'], 'document_type' => $doc['document_type'],
                    'screenable' => $screenable,
                    'screening' => $screenable && $doc['screening_verdict'] ? ['verdict' => $doc['screening_verdict'], 'riskScore' => (int) $doc['screening_risk_score'], 'signals' => json_decode($doc['screening_signals'] ?: '[]', true) ?: [], 'engine' => $doc['screening_engine'], 'screenedAt' => $doc['screened_at']] : null,
                ];
            }

            $stmt = $pdo->prepare("SELECT * FROM benefit_records WHERE application_id IN ($placeholders)");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $b) {
                $benefitByApp[$b['application_id']] = $b;
            }

            $stmt = $pdo->prepare(
                "SELECT r.*, CONCAT(u.first_name, ' ', u.last_name) AS trainer_name
                 FROM audition_ratings r JOIN users u ON u.user_id = r.trainer_id
                 JOIN applications a ON a.application_id = r.application_id AND a.audition_video_revision = r.video_revision
                 WHERE r.application_id IN ($placeholders) ORDER BY r.rated_at"
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $rating) {
                $auditionRatingsByApp[$rating['application_id']][] = $rating;
            }

            $stmt = $pdo->prepare("SELECT d.*,tc.name AS category_name FROM application_talent_declarations d JOIN talent_categories tc ON tc.category_id=d.category_id WHERE d.application_id IN ($placeholders) ORDER BY d.application_id,d.is_primary DESC,tc.name");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $declaration) {
                $talentDeclarationsByApp[$declaration['application_id']][] = $declaration;
            }

            $stmt = $pdo->prepare("SELECT * FROM audition_intelligence_assessments WHERE application_id IN ($placeholders)");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $assessment) {
                foreach (['resume_findings','presentation_findings','video_findings'] as $field) {
                    $assessment[$field] = json_decode($assessment[$field] ?: 'null', true);
                }
                $auditionIntelligenceByApp[$assessment['application_id']] = $assessment;
            }

            $stmt = $pdo->prepare(
                "SELECT e.*, CONCAT(u.first_name, ' ', u.last_name) AS trainer_name
                 FROM application_endorsements e
                 JOIN users u ON u.user_id = e.trainer_user_id
                 WHERE e.application_id IN ($placeholders)
                 ORDER BY e.endorsed_at"
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $endorsement) {
                $endorsementsByApp[$endorsement['application_id']][] = $endorsement;
            }

            $stmt = $pdo->prepare("SELECT h.*, CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name FROM application_status_history h LEFT JOIN users u ON u.user_id=h.changed_by WHERE h.application_id IN ($placeholders) ORDER BY h.changed_at, h.history_id");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $history) {
                $historyByApp[$history['application_id']][] = $history;
            }

            $stmt = $pdo->prepare('SELECT * FROM application_decision_records WHERE application_id IN (' . $placeholders . ')');
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $decisionRecord) {
                $decisionRecordByApp[$decisionRecord['application_id']] = $decisionRecord;
            }

            foreach ($applications as $application) {
                if ($application['type_code'] === 'audition_recruitment') {
                    $panelCompletionByApp[$application['application_id']] = audition_evaluation_completion($pdo, (int) $application['application_id']);
                }
            }
        }

        // Performer profiles keyed by user_id, with a talent count — feeds the
        // Eligibility Inference Checker (app/Support/eligibility_engine.php).
        $profilesByUser = [];
        $stmt = $pdo->query(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM performer_talents pt
                     WHERE pt.profile_id = p.profile_id) AS talent_count,
                    (SELECT COUNT(*) FROM rpag_participation_records rpr
                     WHERE rpr.profile_id = p.profile_id
                       AND rpr.verification_status = 'Verified') AS verified_participation_count,
                    (SELECT amr.has_failing_grade FROM academic_monitoring_reports amr
                     WHERE amr.user_id = p.user_id
                       AND amr.verification_status = 'Verified'
                     ORDER BY amr.submitted_at DESC, amr.report_id DESC LIMIT 1) AS verified_has_failing_grade
             FROM performer_profiles p"
        );
        foreach ($stmt->fetchAll() as $p) {
            $profilesByUser[(int) $p['user_id']] = $p;
        }

        // Applications with a real digital trainer endorsement on file (application_endorsements)
        // — these satisfy the "Trainer's Endorsement / Recommendation Letter" requirement exactly
        // like an uploaded endorsement letter would, so the eligibility checker below doesn't flag
        // a genuinely-endorsed application as missing that document.
        $endorsedAppIds = array_flip($pdo->query('SELECT DISTINCT application_id FROM application_endorsements')->fetchAll(\PDO::FETCH_COLUMN));

        $eligibilityByApp = [];
        $reviewAssistantByApp = [];
        $externalFollowUpByApp = [];
        foreach ($applications as $a) {
            $applicationDocuments = $documentsByApp[$a['application_id']] ?? [];
            $availableDocuments = array_filter($applicationDocuments, function ($document) {
                return resolve_artemis_document_path($document['file_path']) !== null;
            });
            $docTypes = array_column($availableDocuments, 'document_type');
            if ($a['type_code'] === 'external_invitation') {
                $followUpLabels = array_map(fn ($key) => ARTEMIS_DOCUMENT_CATALOG[$key], ARTEMIS_EXTERNAL_INVITATION_FOLLOW_UP_KEYS);
                $externalFollowUpByApp[$a['application_id']] = array_values(array_diff($followUpLabels, $docTypes));
            }
            if (isset($endorsedAppIds[$a['application_id']])) {
                $docTypes[] = ARTEMIS_DOCUMENT_CATALOG['endorsement'];
            }
            $profile = $profilesByUser[(int) $a['user_id']] ?? null;
            $eligibility = evaluate_application_eligibility($a['type_code'], $profile, $docTypes);
            $eligibilityByApp[$a['application_id']] = $eligibility;
            $reviewAssistantByApp[$a['application_id']] = build_application_review_assistant(
                $a['type_code'],
                (int) $a['current_stage'],
                $a['status'],
                $eligibility,
                $availableDocuments,
                $auditionRatingsByApp[$a['application_id']] ?? [],
                [
                    'auditionCallLinked' => !empty($a['audition_call_id']),
                    'assignedEvaluatorCount' => (int) ($a['audition_available_evaluator_count'] ?? 0),
                    'automaticScore' => $panelCompletionByApp[$a['application_id']]['automaticScore'] ?? null,
                ]
            );
        }
        $decisionValidationSamples = [];
        foreach ($applications as $a) {
            if (!in_array($a['status'], ['Approved', 'Rejected'], true)) continue;
            $decisionValidationSamples[] = [
                'systemVerdict' => $eligibilityByApp[$a['application_id']]['verdict'] ?? 'Needs Verification',
                'humanDecision' => $a['status'],
            ];
        }
        $decisionValidation = summarize_decision_validation($decisionValidationSamples);

        // Administrative optimization signals derived from the audit timestamps
        // already stored by ARTEMIS. The targets are explicitly internal service
        // goals (not policy deadlines) and never change an application's status.
        $applicationServiceTargets = [
            'Pending' => max(1, min(90, (int) get_setting($pdo, 'application_sla_pending_days', '2'))),
            'Under Review' => max(1, min(90, (int) get_setting($pdo, 'application_sla_under_review_days', '3'))),
            'Evaluation' => max(1, min(90, (int) get_setting($pdo, 'application_sla_evaluation_days', '5'))),
        ];
        $workflowByApp = [];
        $workflowInsights = [];
        foreach ($applications as $a) {
            $insight = application_workflow_insight($a, $historyByApp[$a['application_id']] ?? [], null, $applicationServiceTargets);
            $insight['applicationCode'] = $a['application_code'];
            $insight['applicantName'] = $a['first_name'] . ' ' . $a['last_name'];
            $insight['typeName'] = $a['type_name'];
            $insight['status'] = $a['status'];
            $workflowByApp[$a['application_id']] = $insight;
            $workflowInsights[] = $insight;
        }
        $workflowOptimization = summarize_workflow_optimization($workflowInsights);

        // Trainer Level Equivalency Engine data (Art. VI Sec. 17).
        $trainerEvaluations = $pdo->query('SELECT * FROM trainer_evaluations ORDER BY created_at DESC')->fetchAll();
        $talentCategoriesList = $pdo->query('SELECT category_id, name FROM talent_categories ORDER BY name')->fetchAll();

        // Honoraria for one-off Resource Persons, Facilitators, and Judges (Art. VI Sec. 18).
        $activityHonoraria = $pdo->query('SELECT * FROM activity_honoraria ORDER BY activity_date DESC')->fetchAll();

        // BANTOG Evaluator Panel (Art. VIII Sec. 24).
        $bantogEvaluators = $pdo->query('SELECT * FROM bantog_evaluators ORDER BY academic_year DESC, evaluator_id')->fetchAll();

        // Collaboration with Culture and Arts Agencies and Organizations (Art. XIII).
        $partnerOrganizations = $pdo->query('SELECT * FROM partner_organizations ORDER BY updated_at DESC')->fetchAll();

        // Equipment & Materials Inventory / Procurement (Art. VII; Property Custodian duties, Art. III Sec. 6.C).
        $equipmentItems = $pdo->query(
            'SELECT e.*,
                ((e.source_request_id IS NOT NULL)
                 OR EXISTS(SELECT 1 FROM equipment_maintenance_records m WHERE m.equipment_id=e.equipment_id)
                 OR EXISTS(SELECT 1 FROM equipment_loans l WHERE l.equipment_id=e.equipment_id)
                 OR EXISTS(SELECT 1 FROM resource_share_requests s WHERE s.equipment_id=e.equipment_id)
                 OR EXISTS(SELECT 1 FROM equipment_loss_reports r WHERE r.equipment_id=e.equipment_id)) has_history
             FROM equipment_items e ORDER BY e.updated_at DESC'
        )->fetchAll();
        $procurementRequests = $pdo->query('SELECT * FROM procurement_requests ORDER BY updated_at DESC')->fetchAll();
        $equipmentConditionCounts = summarize_equipment_conditions($equipmentItems);
        $equipmentLoans = $pdo->query(
            "SELECT l.*, e.item_name, e.property_number,
                    CONCAT_WS(' ', issuer.first_name, issuer.last_name) released_by_name,
                    CONCAT_WS(' ', receiver.first_name, receiver.last_name) received_by_name
             FROM equipment_loans l JOIN equipment_items e ON e.equipment_id=l.equipment_id
             LEFT JOIN users issuer ON issuer.user_id=l.released_by
             LEFT JOIN users receiver ON receiver.user_id=l.received_by
             ORDER BY l.returned_at IS NOT NULL, l.loan_id DESC"
        )->fetchAll();
        $equipmentMaintenanceRecords = $pdo->query(
            'SELECT m.*, e.item_name, CONCAT(u.first_name," ",u.last_name) recorded_by_name
             FROM equipment_maintenance_records m JOIN equipment_items e ON e.equipment_id=m.equipment_id
             LEFT JOIN users u ON u.user_id=m.recorded_by
             ORDER BY m.maintenance_date DESC, m.maintenance_id DESC LIMIT 50'
        )->fetchAll();

        // Phase 2: cross-campus resource sharing + RLSDDP loss/damage reports (Art. VII Sec. 20-C), both need the item name for display.
        $resourceShareRequests = $pdo->query(
            "SELECT s.*, e.item_name FROM resource_share_requests s JOIN equipment_items e ON e.equipment_id = s.equipment_id ORDER BY s.updated_at DESC"
        )->fetchAll();
        $equipmentLossReports = $pdo->query(
            "SELECT r.*, e.item_name FROM equipment_loss_reports r JOIN equipment_items e ON e.equipment_id = r.equipment_id ORDER BY r.updated_at DESC"
        )->fetchAll();
        $resourceOperations = summarize_resource_operations(
            $equipmentItems,
            $resourceShareRequests,
            $equipmentLossReports,
            $procurementRequests,
            null,
            $equipmentMaintenanceRecords
        );

        // Admission Appeals for prospective students (Art. IV Sec. 11).
        $admissionAppeals = $pdo->query(
            "SELECT aa.*, CONCAT_WS(' ', screener.first_name, screener.last_name) AS oca_screened_by_name
             FROM admission_appeals aa
             LEFT JOIN users screener ON screener.user_id = aa.oca_screened_by
             ORDER BY aa.submitted_at DESC"
        )->fetchAll();
        $appealHistoryByAppeal = [];
        foreach ($pdo->query(
            'SELECT * FROM admission_appeal_history ORDER BY changed_at, history_id'
        )->fetchAll() as $history) {
            $appealHistoryByAppeal[$history['appeal_id']][] = $history;
        }

        // The appeal card is rendered client-side, so the shared PHP tracker is
        // pre-rendered once per stage and handed to JS as a lookup rather than
        // reimplemented there — one component, one set of markup.
        $appealTrackerHtml = [];
        foreach (range(1, count(ARTEMIS_APPEAL_CHAIN) + 1) as $stage) {
            $appealTrackerHtml[$stage] = admin_progress_tracker_html($stage, 'appeal_admission');
        }

        // Academic Support: students on probation + active mentorships (Art. V Sec. 15).
        $probationStudents = $pdo->query(
            "SELECT p.user_id, p.probation_reason, p.probation_started_at, u.first_name, u.last_name, u.id_number, u.course
             FROM performer_profiles p JOIN users u ON u.user_id = p.user_id
             WHERE p.probation_status = 'Probation' AND u.graduation_archived_at IS NULL ORDER BY p.probation_started_at DESC"
        )->fetchAll();
        $activeMentorships = $pdo->query(
            "SELECT m.*, u.first_name, u.last_name, u.id_number, p.probation_status
             FROM student_mentorships m JOIN users u ON u.user_id = m.student_user_id
             LEFT JOIN performer_profiles p ON p.user_id = m.student_user_id
             WHERE m.status = 'Active' AND u.graduation_archived_at IS NULL ORDER BY m.assigned_at DESC"
        )->fetchAll();
        $studentRoster = $pdo->query("SELECT user_id, first_name, last_name, id_number, course FROM users WHERE role = 'student' AND graduation_archived_at IS NULL ORDER BY last_name, first_name")->fetchAll();
        $gradeLedger = DB::table('academic_monitoring_reports as r')
            ->join('users as u', 'u.user_id', '=', 'r.user_id')
            ->leftJoin('users as verifier', 'verifier.user_id', '=', 'r.verified_by')
            ->select('r.*', 'u.first_name', 'u.last_name', 'u.id_number', 'u.course')
            ->selectRaw("CONCAT_WS(' ', verifier.first_name, verifier.last_name) AS verified_by_name")
            ->orderByDesc('r.submitted_at')
            ->orderByDesc('r.report_id');
        $academicMonitoringReports = (clone $gradeLedger)->paginate(8, ['*'], 'grade_page')
            ->through(fn ($report) => (array) $report)
            ->appends(['section' => 'academic', 'focus' => 'academicGradeLedger']);
        $recentGradeNotifications = $academicMonitoringReports->onFirstPage()
            ? array_slice($academicMonitoringReports->items(), 0, 4)
            : $gradeLedger->limit(4)->get()->map(fn ($report) => (array) $report)->all();
        $academicAccommodations = $pdo->query(
            "SELECT a.*, CONCAT(u.first_name,' ',u.last_name) student_name,u.id_number,e.title event_title
             FROM academic_accommodations a JOIN users u ON u.user_id=a.student_user_id
             LEFT JOIN events e ON e.event_id=a.event_id ORDER BY a.competition_date DESC,a.accommodation_id DESC LIMIT 50"
        )->fetchAll();
        $excuseLetterRequests = $pdo->query(
            "SELECT r.*,e.title event_title,e.event_date,CONCAT(u.first_name,' ',u.last_name) student_name,u.id_number,u.course
             FROM excuse_letter_requests r JOIN events e ON e.event_id=r.event_id JOIN users u ON u.user_id=r.student_user_id
             ORDER BY FIELD(r.status,'Submitted','OCA Review','Returned','Approved','Rejected','Cancelled'),r.created_at DESC"
        )->fetchAll();
        $academicSupportIntegrity = [
            'duplicate_active_students' => (int) $pdo->query(
                "SELECT COUNT(*) FROM (
                    SELECT student_user_id FROM student_mentorships WHERE status = 'Active'
                    GROUP BY student_user_id HAVING COUNT(*) > 1
                 ) duplicates"
            )->fetchColumn(),
            'legacy_mentor_evidence_gaps' => (int) $pdo->query(
                "SELECT COUNT(*) FROM student_mentorships WHERE status = 'Active'
                 AND (oca_transmittal_reference IS NULL OR support_plan IS NULL)"
            )->fetchColumn(),
            'failing_report_status_gaps' => (int) $pdo->query(
                "SELECT COUNT(DISTINCT r.user_id) FROM academic_monitoring_reports r
                 LEFT JOIN performer_profiles p ON p.user_id = r.user_id
                 WHERE r.has_failing_grade = 1 AND r.verification_status = 'Verified'
                   AND COALESCE(p.probation_status, 'None') <> 'Probation'
                   AND p.probation_clearance_reference IS NULL"
            )->fetchColumn(),
        ];

        $pathfitMatrixJs = [];
        foreach (ARTEMIS_PATHFIT_MATRIX as $standard => $rows) {
            $pathfitMatrixJs[] = ['standard' => $standard, 'cultureArts' => $rows['culture_arts']];
        }

        // RPAG member development + discipline fit. Discipline recommendations
        // remain proficiency-based; verified membership, participation, and
        // reviews are assessed separately so the UI never treats tenure as a
        // talent score or invents exact dates from the legacy years_active field.
        $talentsByProfile = [];
        $stmt = $pdo->query(
            "SELECT pt.profile_id, tc.name AS category_name, pt.proficiency_level
             FROM performer_talents pt JOIN talent_categories tc ON tc.category_id = pt.category_id"
        );
        foreach ($stmt->fetchAll() as $row) {
            $talentsByProfile[$row['profile_id']][] = ['category_name' => $row['category_name'], 'proficiency_level' => $row['proficiency_level']];
        }

        $participationByProfile = [];
        $stmt = $pdo->query(
            "SELECT r.*, CONCAT(v.first_name, ' ', v.last_name) AS verified_by_name
             FROM rpag_participation_records r
             LEFT JOIN users v ON v.user_id = r.verified_by
             ORDER BY r.activity_date DESC, r.participation_id DESC"
        );
        foreach ($stmt->fetchAll() as $row) {
            $participationByProfile[(int) $row['profile_id']][] = [
                'id' => (int) $row['participation_id'],
                'activityType' => $row['activity_type'],
                'title' => $row['title'],
                'activityDate' => $row['activity_date'],
                'hours' => $row['hours'] !== null ? (float) $row['hours'] : null,
                'performerRole' => $row['performer_role'],
                'evidenceReference' => $row['evidence_reference'],
                'verificationStatus' => $row['verification_status'],
                'verifiedByName' => $row['verified_by_name'],
                'notes' => $row['notes'],
                'source' => 'RPAG participation ledger',
            ];
        }

        // An admin-finalized Attended record is already real participation
        // evidence. Surface it here instead of asking OCA to encode it again.
        $stmt = $pdo->query(
            "SELECT p.profile_id, ea.attendance_id, e.title, e.event_type, e.event_date
             FROM event_attendance ea
             JOIN events e ON e.event_id = ea.event_id
             JOIN performer_profiles p ON p.user_id = ea.user_id
             WHERE ea.status = 'Attended'
             ORDER BY e.event_date DESC, ea.attendance_id DESC"
        );
        foreach ($stmt->fetchAll() as $row) {
            $participationByProfile[(int) $row['profile_id']][] = [
                'id' => 'event-' . $row['attendance_id'],
                'activityType' => $row['event_type'] ?: 'Event participation',
                'title' => $row['title'],
                'activityDate' => $row['event_date'],
                'hours' => null,
                'performerRole' => null,
                'evidenceReference' => 'Event attendance #' . $row['attendance_id'],
                'verificationStatus' => 'Verified',
                'verifiedByName' => null,
                'notes' => null,
                'source' => 'Event attendance',
            ];
        }
        foreach ($participationByProfile as &$records) {
            usort($records, fn (array $a, array $b) => strcmp($b['activityDate'], $a['activityDate']));
        }
        unset($records);

        $reviewsByProfile = [];
        $stmt = $pdo->query(
            "SELECT r.*, CONCAT(u.first_name, ' ', u.last_name) AS reviewer_name
             FROM rpag_progress_reviews r
             LEFT JOIN users u ON u.user_id = r.reviewed_by
             ORDER BY r.review_date DESC, r.review_id DESC"
        );
        foreach ($stmt->fetchAll() as $row) {
            $reviewsByProfile[(int) $row['profile_id']][] = [
                'id' => (int) $row['review_id'],
                'reviewDate' => $row['review_date'],
                'progressSummary' => $row['progress_summary'],
                'strengths' => $row['strengths'],
                'developmentNeeds' => $row['development_needs'],
                'actionPlan' => $row['action_plan'],
                'nextReviewAt' => $row['next_review_at'],
                'reviewerName' => $row['reviewer_name'],
            ];
        }

        $performersWithPlacement = [];
        $placementByUser = [];
        $stmt = $pdo->query(
            "SELECT p.*, u.first_name, u.last_name, u.id_number, u.course
             FROM performer_profiles p JOIN users u ON u.user_id = p.user_id
             WHERE u.graduation_archived_at IS NULL
             ORDER BY u.last_name, u.first_name"
        );
        foreach ($stmt->fetchAll() as $p) {
            $profileId = (int) $p['profile_id'];
            $talents = $talentsByProfile[$profileId] ?? [];
            $placement = recommend_rpag_placement($talents, $p);
            $participation = $participationByProfile[$profileId] ?? [];
            $reviews = $reviewsByProfile[$profileId] ?? [];
            $verifiedParticipation = array_values(array_filter($participation, fn (array $record) => $record['verificationStatus'] === 'Verified'));
            $recentCutoff = date('Y-m-d', strtotime('-1 year'));
            $recentParticipationCount = count(array_filter($verifiedParticipation, fn (array $record) => $record['activityDate'] >= $recentCutoff));
            $trainingEvidenceCount = count(array_filter($verifiedParticipation, function (array $record) {
                return preg_match('/training|rehearsal|seminar|workshop/i', $record['activityType']) === 1;
            }));
            $performanceEvidenceCount = count(array_filter($verifiedParticipation, function (array $record) {
                return preg_match('/performance|competition|cultural|festival|production/i', $record['activityType']) === 1;
            }));
            $memberStrength = assess_rpag_member_strength($p, $placement, [
                'verifiedParticipationCount' => count($verifiedParticipation),
                'recentParticipationCount' => $recentParticipationCount,
                'trainingEvidenceCount' => $trainingEvidenceCount,
                'performanceEvidenceCount' => $performanceEvidenceCount,
                'lastReviewAt' => $reviews[0]['reviewDate'] ?? null,
            ]);
            $placementByUser[(int) $p['user_id']] = $placement;
            $performersWithPlacement[] = [
                'profileId' => $profileId,
                'userId' => (int) $p['user_id'],
                'name' => $p['first_name'] . ' ' . $p['last_name'],
                'studentId' => $p['id_number'],
                'course' => $p['course'],
                'troupe' => $p['troupe_name'],
                'hasMembershipRecord' => AuditionOnboarding::hasMembershipRecord((object) $p),
                'activeMember' => (bool) $p['active_member'],
                'yearsActive' => $p['years_active'] !== null ? (int) $p['years_active'] : null,
                'membershipStartedAt' => $p['membership_started_at'],
                'activeSemesters' => $p['active_semesters'] !== null ? (int) $p['active_semesters'] : null,
                'certificateReference' => $p['membership_certificate_reference'],
                'membershipVerifiedAt' => $p['membership_verified_at'],
                'memberRole' => $p['member_role'],
                'standingStatus' => (bool) $p['active_member'] ? $p['standing_status'] : 'Inactive',
                'developmentGoal' => $p['development_goal'],
                'nextReviewAt' => $p['next_review_at'],
                'participation' => $participation,
                'reviews' => $reviews,
                'memberStrength' => $memberStrength,
                'placement' => $placement,
            ];
        }
        $classificationPriority = [
            'Core RPAG member' => 4,
            'Established active member' => 3,
            'Developing active member' => 2,
            'Needs membership verification' => 1,
            'Inactive profile' => 0,
        ];
        usort($performersWithPlacement, function (array $a, array $b) use ($classificationPriority) {
            if ($a['activeMember'] !== $b['activeMember']) {
                return $a['activeMember'] ? -1 : 1;
            }
            $strengthOrder = ($classificationPriority[$b['memberStrength']['classification']] ?? 0)
                <=> ($classificationPriority[$a['memberStrength']['classification']] ?? 0);
            if ($strengthOrder !== 0) {
                return $strengthOrder;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        // Faculty Non-Compliance Pattern Flag data (WI-OCA-09).
        $facultyComplaints = $pdo->query('SELECT * FROM faculty_noncompliance_complaints ORDER BY created_at DESC')->fetchAll();
        $complaintColleges = collect($facultyComplaints)->pluck('college')->filter()->unique()->sort()->values();

        // QEO KPI Tracker data (BatStateU-QEO-OCA-03).
        $qeoVerificationAvailable = qeo_evidence_verification_available();
        $qeoKpis = compute_qeo_kpis($pdo, $qeoVerificationAvailable);
        $qeoLedger = DB::table('qeo_measurements as q')
            ->leftJoin('users as recorder', 'recorder.user_id', '=', 'q.recorded_by')
            ->select('q.*')
            ->selectRaw("CONCAT_WS(' ', recorder.first_name, recorder.last_name) AS recorded_by_name");
        if ($qeoVerificationAvailable) {
            $qeoLedger->leftJoin('users as verifier', 'verifier.user_id', '=', 'q.verified_by')
                ->selectRaw("CONCAT_WS(' ', verifier.first_name, verifier.last_name) AS verified_by_name");
            $pendingQeoEvidence = (clone $qeoLedger)->where('q.verification_status', 'Pending')
                ->orderByDesc('q.measurement_id')->get();
            $recentQeoEvidence = $qeoLedger->whereIn('q.verification_status', ['Verified', 'Legacy'])
                ->orderByRaw('COALESCE(q.verified_at, q.created_at) DESC')
                ->orderByDesc('q.measurement_id')->limit(30)->get();
            $qeoEvidenceRecords = $pendingQeoEvidence->concat($recentQeoEvidence)->map(fn ($record) => (array) $record)->all();
        } else {
            $qeoEvidenceRecords = $qeoLedger->orderByDesc('q.measurement_date')->orderByDesc('q.measurement_id')
                ->limit(30)->get()->map(fn ($record) => (array) $record)->all();
        }

        // Settings tab — real values from the DB, not the client-only localStorage
        // placeholder the page used to fall back to.
        $systemSettings = [
            'systemName' => get_setting($pdo, 'system_name', 'ARTEMIS'),
            'institution' => get_setting($pdo, 'institution', 'BatStateU ARASOF-Nasugbu'),
            'office' => get_setting($pdo, 'office', 'Culture and Arts Office'),
            'slaPendingDays' => $applicationServiceTargets['Pending'],
            'slaUnderReviewDays' => $applicationServiceTargets['Under Review'],
            'slaEvaluationDays' => $applicationServiceTargets['Evaluation'],
            'academicYear' => get_setting($pdo, 'academic_year', '2025 – 2026'),
        ];
        $adminRoleLabel = 'OCA Administrator';

        // Audition-call management is part of the admin dashboard rather than
        // a separate page, so it shares the same shell and navigation state.
        $calls = $pdo->query(
            "SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) AS created_by_name,
                    (SELECT COUNT(*) FROM audition_call_evaluators e WHERE e.audition_call_id = c.audition_call_id) AS evaluator_count,
                    (SELECT COUNT(*) FROM applications a WHERE a.audition_call_id = c.audition_call_id AND a.status <> 'Archived') AS applicant_count
             FROM audition_calls c JOIN users u ON u.user_id = c.created_by
             ORDER BY c.created_at DESC"
        )->fetchAll();
        $assignmentsByCall = [];
        foreach ($pdo->query(
            "SELECT e.audition_call_id, e.trainer_id, CONCAT(u.first_name, ' ', u.last_name) AS trainer_name
             FROM audition_call_evaluators e JOIN users u ON u.user_id = e.trainer_id
             ORDER BY u.last_name, u.first_name"
        )->fetchAll() as $row) {
            $assignmentsByCall[$row['audition_call_id']][] = $row;
        }
        $trainerAvailabilityByCall = [];
        foreach ($calls as $call) {
            $trainerAvailabilityByCall[(int) $call['audition_call_id']] = audition_trainer_availability($pdo, (int) $call['audition_call_id']);
        }
        $ratingsByCall = [];
        foreach ($applications as $application) {
            $panel = $panelCompletionByApp[$application['application_id']] ?? [];
            if (!isset($panel['automaticScore'])) continue;
            $ratingsByCall[$application['audition_call_id']][] = [
                'application_code' => $application['application_code'],
                'applicant_name' => trim($application['first_name'].' '.$application['last_name']),
                'trainer_name' => 'Automatic dance rating', 'score' => $panel['automaticScore'],
                'decision' => 'OCA decides', 'remarks' => $panel['ruleLabel'],
            ];
        }
        foreach ($pdo->query(
            "SELECT a.audition_call_id, a.application_code, CONCAT(s.first_name, ' ', s.last_name) AS applicant_name,
                    CONCAT(t.first_name, ' ', t.last_name) AS trainer_name, r.score, r.decision, r.remarks, r.rated_at
             FROM audition_ratings r
             JOIN applications a ON a.application_id = r.application_id AND a.audition_video_revision = r.video_revision
             JOIN users s ON s.user_id = a.user_id
             JOIN users t ON t.user_id = r.trainer_id
             WHERE a.audition_call_id IS NOT NULL AND a.status <> 'Archived'
             ORDER BY a.audition_call_id, s.last_name, t.last_name"
        )->fetchAll() as $row) {
            $ratingsByCall[$row['audition_call_id']][] = $row;
        }
        $trainers = $pdo->query(
            "SELECT user_id, first_name, last_name FROM users WHERE role = 'trainer' AND status = 'active' ORDER BY last_name, first_name"
        )->fetchAll();
        $trainerServiceEngagements = $pdo->query(
            "SELECT e.*,CONCAT(u.first_name,' ',u.last_name) trainer_name FROM trainer_service_engagements e
             JOIN users u ON u.user_id=e.trainer_user_id ORDER BY e.start_date DESC,e.engagement_id DESC LIMIT 50"
        )->fetchAll();
        $trainerServiceAttendance = $pdo->query(
            "SELECT a.*,e.contract_reference,CONCAT(u.first_name,' ',u.last_name) trainer_name,
                    (SELECT r.correction_note FROM trainer_record_corrections r WHERE r.record_kind='attendance' AND r.record_id=a.attendance_id ORDER BY r.id DESC LIMIT 1) trainer_correction_note,
                    EXISTS(SELECT 1 FROM honorarium_claims c WHERE c.engagement_id=a.engagement_id AND c.status='Returned' AND a.service_date BETWEEN c.period_start AND c.period_end) AS can_return_verified
             FROM trainer_service_attendance a JOIN trainer_service_engagements e ON e.engagement_id=a.engagement_id
             JOIN users u ON u.user_id=a.trainer_user_id
             ORDER BY (a.verification_status='Submitted') DESC,(a.verification_status='Verified' AND can_return_verified) DESC,a.updated_at DESC,a.attendance_id DESC LIMIT 100"
        )->fetchAll();
        $honorariumClaims = $pdo->query(
            "SELECT c.*,e.contract_reference,CONCAT(u.first_name,' ',u.last_name) trainer_name,
                    (SELECT r.correction_note FROM trainer_record_corrections r WHERE r.record_kind='claims' AND r.record_id=c.claim_id ORDER BY r.id DESC LIMIT 1) trainer_correction_note
             FROM honorarium_claims c JOIN trainer_service_engagements e ON e.engagement_id=c.engagement_id
             JOIN users u ON u.user_id=c.trainer_user_id ORDER BY (c.status='Submitted') DESC,c.updated_at DESC,c.claim_id DESC LIMIT 100"
        )->fetchAll();
        $trainerDocuments = $pdo->query(
            "SELECT d.*,e.contract_reference,CONCAT(u.first_name,' ',u.last_name) trainer_name,
                    (SELECT r.correction_note FROM trainer_record_corrections r WHERE r.record_kind='documents' AND r.record_id=d.document_id ORDER BY r.id DESC LIMIT 1) trainer_correction_note
             FROM trainer_documents d LEFT JOIN trainer_service_engagements e ON e.engagement_id=d.engagement_id
             JOIN users u ON u.user_id=d.trainer_user_id ORDER BY (d.verification_status='Submitted') DESC,d.updated_at DESC,d.document_id DESC LIMIT 100"
        )->fetchAll();
        $stipendApplications = $pdo->query(
            "SELECT a.application_id,a.application_code,a.status,a.current_stage,a.user_id,
                    CONCAT(u.first_name,' ',u.last_name) student_name,u.id_number,
                    s.rate_per_hour,s.verified_hours,s.computed_amount,s.status AS disbursement_status,
                    s.committee_reference,s.authority_reference,s.payment_reference,s.payment_date,s.review_note,
                    EXISTS(SELECT 1 FROM application_status_history h
                        WHERE h.application_id = a.application_id AND h.event_code = 'stipend_oca_intake') AS oca_intake
             FROM applications a JOIN application_types t ON t.type_id=a.type_id JOIN users u ON u.user_id=a.user_id
             LEFT JOIN stipend_disbursements s ON s.application_id=a.application_id
             WHERE t.code='stipend' AND a.status <> 'Rejected'
             ORDER BY a.submitted_at DESC,a.application_id DESC"
        )->fetchAll();
        $trainerStipendReports = DB::table('stipend_attendance_entries as s')
            ->whereNotNull('s.trainer_user_id');
        $pendingTrainerStipendReports = (clone $trainerStipendReports)
            ->where('s.verification_status', 'Submitted')->count();
        $trainerSubmittedAttendance = $trainerStipendReports
            ->join('users as u', 'u.user_id', '=', 's.student_user_id')
            ->leftJoin('events as e', 'e.event_id', '=', 's.event_id')
            ->leftJoin('users as tr', 'tr.user_id', '=', 's.trainer_user_id')
            ->leftJoin('trainer_documents as td', 'td.document_id', '=', 's.trainer_document_id')
            ->select('s.*', 'e.title as event_title', 'td.verification_status as trainer_document_status')
            ->selectRaw("CONCAT(u.first_name, ' ', u.last_name) as student_name, CONCAT(tr.first_name, ' ', tr.last_name) as trainer_name")
            ->selectSub(function ($query) {
                $query->from('trainer_record_corrections as r')->select('r.correction_note')
                    ->where('r.record_kind', 'students')->whereColumn('r.record_id', 's.attendance_id')
                    ->orderByDesc('r.id')->limit(1);
            }, 'trainer_correction_note')
            ->orderByRaw("(s.verification_status = 'Submitted') DESC")
            ->orderByDesc('s.updated_at')->orderByDesc('s.attendance_id')
            ->paginate(30, ['*'], 'stipend_attendance_page')
            ->through(fn ($report) => (array) $report)
            ->withPath(route('admin.stipends.index', request()->route('budgetYear') ? ['budgetYear' => request()->route('budgetYear')] : [], false))
            ->appends(['focus' => 'stipendAttendanceQueue']);
        $policyRegistry = artemis_policy_registry();
        $officialTalentPolicy = artemis_official_talent_policy();

        $modules = [
            ['code' => 'audition_recruitment', 'icon' => 'mic-2', 'label' => 'Audition'],
            ['code' => 'stipend', 'icon' => 'file-text', 'label' => 'Stipend'],
            ['code' => 'pathfit_exemption', 'icon' => 'book-open', 'label' => 'PATHFit'],
            ['code' => 'bantog_recognition', 'icon' => 'award', 'label' => 'Bantog'],
            ['code' => 'external_invitation', 'icon' => 'send', 'label' => 'Invitations'],
        ];

        $statTotal = count($applications);
        $statPending = 0;
        $statApproved = 0;
        $statRejected = 0;
        $statusCounts = ['Approved' => 0, 'Pending' => 0, 'Under Review' => 0, 'Evaluation' => 0, 'Incomplete' => 0, 'Rejected' => 0];
        foreach ($applications as $app) {
            if (in_array($app['status'], ['Pending', 'Under Review', 'Evaluation'], true)) $statPending++;
            elseif ($app['status'] === 'Approved') $statApproved++;
            elseif ($app['status'] === 'Rejected') $statRejected++;
            if (isset($statusCounts[$app['status']])) $statusCounts[$app['status']]++;
        }

        // Monthly aggregates for charts (last 7 months, real data)
        $monthlyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-$i months"));
            $label = date('M', strtotime("-$i months"));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE status <> 'Archived' AND DATE_FORMAT(submitted_at, '%Y-%m') = :ym");
            $stmt->execute(['ym' => $ym]);
            $submitted = (int) $stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE status='Approved' AND DATE_FORMAT(decided_at, '%Y-%m') = :ym");
            $stmt->execute(['ym' => $ym]);
            $approved = (int) $stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE status='Rejected' AND DATE_FORMAT(decided_at, '%Y-%m') = :ym");
            $stmt->execute(['ym' => $ym]);
            $rejected = (int) $stmt->fetchColumn();
            $monthlyData[] = ['month' => $label, 'submitted' => $submitted, 'approved' => $approved, 'rejected' => $rejected, 'rate' => ($approved + $rejected) > 0 ? round($approved / ($approved + $rejected) * 100) : 0];
        }

        $activeArtists = (int) $pdo->query('SELECT COUNT(*) FROM performer_profiles p JOIN users u ON u.user_id = p.user_id WHERE p.active_member = 1 AND u.graduation_archived_at IS NULL')->fetchColumn();
        $eventToday = now('Asia/Manila')->toDateString();
        $events = $pdo->query(
            'SELECT e.*, t.code AS requires_type_code FROM events e
             LEFT JOIN application_types t ON t.type_id = e.requires_application_type_id
             ORDER BY e.event_date ASC'
        )->fetchAll();
        $currentSchedule = array_filter($events, fn ($event) => !\App\Services\EventSchedule::needsCloseout($event, $eventToday));
        $upcomingEventCount = count(array_filter($currentSchedule, fn ($event) => $event['status'] === 'Upcoming'));
        $eventScheduleConflicts = detect_event_schedule_conflicts($currentSchedule);
        $bantogPracticeRosterAvailable = BantogPracticeRoster::isAvailable();

        // Who RSVP'd to each event, so the admin can mark real Attended/Absent
        // outcomes after the fact instead of only seeing the expected headcount.
        $registrationsByEvent = [];
        $stmt = $pdo->prepare(
            "SELECT ea.attendance_id, ea.event_id, ea.status, ea.registered_at, ea.marked_at,
                    ea.travel_acknowledged_at, ea.conduct_acknowledged_at, ea.notes,
                    u.first_name, u.last_name, u.id_number, u.course, scans.time_in, scans.time_out
             FROM event_attendance ea JOIN users u ON u.user_id = ea.user_id
             LEFT JOIN (
                 SELECT ca.event_id, ca.user_id,
                        MAX(CASE WHEN ca.reason = :time_in THEN ca.attempted_at END) AS time_in,
                        MAX(CASE WHEN ca.reason = :time_out THEN ca.attempted_at END) AS time_out
                 FROM event_checkin_attempts ca JOIN events e ON e.event_id = ca.event_id
                 WHERE ca.outcome = 'Accepted' AND ca.attempted_at >= e.event_date
                   AND ca.attempted_at < DATE_ADD(COALESCE(e.event_end_date, e.event_date), INTERVAL 1 DAY)
                 GROUP BY ca.event_id, ca.user_id
             ) scans ON scans.event_id = ea.event_id AND scans.user_id = ea.user_id AND ea.status = 'Attended'
             ORDER BY u.last_name, u.first_name"
        );
        $stmt->execute([
            'time_in' => \App\Services\EventSchedule::QR_TIME_IN,
            'time_out' => \App\Services\EventSchedule::QR_TIME_OUT,
        ]);
        foreach ($stmt->fetchAll() as $row) {
            $registrationsByEvent[$row['event_id']][] = $row;
        }

        $checkinAttemptsByEvent = [];
        $stmt = $pdo->query(
            'SELECT ca.event_id, ca.outcome, ca.reason, ca.attempted_at,
                    CONCAT(u.first_name," ",u.last_name) student_name,
                    CONCAT(a.first_name," ",a.last_name) checked_by_name
             FROM event_checkin_attempts ca
             LEFT JOIN users u ON u.user_id=ca.user_id
             LEFT JOIN users a ON a.user_id=ca.checked_by
             WHERE ca.event_id IS NOT NULL
             ORDER BY ca.attempted_at DESC, ca.attempt_id DESC
             LIMIT 100'
        );
        foreach ($stmt->fetchAll() as $row) {
            $checkinAttemptsByEvent[$row['event_id']][] = $row;
        }

        $announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();

        // Real, context-aware notifications. Dashboard shows the combined feed while
        // each admin module filters this same source to its own operational records.
        // Stable IDs make read state survive refreshes without invented alerts.
        $notifItems = [];
        $stmt = $pdo->prepare(
            "SELECT h.history_id, h.stage, h.status, h.changed_at, a.application_code, t.name AS type_name, u.first_name, u.last_name
             FROM application_status_history h
             JOIN applications a ON a.application_id = h.application_id
             JOIN application_types t ON t.type_id = a.type_id
             JOIN users u ON u.user_id = a.user_id
             WHERE a.status <> 'Archived' AND (h.event_code IS NULL OR h.event_code <> :video_submission)
             ORDER BY h.changed_at DESC, h.history_id DESC LIMIT 8"
        );
        $stmt->execute(['video_submission' => ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED]);
        foreach ($stmt->fetchAll() as $h) {
            $who = $h['first_name'] . ' ' . $h['last_name'];
            if ($h['status'] === 'Approved') {
                $color = '#16845B'; $icon = 'circle-check-big'; $msg = "{$h['application_code']} was approved";
            } elseif ($h['status'] === 'Rejected') {
                $color = '#DC2626'; $icon = 'circle-x'; $msg = "{$h['application_code']} was rejected";
            } elseif ((int) $h['stage'] === 1) {
                $color = '#2563EB'; $icon = 'file-plus-2'; $msg = "$who submitted {$h['type_name']}";
            } elseif ($h['status'] === 'Evaluation') {
                $color = '#6D4BC3'; $icon = 'clipboard-check'; $msg = "{$h['application_code']} moved to Evaluation";
            } elseif ($h['status'] === 'Under Review') {
                $color = '#2563EB'; $icon = 'search-check'; $msg = "{$h['application_code']} moved to Under Review";
            } elseif ($h['status'] === 'Pending') {
                $color = '#D97706'; $icon = 'clock-3'; $msg = "{$h['application_code']} is pending OCA review";
            } else {
                $color = '#64748B'; $icon = 'route'; $msg = "{$h['application_code']} moved to {$h['status']}";
            }
            $notifItems[] = [
                'id' => 'application-history-' . (int) $h['history_id'],
                'color' => $color, 'icon' => $icon, 'msg' => $msg, 'time' => time_ago($h['changed_at']),
                'category' => 'Application', 'sortAt' => strtotime($h['changed_at']) ?: 0,
                'section' => 'applications', 'filter' => '', 'module' => '', 'appCode' => $h['application_code'],
                'callId' => '',
            ];
        }

        $stmt = $pdo->query(
            "SELECT h.history_id, h.from_status, h.to_status, h.changed_at,
                    c.audition_call_id, c.call_code, c.title
             FROM audition_call_history h
             JOIN audition_calls c ON c.audition_call_id = h.audition_call_id
             ORDER BY h.changed_at DESC, h.history_id DESC LIMIT 8"
        );
        foreach ($stmt->fetchAll() as $history) {
            $toStatus = (string) $history['to_status'];
            if ($toStatus === 'Published' && $history['from_status'] === 'Published') {
                $color = '#2563EB'; $icon = 'calendar-clock';
                $message = $history['call_code'] . ' has a new audition time';
            } elseif ($toStatus === 'Published') {
                $color = '#16845B'; $icon = 'radio';
                $message = $history['call_code'] . ' is now open for recruitment';
            } elseif ($toStatus === 'Closed') {
                $color = '#64748B'; $icon = 'lock-keyhole';
                $message = $history['call_code'] . ' was closed';
            } elseif ($toStatus === 'Rejected') {
                $color = '#DC2626'; $icon = 'circle-x';
                $message = $history['call_code'] . ' was returned for correction';
            } elseif ($toStatus === 'Approved') {
                $color = '#2563EB'; $icon = 'badge-check';
                $message = $history['call_code'] . ' was approved for publication';
            } else {
                $color = '#B11226'; $icon = 'calendar-sync';
                $message = $history['call_code'] . ' moved to ' . $toStatus;
            }
            $notifItems[] = [
                'id' => 'audition-history-' . (int) $history['history_id'],
                'color' => $color, 'icon' => $icon, 'msg' => $message, 'time' => time_ago($history['changed_at']),
                'category' => 'Audition Call', 'sortAt' => strtotime($history['changed_at']) ?: 0,
                'section' => 'audition-calls', 'filter' => '', 'module' => '', 'appCode' => '',
                'callId' => (int) $history['audition_call_id'],
            ];
        }

        // Standing alerts describe current operational state and disappear as soon
        // as the underlying queue is resolved.
        if ($statPending > 0) {
            $notifItems[] = [
                'id' => 'applications-pending-review', 'color' => '#D97706', 'icon' => 'inbox',
                'msg' => "$statPending application(s) need OCA review", 'time' => 'Current queue',
                'category' => 'Application', 'sortAt' => PHP_INT_MAX, 'section' => 'applications',
                'filter' => 'Pending', 'module' => '', 'appCode' => '', 'callId' => '',
            ];
        }
        foreach ($calls as $call) {
            if (($call['status'] ?? '') !== 'Published' || (int) ($call['evaluator_count'] ?? 0) > 0) continue;
            $notifItems[] = [
                'id' => 'audition-call-needs-evaluator-' . (int) $call['audition_call_id'],
                'color' => '#D97706', 'icon' => 'user-round-plus',
                'msg' => $call['call_code'] . ' needs an evaluator', 'time' => 'Action needed',
                'category' => 'Audition Call', 'sortAt' => PHP_INT_MAX - 1,
                'section' => 'audition-calls', 'filter' => '', 'module' => '', 'appCode' => '',
                'callId' => (int) $call['audition_call_id'],
            ];
        }

        $addModuleNotification = static function (
            array &$items,
            string $id,
            string $section,
            string $category,
            string $icon,
            string $color,
            string $message,
            ?string $occurredAt,
            ?string $timeLabel = null,
            string $target = ''
        ): void {
            $timestamp = $occurredAt ? (strtotime($occurredAt) ?: 0) : 0;
            $items[] = [
                'id' => $id, 'section' => $section, 'category' => $category,
                'icon' => $icon, 'color' => $color, 'msg' => $message,
                'time' => $timeLabel ?? time_ago($occurredAt), 'sortAt' => $timestamp,
                'filter' => '', 'module' => '', 'appCode' => '', 'callId' => '',
                'target' => $target,
            ];
        };

        // Trainer administration: recorded evaluations and contract/service activity.
        foreach (array_slice($trainerServiceEngagements, 0, 3) as $engagement) {
            $addModuleNotification(
                $notifItems,
                'trainer-engagement-' . (int) $engagement['engagement_id'] . '-' . strtolower((string) $engagement['status']),
                'trainers', 'Trainer', 'briefcase-business', '#7C3AED',
                $engagement['trainer_name'] . ' service record is ' . $engagement['status'],
                $engagement['updated_at'] ?? $engagement['created_at'] ?? $engagement['start_date'],
                target: 'trainer-engagement-' . (int) $engagement['engagement_id']
            );
        }
        foreach (array_slice($trainerEvaluations, 0, 2) as $evaluation) {
            $addModuleNotification(
                $notifItems,
                'trainer-evaluation-' . (int) $evaluation['evaluation_id'],
                'trainers', 'Trainer', 'graduation-cap', '#7C3AED',
                $evaluation['trainer_name'] . ' evaluation was recorded',
                $evaluation['created_at'] ?? null,
                target: 'trainer-evaluation-' . (int) $evaluation['evaluation_id']
            );
        }

        // Talent Match only surfaces real active-member review/evidence work.
        $memberActionCount = count(array_filter($performersWithPlacement, static function (array $performer): bool {
            return ($performer['activeMember'] ?? false)
                && ((int) ($performer['memberStrength']['evidenceCompleteness'] ?? 0) < 100
                    || !($performer['memberStrength']['metrics']['reviewIsRecent'] ?? false));
        }));
        if ($memberActionCount > 0) {
            $addModuleNotification(
                $notifItems, 'talent-member-actions-' . $memberActionCount,
                'talent', 'Talent Match', 'user-round-search', '#2563EB',
                $memberActionCount . ' active member profile(s) need evidence or review',
                null, 'Current queue'
            );
            $notifItems[array_key_last($notifItems)]['sortAt'] = PHP_INT_MAX - 2;
        }

        // Faculty compliance: status activity from the preserved case history.
        $complianceHistory = $pdo->query(
            "SELECT h.history_id,h.complaint_id,h.to_status,h.created_at,c.faculty_name
             FROM faculty_noncompliance_history h
             JOIN faculty_noncompliance_complaints c ON c.complaint_id=h.complaint_id
             ORDER BY h.created_at DESC,h.history_id DESC LIMIT 4"
        )->fetchAll();
        foreach ($complianceHistory as $history) {
            $addModuleNotification(
                $notifItems, 'compliance-history-' . (int) $history['history_id'],
                'compliance', 'Compliance', 'shield-check', '#B11226',
                $history['faculty_name'] . ' case moved to ' . $history['to_status'],
                $history['created_at'],
                target: 'compliance-case-' . (int) $history['complaint_id']
            );
        }

        // QEO: evidence entries plus a current evidence-gap signal.
        foreach (array_slice($qeoEvidenceRecords, 0, 4) as $evidence) {
            $addModuleNotification(
                $notifItems, 'qeo-evidence-' . (int) $evidence['measurement_id'],
                'kpi', 'QEO KPI', 'chart-no-axes-combined', '#6D4BC3',
                'Objective ' . (int) $evidence['objective_number'] . ' evidence was recorded',
                $evidence['created_at'] ?? $evidence['measurement_date'],
                target: 'qeo-evidence-' . (int) $evidence['measurement_id']
            );
        }
        $qeoMissingEvidence = count(array_filter(
            $qeoKpis['metrics'] ?? [],
            static fn (array $metric): bool => ($metric['status'] ?? '') === 'Awaiting Evidence'
        ));
        if ($qeoMissingEvidence > 0) {
            $addModuleNotification(
                $notifItems, 'qeo-awaiting-evidence-' . $qeoMissingEvidence,
                'kpi', 'QEO KPI', 'file-warning', '#D97706',
                $qeoMissingEvidence . ' QEO objective(s) are awaiting evidence',
                null, 'Action needed'
            );
            $notifItems[array_key_last($notifItems)]['sortAt'] = PHP_INT_MAX - 3;
        }

        // Events: upcoming/ongoing program records, not synthetic reminders.
        $eventNotificationCount = 0;
        foreach ($currentSchedule as $event) {
            if (!in_array($event['status'] ?? '', ['Planning', 'Upcoming', 'Ongoing'], true)) continue;
            $addModuleNotification(
                $notifItems, 'event-' . (int) $event['event_id'] . '-' . strtolower((string) $event['status']),
                'events', 'Event', 'calendar-days', '#16845B',
                $event['title'] . ' is ' . strtolower((string) $event['status']),
                $event['updated_at'] ?? $event['created_at'] ?? $event['event_date'],
                format_date($event['event_date']),
                target: 'admin-event-' . (int) $event['event_id']
            );
            if (++$eventNotificationCount >= 4) break;
        }

        // Announcements: recently published administrative communication.
        foreach (array_slice($announcements, 0, 4) as $announcement) {
            $addModuleNotification(
                $notifItems, 'announcement-' . (int) $announcement['announcement_id'],
                'announcements', 'Announcement', 'megaphone', '#B11226',
                $announcement['title'], $announcement['created_at'] ?? null,
                target: 'admin-announcement-' . (int) $announcement['announcement_id']
            );
        }

        // Partnerships: latest governed record state.
        foreach (array_slice($partnerOrganizations, 0, 4) as $partner) {
            $addModuleNotification(
                $notifItems, 'partnership-' . (int) $partner['partner_id'] . '-' . strtolower(str_replace(' ', '-', (string) $partner['status'])),
                'partnerships', 'Partnership', 'handshake', '#A06A14',
                $partner['name'] . ' is ' . $partner['status'],
                $partner['updated_at'] ?? $partner['created_at'] ?? null,
                target: 'admin-partner-' . (int) $partner['partner_id']
            );
        }

        // Equipment: procurement movement and unresolved loss/damage cases.
        foreach (array_slice($procurementRequests, 0, 3) as $request) {
            $addModuleNotification(
                $notifItems, 'procurement-' . (int) $request['request_id'] . '-' . strtolower(str_replace(' ', '-', (string) $request['status'])),
                'equipment', 'Equipment', 'package-search', '#2563EB',
                $request['item_name'] . ' procurement is ' . $request['status'],
                $request['updated_at'] ?? $request['requested_at'] ?? null,
                target: 'admin-procurement-' . (int) $request['request_id']
            );
        }
        foreach (array_slice(array_values(array_filter(
            $equipmentLossReports,
            static fn (array $report): bool => ($report['status'] ?? '') !== 'Resolved'
        )), 0, 2) as $report) {
            $addModuleNotification(
                $notifItems, 'equipment-incident-' . (int) $report['report_id'] . '-' . strtolower((string) $report['status']),
                'equipment', 'Equipment', 'shield-alert', '#DC2626',
                $report['item_name'] . ' has an open ' . strtolower((string) $report['report_type']) . ' report',
                $report['updated_at'] ?? $report['created_at'] ?? null,
                target: 'admin-equipment-incident-' . (int) $report['report_id']
            );
        }

        // Prospective appeals: every controlled OCA status transition is auditable.
        $appealNotificationHistory = $pdo->query(
            "SELECT h.history_id,h.appeal_id,h.to_status,h.changed_at,a.full_name
             FROM admission_appeal_history h
             JOIN admission_appeals a ON a.appeal_id=h.appeal_id
             ORDER BY h.changed_at DESC,h.history_id DESC LIMIT 5"
        )->fetchAll();
        foreach ($appealNotificationHistory as $history) {
            $addModuleNotification(
                $notifItems, 'appeal-history-' . (int) $history['history_id'],
                'appeals', 'Admission Appeal', 'file-user', '#7C3AED',
                $history['full_name'] . ' appeal moved to ' . $history['to_status'],
                $history['changed_at'],
                target: 'admin-appeal-' . (int) $history['appeal_id']
            );
        }

        // Academic support: student-submitted grade evidence awaiting or completing OCA verification.
        foreach ($recentGradeNotifications as $report) {
            $studentName = trim($report['first_name'] . ' ' . $report['last_name']);
            $addModuleNotification(
                $notifItems, 'academic-report-' . (int) $report['report_id'] . '-' . strtolower((string) ($report['verification_status'] ?? 'submitted')),
                'academic', 'Academic Support', 'book-open-check', '#16845B',
                $studentName . ' grade report is ' . strtolower((string) ($report['verification_status'] ?? 'submitted')),
                $report['verified_at'] ?? $report['submitted_at'] ?? null,
                target: 'admin-academic-report-' . (int) $report['report_id']
            );
        }

        usort($notifItems, fn (array $a, array $b): int => ($b['sortAt'] ?? 0) <=> ($a['sortAt'] ?? 0));
        $notifItems = array_merge(AuditionVideoNotifications::forAdmin(), $notifItems);

        // Executive landing analytics. These are descriptive signals from the
        // live ARTEMIS records required for OCA monitoring and reporting; no
        // cross-domain score is invented and no workflow decision is automated.
        $activeRpagMembers = array_values(array_filter(
            $performersWithPlacement,
            fn (array $performer): bool => $performer['activeMember']
        ));
        $activeMemberCount = count($activeRpagMembers);
        $membersWithRecentParticipation = count(array_filter(
            $activeRpagMembers,
            fn (array $performer): bool => (int) ($performer['memberStrength']['metrics']['recentParticipationCount'] ?? 0) > 0
        ));
        $memberParticipationCoverage = $activeMemberCount > 0
            ? (int) round(($membersWithRecentParticipation / $activeMemberCount) * 100)
            : 0;
        $memberEvidenceGapCount = count(array_filter(
            $activeRpagMembers,
            fn (array $performer): bool => (int) ($performer['memberStrength']['evidenceCompleteness'] ?? 0) < 100
        ));
        $memberReviewDueCount = count(array_filter(
            $activeRpagMembers,
            fn (array $performer): bool => !($performer['memberStrength']['metrics']['reviewIsRecent'] ?? false)
        ));
        $memberStrengthDistribution = [];
        foreach ($activeRpagMembers as $performer) {
            $classification = $performer['memberStrength']['classification'] ?? 'Needs membership verification';
            $memberStrengthDistribution[$classification] = ($memberStrengthDistribution[$classification] ?? 0) + 1;
        }

        $eventStatusCounts = ['Planning' => 0, 'Upcoming' => 0, 'Ongoing' => 0, 'Completed' => 0, 'Cancelled' => 0];
        $eventCloseoutCount = count($events) - count($currentSchedule);
        $eventTypeCounts = [];
        $completedEventIds = [];
        foreach ($events as $event) {
            $status = $event['status'] ?? 'Planning';
            if (isset($eventStatusCounts[$status]) && !\App\Services\EventSchedule::needsCloseout($event, $eventToday)) {
                $eventStatusCounts[$status]++;
            }
            if ($status === 'Completed') $completedEventIds[(int) $event['event_id']] = true;
            if ($status !== 'Cancelled') {
                $type = trim((string) ($event['event_type'] ?? 'Other')) ?: 'Other';
                $eventTypeCounts[$type] = ($eventTypeCounts[$type] ?? 0) + 1;
            }
        }
        arsort($eventTypeCounts);
        $scheduledEventCount = $eventStatusCounts['Planning'] + $eventStatusCounts['Upcoming'] + $eventStatusCounts['Ongoing'];
        $completedAttendanceRecords = 0;
        $finalizedAttendanceRecords = 0;
        $pendingCompletedAttendance = 0;
        foreach ($registrationsByEvent as $eventId => $registrations) {
            if (!isset($completedEventIds[(int) $eventId])) continue;
            foreach ($registrations as $registration) {
                if ($registration['status'] === 'Cancelled') continue;
                $completedAttendanceRecords++;
                if (in_array($registration['status'], ['Attended', 'Absent'], true)) $finalizedAttendanceRecords++;
                else $pendingCompletedAttendance++;
            }
        }
        $attendanceRecordingCoverage = $completedAttendanceRecords > 0
            ? (int) round(($finalizedAttendanceRecords / $completedAttendanceRecords) * 100)
            : 0;

        $equipmentInventoryCount = (int) ($resourceOperations['inventoryCount'] ?? 0);
        $equipmentReadyCount = (int) ($equipmentConditionCounts['Good'] ?? 0);
        $equipmentReadyRate = $equipmentInventoryCount > 0
            ? (int) round(($equipmentReadyCount / $equipmentInventoryCount) * 100)
            : 0;
        $resourceAttentionCount = (int) ($resourceOperations['attentionCount'] ?? 0)
            + (int) ($resourceOperations['overdueShareCount'] ?? 0)
            + (int) ($resourceOperations['openLossReportCount'] ?? 0);

        $activePartnershipCount = count(array_filter(
            $partnerOrganizations,
            fn (array $partner): bool => ($partner['status'] ?? '') === 'Active MOA'
        ));
        $partnershipPipelineCount = count(array_filter(
            $partnerOrganizations,
            fn (array $partner): bool => in_array($partner['status'] ?? '', ['Prospective', 'Proposal Submitted', 'Approved'], true)
        ));

        $qeoMetrics = array_values($qeoKpis['metrics'] ?? []);
        $qeoEvidenceCount = count(array_filter($qeoMetrics, fn (array $metric): bool =>
            $metric['hasEvidence'] && $metric['status'] !== 'Awaiting Evidence'
        ));
        $qeoEvidenceCoverage = count($qeoMetrics) > 0
            ? (int) round(($qeoEvidenceCount / count($qeoMetrics)) * 100)
            : 0;
        $qeoAwaitingEvidenceCount = count(array_filter(
            $qeoMetrics,
            fn (array $metric): bool => ($metric['status'] ?? '') === 'Awaiting Evidence'
        ));
        $qeoActionCount = count(array_filter(
            $qeoMetrics,
            fn (array $metric): bool => in_array($metric['status'] ?? '', ['Behind Pace', 'Behind Target', 'Slightly Behind', 'Action Required'], true)
        ));

        $openComplianceCount = count(array_filter(
            $facultyComplaints,
            fn (array $complaint): bool => !faculty_compliance_is_complete((string) ($complaint['status'] ?? 'Submitted'))
        ));
        $repeatComplianceCount = count(array_filter(
            $facultyComplaints,
            fn (array $complaint): bool => !faculty_compliance_is_complete((string) ($complaint['status'] ?? 'Submitted'))
                && ($complaint['escalation_level'] ?? '') === 'Repeated Violation'
        ));
        $academicRiskCount = count($probationStudents) + array_sum($academicSupportIntegrity);
        $openProspectiveAppealCount = count(array_filter(
            $admissionAppeals,
            fn (array $appeal): bool => !in_array($appeal['status'] ?? 'Submitted', ['Approved', 'Rejected'], true)
        ));
        $publishedCallWithoutEvaluatorCount = count(array_filter(
            $calls,
            fn (array $call): bool => ($call['status'] ?? '') === 'Published' && (int) ($call['evaluator_count'] ?? 0) === 0
        ));
        $applicationResolutionRate = $statTotal > 0
            ? (int) round((($statApproved + $statRejected) / $statTotal) * 100)
            : 0;

        $dashboardCoverageMetrics = [
            ['label' => 'Application resolution', 'value' => $applicationResolutionRate, 'note' => ($statApproved + $statRejected) . " of {$statTotal} resolved", 'section' => 'applications', 'tone' => 'red'],
            ['label' => 'Recent member participation', 'value' => $memberParticipationCoverage, 'note' => "{$membersWithRecentParticipation} of {$activeMemberCount} active members", 'section' => 'talent', 'tone' => 'green'],
            ['label' => 'Completed-event attendance records', 'value' => $attendanceRecordingCoverage, 'note' => "{$finalizedAttendanceRecords} of {$completedAttendanceRecords} finalized", 'section' => 'events', 'tone' => 'blue'],
            ['label' => 'Equipment in good condition', 'value' => $equipmentReadyRate, 'note' => "{$equipmentReadyCount} of {$equipmentInventoryCount} inventory items", 'section' => 'equipment', 'tone' => 'gold'],
            ['label' => 'QEO evidence coverage', 'value' => $qeoEvidenceCoverage, 'note' => "{$qeoEvidenceCount} of " . count($qeoMetrics) . ' objectives evidenced', 'section' => 'kpi', 'tone' => 'purple'],
        ];
        $dashboardPriorities = [
            ['label' => 'Overdue application stages', 'value' => (int) ($workflowOptimization['overdueCount'] ?? 0), 'note' => 'Internal service target; not a policy deadline', 'section' => 'applications', 'icon' => 'timer-off', 'tone' => 'critical'],
            ['label' => 'RPAG evidence and review actions', 'value' => $memberReviewDueCount + $memberEvidenceGapCount, 'note' => "{$memberReviewDueCount} review due; {$memberEvidenceGapCount} evidence gap", 'section' => 'talent', 'icon' => 'user-round-search', 'tone' => 'warning'],
            ['label' => 'Event records requiring attention', 'value' => count($eventScheduleConflicts) + $pendingCompletedAttendance, 'note' => count($eventScheduleConflicts) . " schedule conflict(s); {$pendingCompletedAttendance} attendance pending", 'section' => 'events', 'icon' => 'calendar-search', 'tone' => 'warning'],
            ['label' => 'Published calls without evaluator', 'value' => $publishedCallWithoutEvaluatorCount, 'note' => 'Assign an authorized trainer or evaluator before review', 'section' => 'audition-calls', 'icon' => 'user-round-x', 'tone' => 'warning'],
            ['label' => 'Equipment and property attention', 'value' => $resourceAttentionCount, 'note' => (int) ($resourceOperations['attentionCount'] ?? 0) . ' condition issue(s), plus lending/loss cases', 'section' => 'equipment', 'icon' => 'package-search', 'tone' => 'critical'],
            ['label' => 'Open faculty compliance cases', 'value' => $openComplianceCount, 'note' => "{$repeatComplianceCount} repeated-violation case(s)", 'section' => 'compliance', 'icon' => 'shield-alert', 'tone' => 'critical'],
            ['label' => 'Academic support evidence risks', 'value' => $academicRiskCount, 'note' => count($probationStudents) . ' probation case(s), plus legacy evidence gaps', 'section' => 'academic', 'icon' => 'book-open-check', 'tone' => 'warning'],
            ['label' => 'QEO objectives needing follow-up', 'value' => $qeoActionCount + $qeoAwaitingEvidenceCount, 'note' => "{$qeoActionCount} behind/action; {$qeoAwaitingEvidenceCount} awaiting evidence", 'section' => 'kpi', 'icon' => 'chart-no-axes-combined', 'tone' => 'info'],
            ['label' => 'Prospective appeals in workflow', 'value' => $openProspectiveAppealCount, 'note' => 'Pending OCA review, evaluation, or decision', 'section' => 'appeals', 'icon' => 'file-user', 'tone' => 'info'],
        ];
        $prioritySeverity = ['critical' => 0, 'warning' => 1, 'info' => 2];
        usort($dashboardPriorities, fn (array $a, array $b): int =>
            ($prioritySeverity[$a['tone']] <=> $prioritySeverity[$b['tone']])
            ?: ($b['value'] <=> $a['value'])
            ?: strcmp($a['section'], $b['section'])
        );
        $priorityDomainCount = count(array_filter($dashboardPriorities, fn (array $priority): bool => $priority['value'] > 0));


        $dashboardOpenCount = (int) ($workflowOptimization['openCount'] ?? 0);
        $dashboardKpis = [
            ['Open application workflow', $dashboardOpenCount, (int) ($workflowOptimization['overdueCount'] ?? 0) . ' overdue stage(s)', 'files', 'applications', 'blue'],
            ['Active RPAG members', $activeMemberCount, $memberParticipationCoverage . '% with recent participation', 'users-round', 'talent', 'green'],
            ['Scheduled events', $scheduledEventCount, count($eventScheduleConflicts) . ' recorded conflict(s)', 'calendar-days', 'events', 'purple'],
            ['Equipment ready', $equipmentReadyRate . '%', (int) ($resourceOperations['attentionCount'] ?? 0) . ' item(s) need attention', 'package-check', 'equipment', 'gold'],
            ['Active partnerships', $activePartnershipCount, $partnershipPipelineCount . ' in development pipeline', 'handshake', 'partnerships', 'red'],
            ['QEO evidence coverage', $qeoEvidenceCoverage . '%', $qeoAwaitingEvidenceCount . ' objective(s) awaiting evidence', 'chart-no-axes-combined', 'kpi', 'teal'],
        ];
        $dashboardServiceCounts = array_fill_keys(array_column($modules, 'code'), 0);
        $dashboardServiceLabels = array_column($modules, 'label', 'code');
        foreach ($applications as $application) {
            $service = $application['type_code'];
            $dashboardServiceCounts[$service] = ($dashboardServiceCounts[$service] ?? 0) + 1;
            $dashboardServiceLabels[$service] ??= $application['type_name'];
        }
        $recentApplications = array_map(fn ($app) => [
            'code' => $app['application_code'],
            'key' => $app['application_code'],
            'name' => trim($app['first_name'] . ' ' . $app['last_name']),
            'studentId' => $app['id_number'],
            'type' => $app['type_name'],
            'status' => $app['status'],
            'submittedAt' => $app['submitted_at'],
        ], $applications);
        usort($recentApplications, fn ($a, $b) => strcmp((string) $b['submittedAt'], (string) $a['submittedAt']));
        $recentApplications = array_slice($recentApplications, 0, 5);
        $dashboardServiceTotals = [];
        foreach ($dashboardServiceCounts as $service => $count) {
            $dashboardServiceTotals[] = ['label' => $dashboardServiceLabels[$service], 'count' => $count];
        }
        $attentionSnapshot = [
            'areaCount' => $priorityDomainCount,
            'priorities' => array_values(array_filter($dashboardPriorities, fn (array $priority): bool => $priority['value'] > 0)),
            'openApplications' => $dashboardOpenCount,
            'overdueApplications' => (int) ($workflowOptimization['overdueCount'] ?? 0),
            'kpis' => $dashboardKpis,
            'analytics' => [
                'total' => $statTotal,
                'statuses' => $statusCounts,
                'monthly' => $monthlyData,
                'types' => $dashboardServiceTotals,
            ],
            'updatedAt' => now()->toIso8601String(),
        ];

        $pageTitle = 'Admin Dashboard';

        return get_defined_vars();
    }
}
