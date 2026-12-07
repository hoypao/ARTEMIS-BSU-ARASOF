<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Public-facing admission appeal for prospective students with cultural/
 * artistic excellence who did not initially qualify for admission (Art. IV
 * Sec. 11; BatStateU-WI-OCA-02). Unlike every other application type, the
 * appellant is not yet a BatStateU student — there is no user account to
 * attach this to — so it lives in its own table and is reachable without
 * logging in, exactly like the public /track page.
 */
class AdmissionAppealController extends Controller
{
    private const DOCUMENT_COLUMNS = [
        'certificates' => ['column' => 'certificates_path', 'label' => 'Certificates-and-Awards'],
        'recommendation' => ['column' => 'recommendation_letter_path', 'label' => 'Recommendation-Letter'],
        'school-statement' => ['column' => 'school_statement_path', 'label' => 'School-Statement'],
    ];

    public function showForm()
    {
        $user = current_user();
        if ($user) {
            flash_set('error', 'The public Admission Appeal form is only for prospective applicants who are not yet BatStateU students.');
            return redirect()->route(dashboard_route_for_role($user['role']));
        }

        $portalUrl = route('login');

        $pageTitle = 'Admission Appeal';
        $error = flash_get('error');
        $success = flash_get('success');
        $referenceId = flash_get('reference_id');

        return view('pages.admission_appeal', compact('user', 'portalUrl', 'pageTitle', 'error', 'success', 'referenceId'));
    }

    public function submit(Request $request)
    {
        if ($user = current_user()) {
            flash_set('error', 'The public Admission Appeal form is only for prospective applicants who are not yet BatStateU students.');
            return redirect()->route(dashboard_route_for_role($user['role']));
        }

        $back = redirect()->route('appeal.apply');

        $fullName = trim($request->input('full_name', ''));
        $email = trim($request->input('email', ''));
        $contactNumber = trim($request->input('contact_number', ''));
        $secondarySchool = trim($request->input('secondary_school', ''));
        $achievements = trim($request->input('achievements_summary', ''));
        $discipline = trim($request->input('discipline', ''));
        $academicStanding = trim($request->input('academic_standing_note', ''));

        if ($fullName === '' || $email === '' || $secondarySchool === '' || $achievements === '') {
            flash_set('error', 'Please fill in your name, email, secondary school, and a summary of your cultural/artistic achievements.');
            return $back;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Please enter a valid email address.');
            return $back;
        }
        // Art. IV Sec. 12 discipline, so OCA doesn't have to infer it from
        // the free-text achievements summary above.
        if (!in_array($discipline, ARTEMIS_APPEAL_DISCIPLINES, true)) {
            flash_set('error', 'Please select the discipline that best matches your achievements.');
            return $back;
        }

        // Stop an applicant from uploading a second document set while the
        // same campus/discipline appeal is still active. The database unique
        // key is the final race-condition guard; this check gives a useful
        // message before any files are moved.
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT appeal_id
             FROM admission_appeals
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
               AND campus = 'ARASOF-Nasugbu'
               AND COALESCE(discipline, '') = :discipline
               AND status NOT IN ('Approved', 'Rejected')
             LIMIT 1"
        );
        $stmt->execute(['email' => $email, 'discipline' => $discipline]);
        $existingAppealId = $stmt->fetchColumn();
        if ($existingAppealId !== false) {
            $existingReference = 'APPEAL-' . str_pad((string) $existingAppealId, 5, '0', STR_PAD_LEFT);
            flash_set('error', 'You already have an active appeal for this discipline. Track reference ' . $existingReference . ' instead of submitting a duplicate.');
            return $back;
        }

