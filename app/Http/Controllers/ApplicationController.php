<?php

namespace App\Http\Controllers;

use App\Jobs\ReviewAuditionVideo;
use App\Services\AuditionDriveVideo;
use App\Services\AuditionIntelligenceService;
use App\Services\PerformerIdentityCheck;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/**
 * Ports of actions/applications/apply_action.php (student submission with
 * document uploads, all-or-nothing DB transaction) and
 * actions/applications/review_application_action.php (admin review JSON:
 * advance/approve/reject/remark/score/update_benefit + auto benefit grant
 * + status-update email).
 */
class ApplicationController extends Controller
{
    /** apply_action.php (multipart POST, role:student via route middleware) */
    public function apply(Request $request)
    {
        $user = current_user();
        $typeId = (int) $request->input('type_id', 0);
        $details = trim($request->input('details', ''));

        $pdo = getDB();

        $stmt = $pdo->prepare('SELECT type_id, code FROM application_types WHERE type_id = :id');
        $stmt->execute(['id' => $typeId]);
        $type = $stmt->fetch();
        if (!$type) {
            return $this->applicationUploadError($request, 'Please select a valid application type.');
        }
        $typeCode = $type['code'];

        if ($typeCode === 'appeal_admission') {
            return $this->applicationUploadError($request, 'Admission Appeals are only for prospective applicants who are not yet BatStateU students. Use the public Admission Appeal form without signing in.', showApplications: true);
        }

        $auditionCallId = null;
        $talentCategoryId = null;
        $talentDeclarations = [];
        $auditionCategories = [];
        $isDanceApplication = false;
        $portfolioNote = '';
        $auditionVideoAnalysis = null;
        $videoLink = '';
        if ($typeCode === 'audition_recruitment') {
            $value = $request->input('audition_video_link') ?? '';
            $videoLink = is_string($value) ? trim($value) : $value;
            if ($videoLink === '' && $request->boolean('save_to_my_drive') && ($_FILES['audition_video']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                return $this->applicationUploadError($request, 'Drive has not confirmed the video. Finish the upload before submitting.', showApplications: true);
            }
            if ($videoLink !== '' && (!is_string($videoLink) || !preg_match('~\Ahttps://drive\.google\.com/file/d/[A-Za-z0-9_-]+/view(?:\?[A-Za-z0-9_=&%-]{1,300})?\z~D', $videoLink))) {
                return $this->applicationUploadError($request, 'Use the Google Drive file link for the submitted video.', showApplications: true);
            }
            $auditionCallId = (int) $request->input('audition_call_id', 0);
            $stmt = $pdo->prepare('SELECT * FROM audition_calls WHERE audition_call_id = :id');
            $stmt->execute(['id' => $auditionCallId]);
            $auditionCall = $stmt->fetch();
            if (!$auditionCall || !audition_call_accepts_registration($auditionCall)) {
                return $this->applicationUploadError($request, 'Please select an approved audition call that is currently open for registration.');
            }

            $talentCategoryId = (int) $request->input('talent_category_id', 0);
            $stmt = $pdo->query('SELECT category_id,name FROM talent_categories ORDER BY name');
            $auditionCategories = $stmt->fetchAll();
            $categoriesById = [];
            foreach ($auditionCategories as $category) $categoriesById[(int) $category['category_id']] = $category;
            if (!isset($categoriesById[$talentCategoryId])) {
                return $this->applicationUploadError($request, 'Please select a valid Talent / Discipline category.');
            }
            if (!empty($auditionCall['talent_category_id'])
                && (int) $auditionCall['talent_category_id'] !== $talentCategoryId) {
                return $this->applicationUploadError($request, 'The selected Talent / Discipline does not match this audition call.');
            }

            if (!$request->boolean('intelligence_consent')) {
                return $this->applicationUploadError($request, 'Please confirm the local evidence-analysis notice before submitting your audition application.', showApplications: true);
            }

            $levels = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];
            $primaryLevel = (string) $request->input('proficiency_level', 'Intermediate');
            if (!in_array($primaryLevel, $levels, true)) $primaryLevel = 'Intermediate';
            $talentDeclarations[$talentCategoryId] = ['category_id' => $talentCategoryId, 'proficiency_level' => $primaryLevel, 'is_primary' => 1];
            $additionalIds = $request->input('additional_talent_category_ids', []);
            $additionalLevels = $request->input('additional_proficiency_levels', []);
            if (!is_array($additionalIds)) $additionalIds = [];
            if (!is_array($additionalLevels)) $additionalLevels = [];
            foreach (array_slice($additionalIds, 0, 4) as $index => $additionalId) {
                $additionalId = (int) $additionalId;
                if ($additionalId <= 0 || $additionalId === $talentCategoryId) continue;
                if (!isset($categoriesById[$additionalId])) {
                    return $this->applicationUploadError($request, 'One of the additional talent categories is invalid.', showApplications: true);
                }
                $level = (string) ($additionalLevels[$index] ?? 'Intermediate');
                if (!in_array($level, $levels, true)) $level = 'Intermediate';
                $talentDeclarations[$additionalId] = ['category_id' => $additionalId, 'proficiency_level' => $level, 'is_primary' => 0];
            }
            $primaryCategory = $categoriesById[$talentCategoryId]['name'];
            $isMusicCall = (bool) preg_match('/band|choir|chorus|rondalla|music/i', $primaryCategory);
            $videoDiscipline = $isMusicCall ? $primaryCategory : 'Dance';
            $portfolioNote = trim((string) $request->input('portfolio_note', ''));
            foreach (array_keys($talentDeclarations) as $categoryId) {
                if (str_contains(mb_strtolower((string) $categoriesById[$categoryId]['name']), 'dance')) {
                    $isDanceApplication = true;
                    break;
                }
            }
        }

        // Academic probation restricts eligibility for RPAG grants (Art. V Sec. 15-D)
        // until a passing grade is confirmed — applies to the benefit-granting types only;
        // audition/external-invitation/appeal aren't RPAG "grants" in the Manual's sense.
        if (in_array($typeCode, ['stipend', 'pathfit_exemption', 'bantog_recognition'], true)) {
            $stmt = $pdo->prepare("SELECT probation_status, probation_reason FROM performer_profiles WHERE user_id = :uid");
            $stmt->execute(['uid' => $user['user_id']]);
            $profileRow = $stmt->fetch();
            if ($profileRow && $profileRow['probation_status'] === 'Probation') {
                return $this->applicationUploadError($request, 'You are currently on academic probation and are not eligible for this benefit until a passing grade is confirmed (Art. V Sec. 15-D). ' . ($profileRow['probation_reason'] ?: ''));
            }
        }

        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
        $maxSize = 10 * 1024 * 1024; // 10MB per file
        $uploadedFiles = [];

        // Named, catalog-backed required/optional document slots (doc_cor, doc_grades, ...)
        $requirements = application_document_requirements()[$typeCode] ?? [];
        $missingLabels = [];
        foreach ($requirements as $docKey => $isRequired) {
            $field = 'doc_' . $docKey;
            $label = ARTEMIS_DOCUMENT_CATALOG[$docKey] ?? $docKey;
            $hasFile = !empty($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;

            if (!$hasFile) {
                if ($isRequired) {
                    $missingLabels[] = $label;
                }
                continue;
            }
            if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                return $this->applicationUploadError($request, "Failed to upload {$label}. Please try again.");
            }
            if ($_FILES[$field]['size'] > $maxSize) {
                return $this->applicationUploadError($request, "{$label} must be 10MB or smaller.");
            }
            $originalName = $_FILES[$field]['name'];
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                return $this->applicationUploadError($request, "{$label} must be a PDF or image (jpg, png).");
            }
            if (!upload_content_type_ok($_FILES[$field]['tmp_name'], $ext)) {
                return $this->applicationUploadError($request, "{$label} does not look like a valid PDF or image file.");
            }
            $uploadedFiles[] = [
                'tmp_name' => $_FILES[$field]['tmp_name'],
                'original' => $originalName,
                'ext' => $ext,
                'document_type' => $label,
            ];
        }

        if ($missingLabels) {
            return $this->applicationUploadError($request, 'Please upload the required document(s): ' . implode(', ', $missingLabels) . '.', showApplications: true);
        }

        // Generic catch-all "Other Supporting Document" attachments
        if (!empty($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
            $count = count($_FILES['documents']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['documents']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($_FILES['documents']['error'][$i] !== UPLOAD_ERR_OK) {
                    return $this->applicationUploadError($request, 'One of the files failed to upload. Please try again.');
                }
                if ($_FILES['documents']['size'][$i] > $maxSize) {
                    return $this->applicationUploadError($request, 'Each document must be 10MB or smaller.');
                }
                $originalName = $_FILES['documents']['name'][$i];
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    return $this->applicationUploadError($request, 'Only PDF or image (jpg, png) documents are allowed.');
                }
                if (!upload_content_type_ok($_FILES['documents']['tmp_name'][$i], $ext)) {
                    return $this->applicationUploadError($request, 'One of the files does not look like a valid PDF or image.');
                }
                $uploadedFiles[] = [
                    'tmp_name' => $_FILES['documents']['tmp_name'][$i],
                    'original' => $originalName,
                    'ext' => $ext,
                    'document_type' => 'Other Supporting Document',
                ];
            }
        }

        // Keep résumé and video evidence separate for advisory review.
        if ($typeCode === 'audition_recruitment') {
            $intelligenceService = app(AuditionIntelligenceService::class);
            $auditionSlots = [
                'audition_resume' => [
                    'label' => 'Unstructured Performer Résumé',
                    'required' => true,
                    'extensions' => ['pdf', 'docx', 'jpg', 'jpeg', 'png'],
                    'max' => 10 * 1024 * 1024,
                    'analysis_key' => 'resume',
                ],
                'audition_video' => [
                    'label' => $isMusicCall ? 'Music Audition Video' : 'Dance Audition Video',
                    'required' => $isDanceApplication,
                    'extensions' => ['mp4', 'mov'],
                    'max' => 100 * 1024 * 1024,
                    'analysis_key' => 'video',
                ],
            ];
            foreach ($auditionSlots as $field => $slot) {
                $hasFile = !empty($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                $download = null;
                if (!$hasFile && $slot['analysis_key'] === 'video' && $videoLink !== '') {
                    try {
                        $download = app(AuditionDriveVideo::class)->download($videoLink, $slot['max']);
                    } catch (RuntimeException $exception) {
                        return $this->applicationUploadError($request, $exception->getMessage(), showApplications: true);
                    }
                } elseif (!$hasFile) {
                    if ($slot['required']) {
                        return $this->applicationUploadError($request, $slot['label'].' is required for this audition application.', showApplications: true);
                    }
                    continue;
                }
                if ($hasFile && ($_FILES[$field]['error'] !== UPLOAD_ERR_OK || $_FILES[$field]['size'] > $slot['max'])) {
                    return $this->applicationUploadError($request, $slot['label'].' could not be uploaded or exceeds its size limit.', showApplications: true);
                }
                $originalName = $hasFile ? (string) $_FILES[$field]['name'] : '';
                $ext = $download['extension'] ?? strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $mediaPath = $download['path'] ?? $_FILES[$field]['tmp_name'];
                if (!in_array($ext, $slot['extensions'], true) || !upload_content_type_ok($mediaPath, $ext)) {
                    return $this->applicationUploadError($request, $slot['label'].' has an unsupported or invalid file type.', showApplications: true);
                }
                if ($slot['analysis_key'] === 'video') {
                    $auditionVideoAnalysis = $intelligenceService->inspectDanceVideo($mediaPath, false, $videoDiscipline, (string) ($auditionCall['selection_criteria'] ?? ''));
                    if (($auditionVideoAnalysis['duration'] ?? null) === null || (float) $auditionVideoAnalysis['duration'] <= 0) {
                        return $this->applicationUploadError($request, 'The performance video duration could not be verified. Upload a valid MP4 or MOV file.', showApplications: true);
                    }
                    $auditionVideoAnalysis['status'] = ReviewAuditionVideo::PENDING;
                    $auditionVideoAnalysis['findings']['aiScoringStatus'] = 'Pending';
                    $auditionVideoAnalysis['findings']['submittedSha256'] = hash_file('sha256', $mediaPath);
                    if ($videoLink !== '') {
                        $auditionVideoAnalysis['findings']['sourceUrl'] = $videoLink;
                    }
                }
                $uploadedFiles[] = [
                    'tmp_name' => $mediaPath,
                    'original' => $download === null ? $originalName : 'Audition video.'.$ext,
                    'ext' => $ext,
                    'document_type' => $slot['label'],
                    'analysis_key' => $slot['analysis_key'],
                    'temporary_stream' => $download['stream'] ?? null,
                ];
            }
        }

        $applicationCode = generate_application_code($pdo);

        $hoursClaimed = null;
        if ($typeCode === 'stipend' && trim((string) $request->input('hours_claimed', '')) !== '') {
            $hoursClaimed = max(0, (float) $request->input('hours_claimed'));
            // Sanity ceiling — Regular Training is weekly (Art. IV Sec. 10.c)
            // plus special trainings, so even a very active full year of RPAG
            // involvement shouldn't plausibly clear four digits. Catches
            // fat-fingered entries (e.g. an extra zero) before they reach the
            // auto-computed stipend amount on approval.
            if ($hoursClaimed > 1000) {
                return $this->applicationUploadError($request, 'Hours claimed looks unusually high — please double-check the number before submitting.');
            }
        }
        $bantogCategory = null;
        if ($typeCode === 'bantog_recognition') {
            $bantogCategory = trim($request->input('bantog_category', '')) !== '' ? trim($request->input('bantog_category')) : null;
        }
        $pathfitSubjectCode = null;
        $pathfitSection = null;
        $pathfitSemester = null;
        $pathfitAcademicYear = null;
        if ($typeCode === 'pathfit_exemption') {
            $pathfitSubjectCode = strtoupper(trim((string) $request->input('pathfit_subject_code', '')));
            $pathfitSection = trim((string) $request->input('pathfit_section', ''));
            $pathfitSemester = (string) $request->input('pathfit_semester', '');
            $pathfitAcademicYear = trim((string) $request->input('pathfit_academic_year', ''));
            if ($pathfitSubjectCode === '' || $pathfitSection === '' || !in_array($pathfitSemester, ['1st', '2nd', 'Summer'], true)
                || !preg_match('/^\d{4}-\d{4}$/', $pathfitAcademicYear)) {
                return $this->applicationUploadError($request, 'Enter the PATHFit subject code, section, semester, and academic year (for example, 2026-2027).');
            }
        }

        // Application-level duplicate guard. The generated unique key added by
        // the workflow-integrity migration repeats this check at database level
        // to close the race between simultaneous submissions.
        $duplicateSql = "SELECT application_code FROM applications
                         WHERE user_id = :user_id AND type_id = :type_id
                           AND status IN ('Pending','Under Review','Evaluation','Incomplete')";
        $duplicateParams = ['user_id' => $user['user_id'], 'type_id' => $typeId];
        if ($typeCode === 'audition_recruitment') {
            $duplicateSql .= ' AND audition_call_id = :audition_call_id AND talent_category_id = :talent_category_id';
            $duplicateParams['audition_call_id'] = $auditionCallId;
            $duplicateParams['talent_category_id'] = $talentCategoryId;
        } elseif ($typeCode === 'pathfit_exemption') {
            $duplicateSql .= ' AND pathfit_academic_year = :academic_year AND pathfit_semester = :semester';
            $duplicateParams['academic_year'] = $pathfitAcademicYear;
            $duplicateParams['semester'] = $pathfitSemester;
        }
        $stmt = $pdo->prepare($duplicateSql . ' LIMIT 1');
        $stmt->execute($duplicateParams);
        if ($existingCode = $stmt->fetchColumn()) {
            return $this->applicationUploadError($request, "You already have an active equivalent application ({$existingCode}). Continue that workflow instead of submitting a duplicate.", status: 409);
        }

        $ownsTransaction = !$pdo->inTransaction();
        $movedPaths = [];
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO applications (application_code, user_id, type_id, audition_call_id, talent_category_id, pathfit_subject_code, pathfit_section, pathfit_semester, pathfit_academic_year, status, current_stage, details, hours_claimed, bantog_category)
                 VALUES (:code, :user_id, :type_id, :audition_call_id, :talent_category_id, :pathfit_subject_code, :pathfit_section, :pathfit_semester, :pathfit_academic_year, "Pending", 1, :details, :hours_claimed, :bantog_category)'
            );
            $stmt->execute([
                'code' => $applicationCode,
                'user_id' => $user['user_id'],
                'type_id' => $typeId,
                'audition_call_id' => $auditionCallId,
                'talent_category_id' => $talentCategoryId,
                'pathfit_subject_code' => $pathfitSubjectCode,
                'pathfit_section' => $pathfitSection,
                'pathfit_semester' => $pathfitSemester,
                'pathfit_academic_year' => $pathfitAcademicYear,
                'details' => $details !== '' ? $details : null,
                'hours_claimed' => $hoursClaimed,
                'bantog_category' => $bantogCategory,
            ]);
            $applicationId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO application_status_history (application_id, stage, status, remarks, changed_by)
                 VALUES (:app_id, 1, "Pending", "Application submitted.", :user_id)'
            );
            $stmt->execute(['app_id' => $applicationId, 'user_id' => $user['user_id']]);

            $auditionDocumentIds = [];
            $auditionStoredPaths = [];
            if ($uploadedFiles) {
                $destDir = artemis_upload_root() . '/' . $user['user_id'] . '/' . $applicationCode;
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0775, true);
                }
                $docStmt = $pdo->prepare(
                    'INSERT INTO application_documents (application_id, document_type, file_name, file_path, file_type)
                     VALUES (:app_id, :document_type, :file_name, :file_path, :file_type)'
                );
                foreach ($uploadedFiles as $file) {
                    // Random filename on disk (original name is kept separately in the DB for
                    // display) — avoids path traversal / collisions from user-supplied filenames.
                    $safeName = bin2hex(random_bytes(8)) . '.' . $file['ext'];
                    $destPath = $destDir . '/' . $safeName;
                    $movedPaths[] = $destPath;
                    $temporaryStream = $file['temporary_stream'] ?? null;
                    $stored = $temporaryStream === null
                        ? move_uploaded_file($file['tmp_name'], $destPath)
                        : copy($file['tmp_name'], $destPath);
                    if ($temporaryStream !== null) {
                        fclose($temporaryStream);
                    }
                    if (!$stored) {
                        throw new RuntimeException('Failed to store application evidence.');
                    }
                    $relativePath = 'uploads/documents/' . $user['user_id'] . '/' . $applicationCode . '/' . $safeName;
                    $docStmt->execute([
                        'app_id' => $applicationId,
                        'document_type' => $file['document_type'],
                        'file_name' => $file['original'],
                        'file_path' => $relativePath,
                        'file_type' => $file['ext'],
                    ]);
                    if (!empty($file['analysis_key'])) {
                        $auditionDocumentIds[$file['analysis_key']] = (int) $pdo->lastInsertId();
                        $auditionStoredPaths[$file['analysis_key']] = $destPath;
                    }
                }
            }

            // Audition/Recruitment applications also declare (or update) the student's performer profile.
            if ($typeCode === 'audition_recruitment') {
                $stmt = $pdo->prepare('SELECT profile_id, photo_path FROM performer_profiles WHERE user_id = :uid');
                $stmt->execute(['uid' => $user['user_id']]);
                $profile = $stmt->fetch();
                $profileId = $profile['profile_id'] ?? null;

                if (!$profileId) {
                    $stmt = $pdo->prepare('INSERT INTO performer_profiles (user_id, bio) VALUES (:uid, :bio)');
                    $stmt->execute(['uid' => $user['user_id'], 'bio' => $portfolioNote !== '' ? $portfolioNote : null]);
                    $profileId = (int) $pdo->lastInsertId();
                } elseif ($portfolioNote !== '') {
                    $stmt = $pdo->prepare('UPDATE performer_profiles SET bio = :bio WHERE profile_id = :pid');
                    $stmt->execute(['bio' => $portfolioNote, 'pid' => $profileId]);
                }

                $profileTalentStmt = $pdo->prepare(
                    'INSERT INTO performer_talents (profile_id, category_id, proficiency_level)
                     VALUES (:pid, :cid, :level)
                     ON DUPLICATE KEY UPDATE proficiency_level = VALUES(proficiency_level)'
                );
                $declarationStmt = $pdo->prepare(
                    'INSERT INTO application_talent_declarations (application_id, category_id, proficiency_level, is_primary, source)
                     VALUES (:aid, :cid, :level, :primary, "Student Declared")'
                );
                foreach ($talentDeclarations as $declaration) {
                    $profileTalentStmt->execute(['pid' => $profileId, 'cid' => $declaration['category_id'], 'level' => $declaration['proficiency_level']]);
                    $declarationStmt->execute([
                        'aid' => $applicationId,
                        'cid' => $declaration['category_id'],
                        'level' => $declaration['proficiency_level'],
                        'primary' => $declaration['is_primary'],
                    ]);
                }

                $intelligenceService = app(AuditionIntelligenceService::class);
                $resume = isset($auditionStoredPaths['resume'])
                    ? $intelligenceService->analyzeResume($auditionStoredPaths['resume'], $auditionCategories, $portfolioNote)
                    : ['status' => 'Resume not supplied', 'findings' => ['signals' => []], 'engine' => 'local-evidence-v1', 'modelVersion' => null, 'confidence' => null];
                $video = $auditionVideoAnalysis ?? ['status' => 'Not Applicable', 'duration' => null, 'findings' => null];
                if ($request->boolean('performer_identity_consent') && isset($video['findings'])) {
                    $video['findings'] = PerformerIdentityCheck::recordStudentConsent(
                        (int) $user['user_id'], $profile['photo_path'] ?? null, $video['findings']
                    );
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO audition_intelligence_assessments
                     (application_id,resume_document_id,dance_video_document_id,consent_at,resume_status,resume_findings,video_status,video_duration_seconds,video_findings,system_recommendation,confidence,engine,model_version,human_decision_required,analyzed_at)
                     VALUES (:aid,:resume,:video,CURRENT_TIMESTAMP,:resume_status,:resume_findings,:video_status,:duration,:video_findings,:recommendation,:confidence,:engine,:model_version,1,CURRENT_TIMESTAMP)'
                );
                $stmt->execute([
                    'aid' => $applicationId,
                    'resume' => $auditionDocumentIds['resume'] ?? null,
                    'video' => $auditionDocumentIds['video'] ?? null,
                    'resume_status' => $resume['status'],
                    'resume_findings' => json_encode($resume['findings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'video_status' => $video['status'],
                    'duration' => $video['duration'] ?? null,
                    'video_findings' => isset($video['findings']) ? json_encode($video['findings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    'recommendation' => $video['status'],
                    'confidence' => $resume['confidence'],
                    'engine' => $resume['engine'],
                    'model_version' => $resume['modelVersion'],
                ]);
                if ($auditionVideoAnalysis !== null) {
                    // The database queue uses this same connection and commits with the assessment.
                    Queue::connection('audition-video')->push(new ReviewAuditionVideo($applicationId));
                }
            }

            if ($ownsTransaction) $pdo->commit();
        } catch (Exception $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            foreach ($movedPaths as $movedPath) {
                if (is_file($movedPath)) @unlink($movedPath);
            }
            error_log('apply_action: ' . $e->getMessage());
            return $this->applicationUploadError($request, 'Something went wrong while submitting your application. Please try again.', status: 500);
        }

        flash_set('success', "Application {$applicationCode} submitted successfully. You can track its progress on your dashboard.");
        if ($request->expectsJson()) {
            return response()->json(['submitted' => true], 201);
        }
        return redirect()->route('student.dashboard', ['tab' => 'applications']);
    }

    private function applicationUploadError(Request $request, string $message, int $status = 422, bool $showApplications = false)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        flash_set('error', $message);
        return redirect()->route('student.dashboard', $showApplications ? ['tab' => 'applications'] : []);
    }

    /** review_application_action.php (JSON, role:admin via route middleware) */
    public function review(Request $request)
    {
        $input = $request->json()->all() ?: [];

        $applicationId = (int) ($input['application_id'] ?? 0);
        $action = $input['action'] ?? '';
        $remarks = trim($input['remarks'] ?? '');
        $decisionReference = trim((string) ($input['decision_reference'] ?? ''));
        $decisionDate = trim((string) ($input['decision_date'] ?? ''));

        if (!in_array($action, ['advance', 'approve', 'reject', 'request_correction', 'remark', 'score', 'update_benefit', 'pathfit_qualify', 'pathfit_note', 'pathfit_request_evidence', 'pathfit_transmit_grade'], true)) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }
        if ($action !== 'update_benefit' && $applicationId <= 0) {
            return response()->json(['error' => 'Invalid request.'], 400);
        }
        if ($action === 'reject' && $remarks === '') {
            return response()->json(['error' => 'Remarks are required to reject an application.'], 422);
        }
        if ($action === 'remark' && $remarks === '') {
            return response()->json(['error' => 'Remark text is required.'], 422);
        }
        if ($action === 'request_correction' && $remarks === '') {
            return response()->json(['error' => 'Describe the document or information the student must correct.'], 422);
        }
        if ($request->boolean('practice')) {
            return response()->json(['error' => 'This application link has been retired. Open the application from the register.'], 404);
        }
        $pdo = getDB();
        $reviewer = current_user();
        if (($reviewer['role'] ?? null) !== 'admin') {
            return response()->json(['error' => 'Only OCA can review applications.'], 403);
        }

        if ($action === 'update_benefit') {
            $benefitId = (int) ($input['benefit_id'] ?? 0);
            $amount = ($input['amount'] ?? '') !== '' ? round((float) $input['amount'], 2) : null;
            $grade = ($input['grade'] ?? '') !== '' ? round((float) $input['grade'], 2) : null;
            $semester = in_array($input['semester'] ?? '', ['1st', '2nd', 'Summer'], true) ? $input['semester'] : null;
            $status = in_array($input['status'] ?? '', ['Active', 'Expired', 'Revoked'], true) ? $input['status'] : 'Active';

            if ($benefitId <= 0) {
                return response()->json(['error' => 'Invalid benefit record.'], 400);
            }

            $stmt = $pdo->prepare(
                'UPDATE benefit_records SET amount = :amount, grade = :grade, semester = :semester, status = :status WHERE benefit_id = :id'
            );
            $stmt->execute(['amount' => $amount, 'grade' => $grade, 'semester' => $semester, 'status' => $status, 'id' => $benefitId]);
            return response()->json(['success' => true]);
        }

        $stmt = $pdo->prepare('SELECT a.*, t.code AS type_code, u.graduation_archived_at FROM applications a
            JOIN application_types t ON t.type_id = a.type_id JOIN users u ON u.user_id = a.user_id WHERE a.application_id = :id');
        $stmt->execute(['id' => $applicationId]);
        $app = $stmt->fetch();

        if (!$app) {
            return response()->json(['error' => 'Application not found.'], 404);
        }
        if ($app['status'] === 'Archived') {
            return response()->json(['error' => 'Archived applications are read-only.'], 409);
        }
        if ($app['graduation_archived_at'] !== null) {
            return response()->json(['error' => 'This application belongs to a student in the graduation archive.'], 409);
        }
        if ($app['type_code'] === 'pathfit_exemption' && $action === 'advance') {
            return response()->json(['error' => 'Use the PATHFit qualification and evidence actions to continue.'], 422);
        }

        if ($app['type_code'] === 'appeal_admission') {
            return response()->json([
                'error' => 'This is a historical Student Artist admission record and is read-only. New Admission Appeals use the prospective-applicant workflow.',
            ], 409);
        }

        if ($app['type_code'] === 'audition_recruitment'
            && in_array($action, ['advance', 'approve', 'reject', 'request_correction'], true)
            && (int) ($input['video_revision'] ?? 1) !== (int) $app['audition_video_revision']) {
            return response()->json(['error' => 'A replacement video was submitted. Reload the application to review the current video.'], 409);
        }

        // Opening a submitted record is a routine ownership action. Audition
        // transitions are also evidenced by the structured evaluator assignment
        // and rating records, so they do not require duplicate free-text notes.
        if ($action === 'advance'
            && (int) $app['current_stage'] > 1
            && $app['type_code'] !== 'audition_recruitment'
            && $remarks === '') {
            return response()->json(['error' => 'Record the OCA review basis or documentary reference before moving to the next assessment stage.'], 422);
        }

        // OCA owns the progression of regular Student Artist applications. Other
        // participants may contribute evidence, ratings, or recommendations, but
        // a final approval may only be recorded after OCA has moved the record
        // through the controlled review stages. PATHFit keeps its dedicated
        // faculty-owned evidence and decision workflow below.
        if ($app['type_code'] !== 'pathfit_exemption') {
            if ($app['type_code'] !== 'audition_recruitment' && $action === 'approve' && (int) $app['current_stage'] !== 4) {
                return response()->json(['error' => 'OCA must complete each review stage before recording final approval.'], 409);
            }
            if ($app['type_code'] === 'audition_recruitment'
                && in_array($action, ['approve', 'reject'], true)
                && (int) $app['current_stage'] !== 4) {
                return response()->json(['error' => 'Accepted or Not Accepted may only be recorded at the OCA Decision stage.'], 409);
            }
            if ($app['type_code'] !== 'audition_recruitment' && $action === 'reject' && (int) $app['current_stage'] < 2) {
                return response()->json(['error' => 'Begin the OCA review before recording a rejection.'], 409);
            }
            if (in_array($action, ['approve', 'reject'], true) && $remarks === '') {
                return response()->json([
                    'error' => $app['type_code'] === 'audition_recruitment'
                        ? 'Record the panel deliberation or result reference before release.'
                        : 'Record the OCA decision basis or official reference.',
                ], 422);
            }
            if (in_array($action, ['approve', 'reject'], true)) {
                if ($decisionReference === '') {
                    return response()->json(['error' => 'Record the official OCA decision or release reference.'], 422);
                }
                $parsedDecisionDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $decisionDate);
                if (!$parsedDecisionDate || $parsedDecisionDate->format('Y-m-d') !== $decisionDate) {
                    return response()->json(['error' => 'Record a valid decision date.'], 422);
                }
                if ($decisionDate > date('Y-m-d')) {
                    return response()->json(['error' => 'The decision date cannot be in the future.'], 422);
                }
            }
        }

        if ($action === 'request_correction') {
            if ($reviewer['role'] !== 'admin') {
                return response()->json(['error' => 'Only the OCA Administrator may return an application for correction.'], 403);
            }
            $kind = $input['correction_kind'] ?? 'documents';
            if (!in_array($kind, ['documents', 'audition_video'], true)
                || ($kind === 'audition_video' && $app['type_code'] !== 'audition_recruitment')) {
                return response()->json(['error' => 'Select a valid correction type for this application.'], 422);
            }
            $replaceVideo = $kind === 'audition_video';
            if ($app['type_code'] === 'pathfit_exemption') {
                return response()->json(['error' => 'Use the dedicated PATHFit evidence-request workflow for PATHFit applications.'], 422);
            }
            if (in_array($app['status'], ['Approved', 'Rejected'], true)) {
                return response()->json(['error' => 'This application already has a final decision.'], 409);
            }
            if ($app['status'] === 'Incomplete') {
                return response()->json(['error' => 'This application is already awaiting student corrections.'], 409);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE applications SET status='Incomplete',reviewed_by=:reviewer,remarks=:remarks,decided_at=NULL,audition_video_correction_requested=:video WHERE application_id=:id AND status=:status AND current_stage=:stage AND audition_video_revision=:revision");
                $stmt->execute([
                    'reviewer' => $reviewer['user_id'], 'remarks' => $remarks, 'video' => (int) $replaceVideo,
                    'id' => $applicationId, 'status' => $app['status'], 'stage' => $app['current_stage'], 'revision' => $app['audition_video_revision'],
                ]);
                if ($stmt->rowCount() !== 1) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'This application has changed. Reload it and try again.'], 409);
                }
                $stmt = $pdo->prepare("INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by,event_code) VALUES (:app,:stage,'Incomplete',:remarks,:actor,:event)");
                $stmt->execute([
                    'app' => $applicationId, 'stage' => $app['current_stage'],
                    'remarks' => 'Corrections requested by OCA: ' . $remarks, 'actor' => $reviewer['user_id'],
                    'event' => $replaceVideo ? ARTEMIS_AUDITION_VIDEO_CORRECTION_REQUESTED : null,
                ]);
                if ($ownsTransaction) $pdo->commit();
            } catch (Exception $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('request_application_correction: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to return the application for correction.'], 500);
            }

            $this->emailApplicationStudent(
                $pdo,
                $applicationId,
                'Application correction required',
                '<p>OCA returned your application for correction.</p><p><strong>Required correction:</strong> ' . nl2br(e($remarks)) . '</p><p>Open the Applications tab in your ARTEMIS Student Dashboard and ' . ($replaceVideo ? 'upload a replacement video to the same application.' : 'upload the corrected evidence and resubmit.') . '</p>'
            );

            return response()->json(['success' => true, 'status' => 'Incomplete', 'stage' => (int) $app['current_stage'], 'remarks' => $remarks]);
        }

        if ($app['status'] === 'Incomplete' && $action !== 'remark') {
            return response()->json(['error' => 'This application is awaiting corrections from the student.'], 409);
        }

        if ($action === 'pathfit_request_evidence') {
            if ($app['type_code'] !== 'pathfit_exemption') {
                return response()->json(['error' => 'Additional-evidence requests are only available for PATHFit exemption applications.'], 422);
            }
            if (in_array($app['status'], ['Approved', 'Rejected'], true)) {
                return response()->json(['error' => 'This application already has a final decision.'], 409);
            }
            if (!in_array((int) $app['current_stage'], [3, 4], true)) {
                return response()->json(['error' => 'Additional end-of-semester evidence may only be requested during final evidence review.'], 409);
            }
            if ($remarks === '') {
                return response()->json(['error' => 'Describe the additional evidence the student must submit.'], 422);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE applications SET status='Under Review',current_stage=2,reviewed_by=:reviewer,remarks=:remarks WHERE application_id=:id AND status=:previous_status AND current_stage=:previous_stage");
                $stmt->execute(['reviewer' => $reviewer['user_id'], 'remarks' => $remarks, 'id' => $applicationId,
                    'previous_status' => $app['status'], 'previous_stage' => $app['current_stage']]);
                if ($stmt->rowCount() !== 1) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'The PATHFit request changed. Reopen it before requesting evidence.'], 409);
                }
                $stmt = $pdo->prepare("INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,2,'Under Review',:remarks,:actor)");
                $stmt->execute(['app' => $applicationId, 'remarks' => 'Additional evidence requested: ' . $remarks, 'actor' => $reviewer['user_id']]);
                if ($ownsTransaction) $pdo->commit();
            } catch (Exception $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('pathfit_request_evidence: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to request additional evidence.'], 500);
            }

            $this->emailPathfitStudent($pdo, $applicationId, 'Additional PATHFit evidence required',
                '<p>OCA requested additional end-of-semester evidence.</p><p><strong>Required follow-up:</strong> ' . nl2br(e($remarks)) . '</p><p>Log in to ARTEMIS and submit the requested evidence from your Applications tab.</p>');
            return response()->json(['success' => true, 'status' => 'Under Review', 'stage' => 2]);
        }

        if ($action === 'pathfit_transmit_grade') {
            if ($app['type_code'] !== 'pathfit_exemption' || $app['status'] !== 'Approved') {
                return response()->json(['error' => 'Only an approved PATHFit exemption grade can be marked as transmitted.'], 409);
            }
            if (($app['pathfit_grade_transmittal_status'] ?? 'Not Ready') === 'Transmitted') {
                return response()->json(['error' => 'This PATHFit grade has already been transmitted.'], 409);
            }
            if ($remarks === '') {
                return response()->json(['error' => 'Record the grade-transmittal reference or recipient.'], 422);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE applications SET pathfit_grade_transmittal_status='Transmitted',pathfit_grade_transmitted_at=NOW(),reviewed_by=:reviewer WHERE application_id=:id AND status='Approved' AND pathfit_grade_transmittal_status <> 'Transmitted'");
                $stmt->execute(['reviewer' => $reviewer['user_id'], 'id' => $applicationId]);
                if ($stmt->rowCount() !== 1) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'The grade transmittal changed. Reopen the application to see its current status.'], 409);
                }
                $stmt = $pdo->prepare("INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,5,'Approved',:remarks,:actor)");
                $stmt->execute(['app' => $applicationId, 'remarks' => 'Grade 1.00 transmitted: ' . $remarks, 'actor' => $reviewer['user_id']]);
                if ($ownsTransaction) $pdo->commit();
            } catch (Exception $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('pathfit_transmit_grade: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to record the grade transmittal.'], 500);
            }

            return response()->json(['success' => true, 'transmittalStatus' => 'Transmitted']);
        }

        if ($action === 'pathfit_note') {
            if ($app['type_code'] !== 'pathfit_exemption') {
                return response()->json(['error' => 'PATHFit workflow notes may only be added to PATHFit exemption requests.'], 422);
            }
            if (in_array($app['status'], ['Approved', 'Rejected'], true)) {
                return response()->json(['error' => 'This application already has a final decision.'], 409);
            }
            if ($remarks === '') {
                return response()->json(['error' => 'Enter the details that should be recorded.'], 422);
            }
            $noteType = (string) ($input['note_type'] ?? 'follow_up');
            $noteLabels = [
                'oca_consultation' => 'OCA consultation',
                'follow_up' => 'Evidence follow-up',
                'grade_withheld' => 'Grade release withheld pending requirements',
            ];
            if (!isset($noteLabels[$noteType])) {
                return response()->json(['error' => 'Select a valid PATHFit workflow note type.'], 422);
            }
            $recordedNote = $noteLabels[$noteType] . ': ' . $remarks;
            $stmt = $pdo->prepare('INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,:stage,:status,:remarks,:actor)');
            $stmt->execute(['app' => $applicationId, 'stage' => $app['current_stage'], 'status' => $app['status'], 'remarks' => $recordedNote, 'actor' => $reviewer['user_id']]);
            return response()->json(['success' => true, 'note' => $recordedNote]);
        }

        if ($action === 'remark') {
            $stmt = $pdo->prepare('UPDATE applications SET remarks = :remarks WHERE application_id = :id');
            $stmt->execute(['remarks' => $remarks, 'id' => $applicationId]);

            $stmt = $pdo->prepare(
                'INSERT INTO application_status_history (application_id, stage, status, remarks, changed_by)
                 VALUES (:app_id, :stage, :status, :remarks, :changed_by)'
            );
            $stmt->execute([
                'app_id' => $applicationId,
                'stage' => $app['current_stage'],
                'status' => $app['status'],
                'remarks' => $remarks,
                'changed_by' => $reviewer['user_id'],
            ]);

            return response()->json(['success' => true, 'remarks' => $remarks]);
        }

        if ($action === 'score') {
            if ($app['type_code'] !== 'bantog_recognition') {
                return response()->json(['error' => 'BANTOG scores may only be recorded for BANTOG applications.'], 422);
            }
            if (in_array($app['status'], ['Approved', 'Rejected'], true)) {
                return response()->json(['error' => 'This application already has a final decision.'], 409);
            }
            $training = filter_var($input['score_training'] ?? null, FILTER_VALIDATE_INT);
            $production = filter_var($input['score_production'] ?? null, FILTER_VALIDATE_INT);
            $award = filter_var($input['score_award'] ?? null, FILTER_VALIDATE_INT);
            if ($training === false || $production === false || $award === false || $training < 0 || $training > 20 || $production < 0 || $production > 40 || $award < 0 || $award > 40) {
                return response()->json(['error' => 'Scores must be within range: Training/Seminar 0-20, Production/Presentation 0-40, Award Achieved 0-40.'], 422);
            }

            // Final honor granted by the evaluation committee (Art. VIII Sec. 26) —
            // distinct from bantog_category, which is only the discipline the
            // applicant applied under. Must be one of the official award titles,
            // an empty string clears a previously-set award.
            $awardTitle = trim((string) ($input['award_title'] ?? ''));
            $knownTitles = array_merge(...array_values(ARTEMIS_BANTOG_AWARDS));
            if ($awardTitle !== '' && !in_array($awardTitle, $knownTitles, true)) {
                return response()->json(['error' => 'Unrecognized award title.'], 422);
            }

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                // Lock the application so scoring and the OCA final decision cannot race.
                $stmt = $pdo->prepare('SELECT status,current_stage,bantog_score_training,bantog_score_production,bantog_score_award,bantog_award_title FROM applications WHERE application_id=:id FOR UPDATE');
                $stmt->execute(['id' => $applicationId]);
                $previous = $stmt->fetch();
                if (in_array($previous['status'], ['Approved', 'Rejected'], true)) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'This application already has a final decision.'], 409);
                }
                $stmt = $pdo->prepare(
                    'UPDATE applications SET bantog_score_training = :training, bantog_score_production = :production, bantog_score_award = :award, bantog_award_title = :award_title WHERE application_id = :id'
                );
                $stmt->execute(['training' => $training, 'production' => $production, 'award' => $award, 'award_title' => $awardTitle !== '' ? $awardTitle : null, 'id' => $applicationId]);
                $before = json_encode([
                    'training' => $previous['bantog_score_training'], 'production' => $previous['bantog_score_production'],
                    'award' => $previous['bantog_score_award'], 'title' => $previous['bantog_award_title'],
                ], JSON_UNESCAPED_UNICODE);
                $after = json_encode(['training' => $training, 'production' => $production, 'award' => $award, 'title' => $awardTitle ?: null], JSON_UNESCAPED_UNICODE);
                $stmt = $pdo->prepare('INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:id,:stage,:status,:remarks,:actor)');
                $stmt->execute([
                    'id' => $applicationId, 'stage' => $previous['current_stage'], 'status' => $previous['status'],
                    'remarks' => 'OCA BANTOG score recorded. Previous: '.$before.'. Updated: '.$after.'. Total: '.($training + $production + $award).'/100.',
                    'actor' => $reviewer['user_id'],
                ]);
                $historyId = (int) $pdo->lastInsertId();
                $stmt = $pdo->prepare('SELECT h.stage,h.status,h.remarks,h.changed_at,CONCAT(u.first_name," ",u.last_name) AS actor FROM application_status_history h LEFT JOIN users u ON u.user_id=h.changed_by WHERE h.history_id=:id');
                $stmt->execute(['id' => $historyId]);
                $scoreHistory = $stmt->fetch();
                if ($ownsTransaction) $pdo->commit();
            } catch (Exception $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                report($e);
                return response()->json(['error' => 'Failed to save the BANTOG score. Please try again.'], 500);
            }
            return response()->json([
                'success' => true, 'total' => $training + $production + $award, 'awardTitle' => $awardTitle !== '' ? $awardTitle : null,
                'historyEntry' => ['stage' => (int) $scoreHistory['stage'], 'status' => $scoreHistory['status'], 'remarks' => $scoreHistory['remarks'], 'actor' => $scoreHistory['actor'], 'at' => $scoreHistory['changed_at']],
            ]);
        }

        if (in_array($app['status'], ['Approved', 'Rejected'], true)) {
            return response()->json(['error' => 'This application already has a final decision.'], 409);
        }

        if ($action === 'pathfit_qualify') {
            if ($app['type_code'] !== 'pathfit_exemption') {
                return response()->json(['error' => 'Initial qualification is only available for PATHFit exemption requests.'], 422);
            }
            if ((int) $app['current_stage'] !== 1) {
                return response()->json(['error' => 'This request is no longer at the initial qualification stage.'], 409);
            }
            if ($remarks === '') {
                return response()->json(['error' => 'Record an OCA assessment note before confirming initial qualification.'], 422);
            }

            $docTypes = $this->applicationDocumentTypes($pdo, $applicationId);
            $missing = $this->missingPathfitDocuments($docTypes, ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS);
            if ($missing) {
                return response()->json(['error' => 'Initial evidence is incomplete. Missing: ' . implode(', ', $missing) . '.'], 422);
            }

            $missingFinal = $this->missingPathfitDocuments($docTypes, ARTEMIS_PATHFIT_FINAL_DOCUMENT_KEYS);
            $newStage = $missingFinal ? 2 : 3;
            $newStatus = $missingFinal ? 'Under Review' : 'Evaluation';

            $ownsTransaction = !$pdo->inTransaction();
            if ($ownsTransaction) $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE applications SET status=:status, current_stage=:stage, reviewed_by=:reviewer, remarks=:remarks WHERE application_id=:id AND status=:previous_status AND current_stage=1');
                $stmt->execute(['status' => $newStatus, 'stage' => $newStage, 'reviewer' => $reviewer['user_id'], 'remarks' => $remarks, 'id' => $applicationId,
                    'previous_status' => $app['status']]);
                if ($stmt->rowCount() !== 1) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json(['error' => 'The PATHFit request changed. Reopen it before confirming qualification.'], 409);
                }
                $stmt = $pdo->prepare('INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,:stage,:status,:remarks,:actor)');
                $stmt->execute(['app' => $applicationId, 'stage' => $newStage, 'status' => $newStatus, 'remarks' => 'Initial qualification recorded. ' . $remarks, 'actor' => $reviewer['user_id']]);
                if ($ownsTransaction) $pdo->commit();
            } catch (Exception $e) {
                if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
                error_log('pathfit_initial_qualification: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to record initial qualification.'], 500);
            }

            return response()->json(['success' => true, 'status' => $newStatus, 'stage' => $newStage]);
        }

        $panelCompletion = null;
        if ($app['type_code'] === 'audition_recruitment' && in_array($action, ['approve', 'reject'], true)) {
            $panelCompletion = audition_evaluation_completion($pdo, $applicationId);
            if (!$panelCompletion['complete']) {
                return response()->json(['error' => $panelCompletion['message'], 'panelCompletion' => $panelCompletion], 422);
            }
        }

        $stipendDisbursement = null;
        if ($action === 'approve') {
            if ($app['type_code'] === 'pathfit_exemption') {
                if ((int) $app['current_stage'] < 3) {
                    return response()->json(['error' => 'Complete initial qualification and the end-of-semester evidence review before granting the exemption.'], 422);
                }
                if ($remarks === '') {
                    return response()->json(['error' => 'Record the OCA decision basis before granting the exemption.'], 422);
                }
                $docTypes = $this->applicationDocumentTypes($pdo, $applicationId);
                $missing = $this->missingPathfitDocuments($docTypes, array_merge(ARTEMIS_PATHFIT_INITIAL_DOCUMENT_KEYS, ARTEMIS_PATHFIT_FINAL_DOCUMENT_KEYS));
                if ($missing) {
                    return response()->json(['error' => 'Required PATHFit evidence is incomplete. Missing: ' . implode(', ', $missing) . '.'], 422);
                }
            } elseif ($app['type_code'] === 'bantog_recognition') {
                foreach (['bantog_score_training' => 20, 'bantog_score_production' => 40, 'bantog_score_award' => 40] as $field => $maximum) {
                    if ($app[$field] === null || $app[$field] < 0 || $app[$field] > $maximum) {
                        return response()->json(['error' => 'Record all three BANTOG evaluation scores before OCA approves the application.'], 422);
                    }
                }
            }
        }

        // Reject a duplicate benefit as a controlled workflow conflict before
        // the application update transaction begins. The database unique key
        // remains the final race-condition guard, but surfacing its raw PDO
        // exception as a generic 500 leaves OCA without an actionable reason.
        $benefitTypeByApplication = [
            'stipend' => 'Stipend',
            'pathfit_exemption' => 'PATHFit Exemption',
            'bantog_recognition' => 'BANTOG Recognition',
        ];
        if ($action === 'approve' && isset($benefitTypeByApplication[$app['type_code']])) {
            $month = (int) date('n');
            $year = (int) date('Y');
            $benefitAcademicYear = $month >= 6 ? "{$year}-" . ($year + 1) : ($year - 1) . "-{$year}";
            $benefitSemester = null;
            if ($app['type_code'] === 'pathfit_exemption' && !empty($app['pathfit_academic_year'])) {
                $benefitAcademicYear = $app['pathfit_academic_year'];
                $benefitSemester = $app['pathfit_semester'] ?: null;
            }
            $stmt = $pdo->prepare(
                'SELECT benefit_id FROM benefit_records
                 WHERE user_id=:user_id AND benefit_type=:benefit_type AND academic_year=:academic_year
                   AND status="Active"
                   AND ((semester IS NULL AND :semester_null IS NULL) OR semester=:semester)
                 LIMIT 1'
            );
            $stmt->execute([
                'user_id' => $app['user_id'],
                'benefit_type' => $benefitTypeByApplication[$app['type_code']],
                'academic_year' => $benefitAcademicYear,
                'semester_null' => $benefitSemester,
                'semester' => $benefitSemester,
            ]);
            if ($stmt->fetchColumn()) {
                return response()->json([
                    'error' => sprintf(
                        'This student already has an active %s record for %s%s. Record a rejection or review the existing benefit instead of creating a duplicate.',
                        $benefitTypeByApplication[$app['type_code']],
                        $benefitAcademicYear,
                        $benefitSemester ? ' · ' . $benefitSemester . ' Semester' : ''
                    ),
                ], 409);
            }
        }

        $stageStatusMap = [2 => 'Under Review', 3 => 'Evaluation', 4 => 'Evaluation'];

        if ($action === 'advance') {
            if ($app['current_stage'] >= 4) {
                return response()->json(['error' => 'Application is already at the final review stage. Use Approve or Reject.'], 409);
            }
            if ($app['type_code'] === 'audition_recruitment' && (int) $app['current_stage'] === 2) {
                if (empty($app['audition_call_id'])) {
                    return response()->json(['error' => 'Link this application to an audition call before assigning an evaluator.'], 422);
                }
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM audition_call_evaluators WHERE audition_call_id = :id');
                $stmt->execute(['id' => $app['audition_call_id']]);
                $panelCompletion = audition_evaluation_completion($pdo, $applicationId);
                if ((int) $stmt->fetchColumn() < 1 && !isset($panelCompletion['automaticScore'])) {
                    return response()->json(['error' => 'Select at least one active trainer/evaluator before moving this application to Trainer Evaluation.'], 422);
                }
            }
            if ($app['type_code'] === 'audition_recruitment' && (int) $app['current_stage'] === 3) {
                $panelCompletion = audition_evaluation_completion($pdo, $applicationId);
                if (!$panelCompletion['complete']) {
                    return response()->json(['error' => $panelCompletion['message'], 'panelCompletion' => $panelCompletion], 422);
                }
            }
            $newStage = $app['current_stage'] + 1;
            $newStatus = $stageStatusMap[$newStage] ?? $app['status'];
            $decidedAt = null;
        } else {
            $newStage = 5;
            $newStatus = $action === 'approve' ? 'Approved' : 'Rejected';
            $decidedAt = date('Y-m-d H:i:s');
        }

        $historyRemarks = $remarks;
        if ($historyRemarks === '' && $action === 'advance') {
            $historyRemarks = match (true) {
                (int) $app['current_stage'] === 1 => 'OCA review started.',
                $app['type_code'] === 'audition_recruitment' && (int) $app['current_stage'] === 2
                    => isset($panelCompletion['automaticScore']) ? 'Automatic score available for evaluation.' : 'Assigned evaluator confirmed.',
                $app['type_code'] === 'audition_recruitment' && (int) $app['current_stage'] === 3
                    => isset($panelCompletion['automaticScore']) ? $panelCompletion['message'] : 'Evaluator evidence reviewed. Moved to OCA Decision.',
                default => null,
            };
        }

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status,current_stage,audition_video_revision,bantog_score_training,bantog_score_production,bantog_score_award,bantog_award_title FROM applications WHERE application_id=:id FOR UPDATE');
            $stmt->execute(['id' => $applicationId]);
            $locked = $stmt->fetch();
            $changed = $locked['status'] !== $app['status'] || (int) $locked['current_stage'] !== (int) $app['current_stage']
                || (int) $locked['audition_video_revision'] !== (int) $app['audition_video_revision'];
            if ($app['type_code'] === 'bantog_recognition') {
                foreach (['bantog_score_training', 'bantog_score_production', 'bantog_score_award', 'bantog_award_title'] as $field) {
                    if ($locked[$field] !== $app[$field]) $changed = true;
                }
            }
            if ($changed) {
                if ($ownsTransaction) $pdo->rollBack();
                return response()->json(['error' => 'This application changed during review. Reload the record before saving your decision.'], 409);
            }
            if ($action === 'approve' && $app['type_code'] === 'stipend') {
                $stmt = $pdo->prepare('SELECT * FROM stipend_disbursements WHERE application_id=:application FOR UPDATE');
                $stmt->execute(['application' => $applicationId]);
                $stipendDisbursement = $stmt->fetch();
                if (!$stipendDisbursement
                    || !in_array($stipendDisbursement['status'], ['OCA Verified', 'For Release', 'Released'], true)
                    || (float) $stipendDisbursement['verified_hours'] <= 0
                    || empty($stipendDisbursement['committee_reference'])
                    || empty($stipendDisbursement['authority_reference'])) {
                    if ($ownsTransaction) $pdo->rollBack();
                    return response()->json([
                        'error' => 'Verify attendance hours and record the evaluation-committee and authority references in Student Stipends before approving the stipend.',
                    ], 422);
                }
            }
            $stmt = $pdo->prepare(
                'UPDATE applications
                 SET status = :status, current_stage = :stage, reviewed_by = :reviewer,
                     remarks = :remarks, decided_at = :decided_at
                 WHERE application_id = :id'
            );
            $stmt->execute([
                'status' => $newStatus,
                'stage' => $newStage,
                'reviewer' => $reviewer['user_id'],
                'remarks' => $remarks !== '' ? $remarks : $app['remarks'],
                'decided_at' => $decidedAt,
                'id' => $applicationId,
            ]);

            $replacementReady = $action === 'advance' && $newStage === 3
                && $app['type_code'] === 'audition_recruitment' && (int) $locked['audition_video_revision'] > 1;
            $auditionResultReleased = $newStage === 5 && $app['type_code'] === 'audition_recruitment'
                && in_array($action, ['approve', 'reject'], true);
            $stmt = $pdo->prepare(
                'INSERT INTO application_status_history (application_id, stage, status, remarks, changed_by, event_code)
                 VALUES (:app_id, :stage, :status, :remarks, :changed_by, :event)'
            );
            $stmt->execute([
                'app_id' => $applicationId,
                'stage' => $newStage,
                'status' => $newStatus,
                'remarks' => $historyRemarks,
                'changed_by' => $reviewer['user_id'],
                'event' => match (true) {
                    $replacementReady => ARTEMIS_AUDITION_REPLACEMENT_READY,
                    $auditionResultReleased => ARTEMIS_AUDITION_RESULT_RELEASED,
                    default => null,
                },
            ]);

            $decisionRecord = null;
            if (in_array($action, ['approve', 'reject'], true) && $app['type_code'] !== 'pathfit_exemption') {
                $authorityName = trim((string) ($reviewer['first_name'] ?? '') . ' ' . (string) ($reviewer['last_name'] ?? ''));
                $outcome = $app['type_code'] === 'audition_recruitment'
                    ? ($action === 'approve' ? 'Accepted' : 'Not Accepted')
                    : ($action === 'approve' ? 'Approved' : 'Rejected');
                $stmt = $pdo->prepare(
                    'INSERT INTO application_decision_records
                     (application_id,authority_role,authority_name,authority_user_id,reference_number,decision_date,outcome,
                      decision_basis_snapshot,panel_completion_rule,assigned_evaluator_count,completed_evaluator_count)
                     VALUES (:application_id,:authority_role,:authority_name,:authority_user_id,:reference_number,:decision_date,:outcome,
                             :decision_basis,:panel_rule,:assigned_count,:completed_count)'
                );
                $stmt->execute([
                    'application_id' => $applicationId,
                    'authority_role' => 'OCA Administrator',
                    'authority_name' => $authorityName !== '' ? $authorityName : 'OCA Administrator',
                    'authority_user_id' => $reviewer['user_id'],
                    'reference_number' => $decisionReference,
                    'decision_date' => $decisionDate,
                    'outcome' => $outcome,
                    'decision_basis' => $remarks,
                    'panel_rule' => $panelCompletion['rule'] ?? null,
                    'assigned_count' => $panelCompletion['assignedCount'] ?? null,
                    'completed_count' => $panelCompletion['completedCount'] ?? null,
                ]);
                $decisionRecord = [
                    'authorityRole' => 'OCA Administrator',
                    'authorityName' => $authorityName !== '' ? $authorityName : 'OCA Administrator',
                    'referenceNumber' => $decisionReference,
                    'decisionDate' => $decisionDate,
                    'outcome' => $outcome,
                    'panelCompletionRule' => $panelCompletion['rule'] ?? null,
                    'assignedEvaluatorCount' => $panelCompletion['assignedCount'] ?? null,
                    'completedEvaluatorCount' => $panelCompletion['completedCount'] ?? null,
                ];
            }

            $createdBenefit = null;
            if ($action === 'approve') {
                $stmt = $pdo->prepare(
                    'SELECT name FROM application_types t JOIN applications a ON a.type_id = t.type_id WHERE a.application_id = :id'
                );
                $stmt->execute(['id' => $applicationId]);
                $typeName = $stmt->fetchColumn();

                $benefitMap = [
                    'Stipend Application' => 'Stipend',
                    'PATHFit Exemption' => 'PATHFit Exemption',
                    'BANTOG Recognition' => 'BANTOG Recognition',
                ];
                if (isset($benefitMap[$typeName])) {
                    // PH academic year starts around June — an approval in June-December
                    // belongs to "this year-next year"; Jan-May belongs to "last year-this year".
                    $month = (int) date('n');
                    $year = (int) date('Y');
                    $academicYear = $month >= 6 ? "{$year}-" . ($year + 1) : ($year - 1) . "-{$year}";
                    if ($typeName === 'PATHFit Exemption' && !empty($app['pathfit_academic_year'])) {
                        $academicYear = $app['pathfit_academic_year'];
                    }

                    $benefitAmount = null;
                    $benefitGrade = null;
                    $benefitRemarks = 'Granted following approved application ' . $app['application_code'] . '.';

                    if ($typeName === 'Stipend Application' && $stipendDisbursement) {
                        $benefitAmount = round((float) $stipendDisbursement['computed_amount'], 2);
                        $verifiedHours = rtrim(rtrim(number_format((float) $stipendDisbursement['verified_hours'], 2), '0'), '.');
                        $benefitRemarks .= sprintf(
                            ' %s OCA-verified hour(s) @ Php %s/hour (Art. IX Sec. 29). Committee ref: %s. Authority ref: %s.',
                            $verifiedHours,
                            number_format((float) $stipendDisbursement['rate_per_hour'], 2),
                            $stipendDisbursement['committee_reference'],
                            $stipendDisbursement['authority_reference']
                        );
                    } elseif ($typeName === 'PATHFit Exemption') {
                        $benefitGrade = 1.00;
                        $benefitRemarks .= ' Grade of 1.00 per Art. X Sec. 38.';
                    } elseif ($typeName === 'BANTOG Recognition' && $app['bantog_score_training'] !== null) {
                        $total = (int) $app['bantog_score_training'] + (int) $app['bantog_score_production'] + (int) $app['bantog_score_award'];
                        $awardLabel = $app['bantog_award_title'] ?: ($app['bantog_category'] ?: 'BANTOG');
                        $benefitRemarks .= ' ' . $awardLabel . " — Score: {$total}/100 (Training {$app['bantog_score_training']}/20, Production {$app['bantog_score_production']}/40, Award {$app['bantog_score_award']}/40).";
                    }

                    $stmt = $pdo->prepare(
                        'INSERT INTO benefit_records (user_id, application_id, benefit_type, academic_year, semester, amount, grade, status, remarks)
                         VALUES (:user_id, :app_id, :benefit_type, :academic_year, :semester, :amount, :grade, "Active", :remarks)'
                    );
                    $stmt->execute([
                        'user_id' => $app['user_id'],
                        'app_id' => $applicationId,
                        'benefit_type' => $benefitMap[$typeName],
                        'academic_year' => $academicYear,
                        'semester' => $typeName === 'PATHFit Exemption' ? ($app['pathfit_semester'] ?? null) : null,
                        'amount' => $benefitAmount,
                        'grade' => $benefitGrade,
                        'remarks' => $benefitRemarks,
                    ]);
                    $createdBenefit = [
                        'id' => (int) $pdo->lastInsertId(),
                        'type' => $benefitMap[$typeName],
                        'academicYear' => $academicYear,
                        'semester' => $typeName === 'PATHFit Exemption' ? ($app['pathfit_semester'] ?? null) : null,
                        'amount' => $benefitAmount,
                        'grade' => $benefitGrade,
                        'status' => 'Active',
                    ];
                }
            }

            if ($action === 'approve' && $app['type_code'] === 'pathfit_exemption') {
                $stmt = $pdo->prepare("UPDATE applications SET pathfit_grade_transmittal_status='Pending' WHERE application_id=:id");
                $stmt->execute(['id' => $applicationId]);
            }

            if ($ownsTransaction) $pdo->commit();
        } catch (Exception $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            report($e);
            return response()->json(['error' => 'Failed to update the application. Please try again.'], 500);
        }

        $stmt = $pdo->prepare(
            'SELECT u.email, u.first_name, u.last_name, t.name AS type_name
             FROM applications a JOIN users u ON u.user_id = a.user_id JOIN application_types t ON t.type_id = a.type_id
             WHERE a.application_id = :id'
        );
        $stmt->execute(['id' => $applicationId]);
        if ($recipient = $stmt->fetch()) {
            $stageLabels = application_progress_stages($app['type_code']);
            $stageLabel = $stageLabels[min($newStage, count($stageLabels)) - 1];
            $statusColor = $newStatus === 'Approved' ? '#15803D' : ($newStatus === 'Rejected' ? '#B91C1C' : '#B11226');
            $body = "<p>Your application <strong>{$app['application_code']}</strong> ({$recipient['type_name']}) has a status update.</p>"
                . "<p style=\"text-align:center; margin: 20px 0;\"><span style=\"display:inline-block; background:{$statusColor}1a; color:{$statusColor}; padding:8px 20px; border-radius:20px; font-weight:600; font-size:13px;\">{$newStatus} &middot; {$stageLabel}</span></p>"
                . ($remarks !== '' ? "<p><strong>Remarks:</strong> " . nl2br(e($remarks)) . "</p>" : '')
                . "<p style=\"font-size:12px; color:#9CA3AF;\">Log in to your ARTEMIS Student Dashboard to see the full progress tracker and any required next steps.</p>";
            send_email(
                $recipient['email'],
                $recipient['first_name'] . ' ' . $recipient['last_name'],
                "ARTEMIS: {$app['application_code']} is now {$newStatus}",
                email_layout('Application Status Update', $body)
            );
        }

        return response()->json([
            'success' => true,
            'status' => $newStatus,
            'stage' => $newStage,
            'benefit' => $createdBenefit,
            'decisionRecord' => $decisionRecord ?? null,
            'panelCompletion' => $panelCompletion,
        ]);
    }

    public function submitPathfitEvidence(Request $request)
    {
        $student = current_user();
        $applicationId = (int) $request->input('application_id', 0);
        $pdo = getDB();

        $stmt = $pdo->prepare("SELECT a.* FROM applications a JOIN application_types t ON t.type_id=a.type_id WHERE a.application_id=:id AND a.user_id=:uid AND t.code='pathfit_exemption'");
        $stmt->execute(['id' => $applicationId, 'uid' => $student['user_id']]);
        $app = $stmt->fetch();
        if (!$app || in_array($app['status'], ['Approved', 'Rejected'], true) || (int) $app['current_stage'] !== 2) {
            flash_set('error', 'This PATHFit request is not awaiting end-of-semester evidence.');
            return redirect()->route('student.dashboard', ['tab' => 'applications']);
        }

        $requirements = pathfit_final_document_requirements();
        $existing = $this->applicationDocumentTypes($pdo, $applicationId);
        $uploads = [];
        $missing = [];
        foreach ($requirements as $key => $required) {
            $label = ARTEMIS_DOCUMENT_CATALOG[$key];
            $file = $request->file('doc_' . $key);
            if (!$file) {
                if ($required && !in_array($label, $existing, true)) $missing[] = $label;
                continue;
            }
            if (!$file->isValid() || $file->getSize() > 10 * 1024 * 1024) {
                flash_set('error', "{$label} must be a valid file no larger than 10MB.");
                return redirect()->route('student.dashboard', ['tab' => 'applications']);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || !upload_content_type_ok($file->getPathname(), $ext)) {
                flash_set('error', "{$label} must be a valid PDF or image (jpg, png).");
                return redirect()->route('student.dashboard', ['tab' => 'applications']);
            }
            $uploads[] = ['key' => $key, 'label' => $label, 'file' => $file, 'ext' => $ext];
        }
        if ($missing) {
            flash_set('error', 'Please upload the required end-of-semester evidence: ' . implode(', ', $missing) . '.');
            return redirect()->route('student.dashboard', ['tab' => 'applications']);
        }
        if (!$uploads) {
            flash_set('error', 'Upload at least one new or corrected PATHFit evidence file before resubmitting.');
            return redirect()->route('student.dashboard', ['tab' => 'applications']);
        }

        $destDir = artemis_upload_root() . '/' . $student['user_id'] . '/' . $app['application_code'];
        if (!is_dir($destDir)) mkdir($destDir, 0775, true);

        $movedPaths = [];
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT status,current_stage FROM applications WHERE application_id=:id AND user_id=:uid FOR UPDATE');
            $lock->execute(['id' => $applicationId, 'uid' => $student['user_id']]);
            $current = $lock->fetch();
            if (!$current || $current['status'] !== $app['status'] || (int) $current['current_stage'] !== 2) {
                if ($ownsTransaction) $pdo->rollBack();
                flash_set('error', 'The PATHFit request changed. Reopen it before submitting evidence.');
                return redirect()->route('student.dashboard', ['tab' => 'applications']);
            }
            foreach ($uploads as $upload) {
                $safeName = bin2hex(random_bytes(8)) . '.' . $upload['ext'];
                $movedPaths[] = $upload['file']->move($destDir, $safeName)->getPathname();
                $relativePath = 'uploads/documents/' . $student['user_id'] . '/' . $app['application_code'] . '/' . $safeName;
                $stmt = $pdo->prepare('INSERT INTO application_documents (application_id,document_type,file_name,file_path,file_type) VALUES (:app,:type,:name,:path,:ext)');
                $stmt->execute(['app' => $applicationId, 'type' => $upload['label'], 'name' => $upload['file']->getClientOriginalName(), 'path' => $relativePath, 'ext' => $upload['ext']]);
            }
            $stmt = $pdo->prepare("UPDATE applications SET status='Evaluation', current_stage=3 WHERE application_id=:id");
            $stmt->execute(['id' => $applicationId]);
            $stmt = $pdo->prepare("INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,3,'Evaluation','End-of-semester evidence submitted for OCA review.',:actor)");
            $stmt->execute(['app' => $applicationId, 'actor' => $student['user_id']]);
            if ($ownsTransaction) $pdo->commit();
        } catch (Exception $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            foreach ($movedPaths as $path) {
                if (is_file($path)) @unlink($path);
            }
            error_log('pathfit_final_evidence: ' . $e->getMessage());
            flash_set('error', 'Failed to save the end-of-semester evidence. Please try again.');
            return redirect()->route('student.dashboard', ['tab' => 'applications']);
        }

        flash_set('success', 'End-of-semester PATHFit evidence submitted for OCA review.');
        return redirect()->route('student.dashboard', ['tab' => 'applications']);
    }

    public function createOcaStipendIntake(Request $request)
    {
        $return = redirect()->route('admin.stipends.index');
        $studentNumber = trim((string) $request->input('student_number', ''));
        $adminId = (int) current_user()['user_id'];

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $result = DB::transaction(function () use ($studentNumber, $adminId) {
                    $studentId = DB::table('users')->where('id_number', $studentNumber)
                        ->where('role', 'student')->where('status', 'active')
                        ->whereNull('graduation_archived_at')->lockForUpdate()->value('user_id');
                    if (!$studentId) {
                        return ['error', 'Enter the SR code of an active student account.'];
                    }

                    $typeId = DB::table('application_types')->where('code', 'stipend')->value('type_id');
                    $existing = DB::table('applications')->where('user_id', $studentId)->where('type_id', $typeId)
                        ->whereIn('status', ['Pending', 'Under Review', 'Evaluation', 'Incomplete'])
                        ->lockForUpdate()->value('application_code');
                    if ($existing) {
                        return ['error', "This student already has a stipend application in progress ({$existing})."];
                    }

                    $code = generate_application_code(getDB());
                    $applicationId = DB::table('applications')->insertGetId([
                        'application_code' => $code,
                        'user_id' => $studentId,
                        'type_id' => $typeId,
                        'status' => 'Incomplete',
                        'current_stage' => 1,
                        'remarks' => 'Recorded by OCA. Awaiting required supporting documents.',
                    ], 'application_id');
                    DB::table('application_status_history')->insert([
                        'application_id' => $applicationId,
                        'stage' => 1,
                        'status' => 'Incomplete',
                        'remarks' => 'OCA created a stipend intake awaiting supporting documents.',
                        'changed_by' => $adminId,
                        'event_code' => 'stipend_oca_intake',
                    ]);

                    return ['success', "Added {$code} to Student Stipends. Supporting documents are pending."];
                }, 3);
                flash_set(...$result);
                return $return;
            } catch (\Illuminate\Database\QueryException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                // Recheck for duplicate intake and regenerate a colliding application code.
            }
        }

        flash_set('error', 'The intake could not be saved. Refresh and check for an existing application.');
        return $return;
    }

    public function uploadOcaStipendEvidence(Request $request)
    {
        return $this->saveCorrectionEvidence($request, true);
    }

    /** Student Artist correction submission for non-PATHFit applications. */
    public function resubmit(Request $request)
    {
        return $this->saveCorrectionEvidence($request);
    }

    private function saveCorrectionEvidence(Request $request, bool $ocaIntake = false)
    {
        $actor = current_user();
        $redirect = $ocaIntake
            ? redirect()->route('admin.stipends.index')
            : redirect()->route('student.dashboard', ['tab' => 'applications']);
        $applicationId = (int) $request->input('application_id', 0);
        $details = trim((string) $request->input('details', ''));
        $pdo = getDB();

        $lookup = 'SELECT a.*,t.code AS type_code FROM applications a JOIN application_types t ON t.type_id=a.type_id WHERE a.application_id=:id';
        if ($ocaIntake) {
            $stmt = $pdo->prepare($lookup . " AND t.code='stipend' AND EXISTS (
                SELECT 1 FROM application_status_history h
                WHERE h.application_id=a.application_id AND h.event_code='stipend_oca_intake'
            )");
            $stmt->execute(['id' => $applicationId]);
        } else {
            $stmt = $pdo->prepare($lookup . ' AND a.user_id=:uid');
            $stmt->execute(['id' => $applicationId, 'uid' => $actor['user_id']]);
        }
        $app = $stmt->fetch();
        if (!$app) {
            flash_set('error', $ocaIntake ? 'OCA stipend intake not found.' : 'Application not found or not owned by this Student Artist account.');
            return $redirect;
        }
        if ($app['type_code'] === 'appeal_admission') {
            flash_set('error', 'This historical Student Artist admission record is read-only. New Admission Appeals use the public prospective-applicant form.');
            return $redirect;
        }
        if ($app['type_code'] === 'pathfit_exemption') {
            flash_set('error', 'Use the dedicated PATHFit evidence form for this request.');
            return $redirect;
        }
        if ($app['status'] !== 'Incomplete') {
            flash_set('error', 'This application is not awaiting corrections.');
            return $redirect;
        }
        if ($app['type_code'] === 'audition_recruitment' && $app['audition_video_correction_requested']) {
            return $this->replaceAuditionVideo($request, $app);
        }

        $documentType = trim((string) $request->input('document_type', 'Corrected / Supplemental Document'));
        $allowedDocumentTypes = $ocaIntake ? [] : ['Corrected / Supplemental Document', 'Other Supporting Document'];
        foreach (array_keys(application_document_requirements()[$app['type_code']] ?? []) as $key) {
            $allowedDocumentTypes[] = ARTEMIS_DOCUMENT_CATALOG[$key] ?? $key;
        }
        if (!in_array($documentType, $allowedDocumentTypes, true)) {
            flash_set('error', 'Select a valid document type for the corrected evidence.');
            return $redirect;
        }

        $files = $request->file('documents', []);
        if (!is_array($files)) $files = [$files];
        $files = array_values(array_filter($files));
        if ($files === []) {
            flash_set('error', 'Upload at least one corrected PDF or image before resubmitting.');
            return $redirect;
        }

        foreach ($files as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (!$file->isValid() || $file->getSize() > 10 * 1024 * 1024
                || !in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)
                || !upload_content_type_ok($file->getPathname(), $ext)) {
                flash_set('error', 'Each corrected document must be a valid PDF or image (jpg, png) no larger than 10MB.');
                return $redirect;
            }
        }

        $destDir = artemis_upload_root() . '/' . $app['user_id'] . '/' . $app['application_code'];
        if (!is_dir($destDir)) mkdir($destDir, 0775, true);
        $movedPaths = [];
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status FROM applications WHERE application_id=:id AND user_id=:uid AND audition_video_correction_requested=0 FOR UPDATE');
            $stmt->execute(['id' => $applicationId, 'uid' => $app['user_id']]);
            if ($stmt->fetchColumn() !== 'Incomplete') {
                if ($ownsTransaction) $pdo->rollBack();
                flash_set('error', 'This application is no longer awaiting corrections.');
                return $redirect;
            }

            $stmt = $pdo->prepare('SELECT document_type, file_path FROM application_documents WHERE application_id=:id AND superseded_at IS NULL');
            $stmt->execute(['id' => $applicationId]);
            $available = [$documentType];
            foreach ($stmt->fetchAll() as $document) {
                if (resolve_artemis_document_path($document['file_path']) !== null) {
                    $available[] = $document['document_type'];
                }
            }
            $stmt = $pdo->prepare('SELECT 1 FROM application_endorsements WHERE application_id=:id LIMIT 1');
            $stmt->execute(['id' => $applicationId]);
            if ($stmt->fetchColumn()) {
                $available[] = ARTEMIS_DOCUMENT_CATALOG['endorsement'];
            }
            $missing = missing_required_application_documents($app['type_code'], $available);

            $docStmt = $pdo->prepare('INSERT INTO application_documents (application_id,document_type,file_name,file_path,file_type) VALUES (:app,:type,:name,:path,:ext)');
            foreach ($files as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $originalName = $file->getClientOriginalName();
                $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
                $file->move($destDir, $safeName);
                $absolutePath = $destDir . '/' . $safeName;
                $movedPaths[] = $absolutePath;
                $docStmt->execute([
                    'app' => $applicationId,
                    'type' => $documentType,
                    'name' => $originalName,
                    'path' => 'uploads/documents/' . $app['user_id'] . '/' . $app['application_code'] . '/' . $safeName,
                    'ext' => $ext,
                ]);
            }

            $status = $missing ? 'Incomplete' : ($ocaIntake && (int) $app['current_stage'] === 1 ? 'Pending' : 'Under Review');
            $sql = 'UPDATE applications SET status=:status';
            $params = ['id' => $applicationId, 'status' => $status];
            if (!$missing) {
                $sql .= ',reviewed_by=NULL,decided_at=NULL';
                if ($ocaIntake && $status === 'Pending') {
                    $sql .= ',remarks=NULL';
                }
            }
            if ($details !== '') {
                $sql .= ',details=:details';
                $params['details'] = $details;
            }
            $sql .= ' WHERE application_id=:id';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $stmt = $pdo->prepare('INSERT INTO application_status_history (application_id,stage,status,remarks,changed_by) VALUES (:app,:stage,:status,:remarks,:actor)');
            $stmt->execute([
                'app' => $applicationId,
                'stage' => $app['current_stage'],
                'status' => $status,
                'remarks' => $ocaIntake
                    ? ($missing ? 'OCA attached evidence. Still missing: ' . implode(', ', $missing) . '.' : 'OCA attached all required documents for review.')
                    : ($missing
                        ? 'Student saved corrected evidence. Still missing: ' . implode(', ', $missing) . '.'
                        : 'Student resubmitted ' . count($files) . ' corrected or supplemental document(s) for OCA review.'),
                'actor' => $actor['user_id'],
            ]);
            if ($ownsTransaction) $pdo->commit();
            if ($missing) {
                $uploadMessage = $ocaIntake ? 'Files saved. To send for review, upload: ' : 'Files saved. To resubmit for review, upload: ';
                flash_set($ocaIntake ? 'success' : 'error', $uploadMessage . implode(', ', $missing) . '.');
                return $redirect;
            }
        } catch (Exception $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            foreach ($movedPaths as $path) {
                if (is_file($path)) @unlink($path);
            }
            error_log('resubmit_application: ' . $e->getMessage());
            flash_set('error', 'Failed to save the corrected documents. Please try again.');
            return $redirect;
        }

        flash_set('success', $ocaIntake ? 'Required documents saved. The stipend application is ready for OCA review.' : 'Corrected documents submitted. Your application is back in the OCA review queue.');
        return $redirect;
    }

    private function replaceAuditionVideo(Request $request, array $app)
    {
        $redirect = redirect()->route('student.dashboard', ['tab' => 'applications']);
        if ((int) $request->input('video_revision', 1) !== (int) $app['audition_video_revision']) {
            flash_set('error', 'This correction request has changed. Open the current request and try again.');
            return $redirect;
        }
        $note = trim((string) $request->input('correction_note', ''));
        if (mb_strlen($note) > 1000) {
            flash_set('error', 'Keep the note for OCA to 1,000 characters or fewer.');
            return $redirect->withInput($request->only('correction_note'));
        }
        $file = $request->file('audition_video');
        $extension = $file instanceof \Illuminate\Http\UploadedFile ? strtolower($file->getClientOriginalExtension()) : '';
        if (!in_array($extension, ['mp4', 'mov'], true) || !$file->isValid()
            || $file->getSize() > 100 * 1024 * 1024 || !upload_content_type_ok($file->getPathname(), $extension)) {
            flash_set('error', 'Choose a valid replacement video in MP4 or MOV format, up to 100 MB.');
            return $redirect->withInput($request->only('correction_note'));
        }

        $applicationId = (int) $app['application_id'];
        $assessment = DB::table('audition_intelligence_assessments')->where('application_id', $applicationId)->first();
        $previousFindings = json_decode($assessment->video_findings ?? '', true) ?: [];
        $call = DB::table('audition_calls as c')->leftJoin('talent_categories as t', 't.category_id', '=', 'c.talent_category_id')
            ->where('c.audition_call_id', $app['audition_call_id'])->first(['c.selection_criteria', 't.name']);
        $category = (string) ($call->name ?? '');
        $discipline = $previousFindings['discipline'] ?? (preg_match('/band|choir|chorus|rondalla|music/i', $category) ? $category : 'Dance');
        $video = app(AuditionIntelligenceService::class)->inspectDanceVideo($file->getPathname(), false, $discipline, (string) ($call->selection_criteria ?? ''));
        if ((float) ($video['duration'] ?? 0) <= 0) {
            flash_set('error', 'The replacement video could not be opened. Choose a playable MP4 or MOV file.');
            return $redirect->withInput($request->only('correction_note'));
        }

        $queueReview = !empty($assessment->consent_at);
        $video['findings']['aiScoringStatus'] = $queueReview ? 'Pending' : 'Unavailable';
        $video['findings']['submittedSha256'] = hash_file('sha256', $file->getPathname());
        $directory = $app['user_id'] . '/' . $app['application_code'];
        $destination = artemis_upload_root() . '/' . $directory;
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $originalName = $file->getClientOriginalName();
        $moved = false;
        try {
            $saved = DB::transaction(function () use ($app, $applicationId, $discipline, $video, $queueReview, $directory, $destination, $name, $originalName, $extension, $note, $file, &$moved) {
                $application = DB::table('applications')->where('application_id', $applicationId)->lockForUpdate()->first();
                if (!$application || $application->status !== 'Incomplete' || !$application->audition_video_correction_requested
                    || (int) $application->audition_video_revision !== (int) $app['audition_video_revision']) {
                    return false;
                }

                $file->move($destination, $name);
                $moved = true;
                DB::table('application_documents')->where('application_id', $applicationId)->whereNull('superseded_at')
                    ->whereIn('document_type', ['Dance Audition Video', 'Music Audition Video', 'Dance Audition Video (minimum 1 minute)'])
                    ->update(['superseded_at' => now()]);
                $documentId = DB::table('application_documents')->insertGetId([
                    'application_id' => $applicationId,
                    'document_type' => $discipline === 'Dance' ? 'Dance Audition Video' : 'Music Audition Video',
                    'file_name' => $originalName,
                    'file_path' => 'uploads/documents/' . $directory . '/' . $name,
                    'file_type' => $extension,
                ]);
                DB::table('audition_intelligence_assessments')->updateOrInsert(['application_id' => $applicationId], [
                    'dance_video_document_id' => $documentId,
                    'video_status' => $queueReview ? ReviewAuditionVideo::PENDING : ReviewAuditionVideo::ERROR,
                    'system_recommendation' => $queueReview ? ReviewAuditionVideo::PENDING : ReviewAuditionVideo::ERROR,
                    'video_duration_seconds' => $video['duration'],
                    'video_findings' => json_encode($video['findings'], JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
                $revision = (int) $application->audition_video_revision + 1;
                DB::table('applications')->where('application_id', $applicationId)->update([
                    'status' => 'Under Review',
                    'current_stage' => 2,
                    'audition_video_correction_requested' => false,
                    'audition_video_revision' => $revision,
                    'reviewed_by' => null,
                    'decided_at' => null,
                    'remarks' => null,
                ]);
                DB::table('application_status_history')->insert([
                    'application_id' => $applicationId,
                    'stage' => 2,
                    'status' => 'Under Review',
                    'remarks' => 'Student submitted replacement audition video (version ' . $revision . ').' . ($note === '' ? '' : ' Student note: ' . $note),
                    'changed_by' => $application->user_id,
                    'event_code' => ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED,
                ]);
                if ($queueReview) {
                    Queue::connection('audition-video')->push(new ReviewAuditionVideo($applicationId, videoRevision: $revision));
                }

                return true;
            });
        } catch (\Throwable $exception) {
            if ($moved) @unlink($destination . '/' . $name);
            report($exception);
            flash_set('error', 'The replacement video could not be saved. Please try again.');
            return $redirect->withInput($request->only('correction_note'));
        }

        flash_set($saved ? 'success' : 'error', $saved
            ? 'Replacement video submitted. OCA will screen it before sending it to the assigned trainer.'
            : 'This application is no longer awaiting this video correction.');
        return $redirect;
    }

    public function viewDocument(int $documentId)
    {
        $viewer = current_user();
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT ad.*,a.user_id,a.status AS application_status,t.code AS type_code FROM application_documents ad JOIN applications a ON a.application_id=ad.application_id JOIN application_types t ON t.type_id=a.type_id WHERE ad.document_id=:id');
        $stmt->execute(['id' => $documentId]);
        $doc = $stmt->fetch();
        if (!$doc || ($viewer['role'] !== 'admin' && ($doc['superseded_at'] !== null || $doc['application_status'] === 'Archived'))) abort(404);

        $trainerAuthorized = false;
        if ($viewer['role'] === 'trainer' && $doc['type_code'] === 'audition_recruitment') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM applications a JOIN audition_call_evaluators e ON e.audition_call_id=a.audition_call_id WHERE a.application_id=:application AND e.trainer_id=:trainer');
            $stmt->execute(['application' => $doc['application_id'], 'trainer' => $viewer['user_id']]);
            $trainerAuthorized = (int) $stmt->fetchColumn() > 0;
        }
        $authorized = $viewer['role'] === 'admin'
            || ($viewer['role'] === 'student' && (int) $doc['user_id'] === (int) $viewer['user_id'])
            || $trainerAuthorized;
        if (!$authorized) abort(403);

        $path = resolve_artemis_document_path($doc['file_path']);
        if ($path === null) abort(404);

        return response()->file($path, artemis_private_document_headers($doc['file_name']))->setPrivate();
    }

    private function applicationDocumentTypes(\PDO $pdo, int $applicationId): array
    {
        $stmt = $pdo->prepare('SELECT document_type FROM application_documents WHERE application_id=:id AND superseded_at IS NULL');
        $stmt->execute(['id' => $applicationId]);
        return array_values(array_unique(array_column($stmt->fetchAll(), 'document_type')));
    }

    private function missingPathfitDocuments(array $uploadedTypes, array $keys): array
    {
        $labels = array_map(fn ($key) => ARTEMIS_DOCUMENT_CATALOG[$key], $keys);
        return array_values(array_diff($labels, $uploadedTypes));
    }

    private function emailPathfitStudent(\PDO $pdo, int $applicationId, string $subject, string $body): void
    {
        $this->emailApplicationStudent($pdo, $applicationId, $subject, $body);
    }

    private function emailApplicationStudent(\PDO $pdo, int $applicationId, string $subject, string $body): void
    {
        $stmt = $pdo->prepare('SELECT a.application_code,u.email,u.first_name,u.last_name FROM applications a JOIN users u ON u.user_id=a.user_id WHERE a.application_id=:id');
        $stmt->execute(['id' => $applicationId]);
        if (!$recipient = $stmt->fetch()) return;

        send_email(
            $recipient['email'],
            trim($recipient['first_name'] . ' ' . $recipient['last_name']),
            'ARTEMIS: ' . $subject . ' (' . $recipient['application_code'] . ')',
            email_layout($subject, $body)
        );
    }
}