        // Required documentary evidence (Sec. 11-B): certificates/awards, a
        // trainer's recommendation letter, and the secondary school's statement.
        $uploads = [];
        $fields = [
            'certificates' => 'Certificates, medals, or awards from competitions',
            'recommendation_letter' => 'Letter of recommendation from a trainer',
            'school_statement' => "Statement from your secondary school's culture and arts department",
        ];
        foreach ($fields as $field => $label) {
            if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                flash_set('error', "Please attach: {$label}.");
                return $back;
            }
            if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                flash_set('error', "Failed to upload \"{$label}\". Please try again.");
                return $back;
            }
            if ($_FILES[$field]['size'] > 10 * 1024 * 1024) {
                flash_set('error', "\"{$label}\" must be 10MB or smaller.");
                return $back;
            }
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                flash_set('error', "\"{$label}\" must be a PDF or image (jpg, png).");
                return $back;
            }
            if (!upload_content_type_ok($_FILES[$field]['tmp_name'], $ext)) {
                flash_set('error', "\"{$label}\" does not look like a valid PDF or image file.");
                return $back;
            }
            $uploads[$field] = ['tmp_name' => $_FILES[$field]['tmp_name'], 'ext' => $ext];
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO admission_appeals (full_name, email, contact_number, secondary_school, achievements_summary, discipline, academic_standing_note)
                 VALUES (:name, :email, :contact, :school, :achievements, :discipline, :standing)'
            );
            $stmt->execute([
                'name' => $fullName,
                'email' => $email,
                'contact' => $contactNumber !== '' ? $contactNumber : null,
                'school' => $secondarySchool,
                'achievements' => $achievements,
                'discipline' => $discipline,
                'standing' => $academicStanding !== '' ? $academicStanding : null,
            ]);
            $appealId = (int) $pdo->lastInsertId();

            $destDir = ARTEMIS_UPLOAD_PATH . '/admission-appeals/' . $appealId;
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }
            $paths = [];
            foreach ($uploads as $field => $file) {
                $safeName = bin2hex(random_bytes(8)) . '.' . $file['ext'];
                if (!move_uploaded_file($file['tmp_name'], $destDir . '/' . $safeName)) {
                    throw new \RuntimeException('Failed to move uploaded file.');
                }
                $paths[$field] = 'uploads/documents/admission-appeals/' . $appealId . '/' . $safeName;
            }
            $stmt = $pdo->prepare(
                'UPDATE admission_appeals SET certificates_path = :certificates, recommendation_letter_path = :recommendation, school_statement_path = :statement WHERE appeal_id = :id'
            );
            $stmt->execute([
                'certificates' => $paths['certificates'],
                'recommendation' => $paths['recommendation_letter'],
                'statement' => $paths['school_statement'],
                'id' => $appealId,
            ]);

            record_admission_appeal_history(
                $pdo,
                $appealId,
                null,
                'Submitted',
                'submitted',
                'Prospective admission appeal and required evidence submitted through the public form.',
                null
            );

            $pdo->commit();
        } catch (\Exception $e) {
            $pdo->rollBack();
            error_log('admission_appeal submit: ' . $e->getMessage());
            flash_set('error', 'Something went wrong while submitting your appeal. Please try again.');
            return $back;
        }

        flash_set('success', 'Your admission appeal has been submitted. The Office of Culture and Arts will review it and contact you by email.');
        flash_set('reference_id', 'APPEAL-' . str_pad((string) $appealId, 5, '0', STR_PAD_LEFT));
        return $back;
    }

    /** Private OCA access; TAO may open only its own historical decided record. */
    public function viewDocument(int $appealId, string $document)
    {
        $definition = self::DOCUMENT_COLUMNS[$document] ?? null;
        if ($definition === null) abort(404);

        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT aa.*,reviewer.role AS reviewer_role
             FROM admission_appeals aa
             LEFT JOIN users reviewer ON reviewer.user_id=aa.reviewed_by
             WHERE aa.appeal_id=:id'
        );
        $stmt->execute(['id' => $appealId]);
        $appeal = $stmt->fetch();
        if (!$appeal) abort(404);

        $viewer = current_user();
        $taoCanView = $viewer['role'] === 'tao_central'
            && in_array($appeal['status'], ['Approved', 'Rejected'], true)
            && $appeal['reviewer_role'] === 'tao_central';
        if ($viewer['role'] !== 'admin' && !$taoCanView) abort(403);

        $path = resolve_artemis_document_path((string) ($appeal[$definition['column']] ?? ''));
        if ($path === null) abort(404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $reference = 'APPEAL-' . str_pad((string) $appealId, 5, '0', STR_PAD_LEFT);
        return response()->file($path, artemis_private_document_headers($reference . '-' . $definition['label'] . ($extension ? '.' . $extension : '')));
    }
}
