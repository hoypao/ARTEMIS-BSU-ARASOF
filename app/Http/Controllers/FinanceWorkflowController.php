<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceWorkflowController extends Controller
{
    private const TRAINER_DOCUMENT_TYPES = ['Contract', 'Training Plan', 'DTR', 'IAWAAR', 'Performance Review', 'Credentials', 'Other'];

    public function submitTrainerAttendance(Request $request)
    {
        $trainer = current_user();
        $engagementId = (int) $request->input('engagement_id', 0);
        $serviceDate = trim((string) $request->input('service_date', ''));
        $activity = trim((string) $request->input('activity', ''));
        $hours = $request->input('hours_rendered');
        $reference = trim((string) $request->input('evidence_reference', ''));
        $back = redirect()->route('trainer.dashboard', ['tab' => 'records'])
            ->with('trainer_service_category', 'attendance');

        if ($engagementId <= 0 || !strtotime($serviceDate) || $activity === '' || $reference === ''
            || !is_numeric($hours) || (float) $hours <= 0 || (float) $hours > 24) {
            flash_set('error', 'Select an engagement and enter a valid service date, activity, 0.01-24 hours, and DTR/IAWAAR reference.');
            return $back;
        }

        $pdo = getDB();
        $engagement = $this->trainerEngagement($pdo, $engagementId, (int) $trainer['user_id']);
        if (!$engagement || !in_array($engagement['status'], ['Approved', 'Active', 'Completed'], true)) {
            flash_set('error', 'Attendance can be submitted only for your approved, active, or completed engagement.');
            return $back;
        }
        $date = date('Y-m-d', strtotime($serviceDate));
        if ($date < $engagement['start_date'] || $date > $engagement['end_date']) {
            flash_set('error', 'The service date must fall within the recorded contract period.');
            return $back;
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO trainer_service_attendance
                 (trainer_user_id,engagement_id,service_date,activity,hours_rendered,evidence_reference,verification_status,submitted_by)
                 VALUES (:trainer,:engagement,:service_date,:activity,:hours,:reference,'Submitted',:submitted_by)"
            );
            $stmt->execute([
                'trainer' => $trainer['user_id'], 'engagement' => $engagementId, 'service_date' => $date,
                'activity' => $activity, 'hours' => round((float) $hours, 2), 'reference' => $reference,
                'submitted_by' => $trainer['user_id'],
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                flash_set('error', 'That evidence reference is already recorded for this engagement.');
                return $back;
            }
            throw $e;
        }

        flash_set('success', 'Service attendance submitted for OCA verification.');
        return $back;
    }

    public function submitStudentActivityReport(Request $request)
    {
        $trainer = current_user();
        $activityName = trim((string) $request->input('activity_name', ''));
        $activityDate = trim((string) $request->input('activity_date', ''));
        $activityType = trim((string) $request->input('activity_type', ''));
        $eventId = (int) $request->input('event_id', 0) ?: null;
        $reference = trim((string) $request->input('evidence_reference', ''));
        $entries = $request->input('entries', []);
        $file = $request->file('document');
        $back = redirect()->route('trainer.dashboard', ['tab' => 'records'])
            ->with('trainer_service_category', 'students');

        if ($activityName === '' || mb_strlen($activityName) > 180 || !strtotime($activityDate)
            || !in_array($activityType, ['Training', 'Performance', 'Competition', 'OCA Service'], true)
            || $reference === '' || mb_strlen($reference) > 180 || !is_array($entries)) {
            flash_set('error', 'Enter a valid activity, date, type, and attendance-sheet reference.');
            return $back;
        }
        if (!$file || !$file->isValid() || $file->getSize() > 10 * 1024 * 1024) {
            flash_set('error', 'Attach the trainer-certified attendance or performance sheet as a PDF or image up to 10MB.');
            return $back;
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)
            || !upload_content_type_ok($file->getRealPath(), $ext)) {
            flash_set('error', 'The certified attendance sheet must be a valid PDF, JPG, or PNG file.');
            return $back;
        }

        $selectedEntries = [];
        foreach ($entries as $applicationId => $entry) {
            if (!is_array($entry) || empty($entry['selected'])) continue;
            $applicationId = (int) $applicationId;
            $timeIn = trim((string) ($entry['time_in'] ?? ''));
            $timeOut = trim((string) ($entry['time_out'] ?? ''));
            $breakMinutes = (int) ($entry['break_minutes'] ?? 0);
            $scoreText = trim((string) ($entry['performance_score'] ?? ''));
            $remarks = trim((string) ($entry['trainer_remarks'] ?? ''));
            $start = \DateTimeImmutable::createFromFormat('!H:i', $timeIn);
            $end = \DateTimeImmutable::createFromFormat('!H:i', $timeOut);
            $validTimes = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeIn)
                && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeOut)
                && $start !== false && $end !== false && $end > $start
                && in_array($breakMinutes, [0, 15, 30, 45, 60], true);
            $renderedMinutes = $validTimes ? ((int) (($end->getTimestamp() - $start->getTimestamp()) / 60) - $breakMinutes) : 0;
            $hours = $renderedMinutes > 0 ? round($renderedMinutes / 60, 2) : 0;
            $score = $scoreText === '' ? null : (is_numeric($scoreText) ? round((float) $scoreText, 2) : false);
            if ($applicationId <= 0 || $hours <= 0 || $hours > 24 || $score === false
                || ($score !== null && ($score < 0 || $score > 100)) || mb_strlen($remarks) > 1000) {
                flash_set('error', 'Every selected student needs a valid same-day time-in, time-out, and break. Optional scores must be from 0 to 100.');
                return $back;
            }
            $selectedEntries[$applicationId] = [
                'hours' => round($hours, 2),
                'time_in' => $timeIn . ':00',
                'time_out' => $timeOut . ':00',
                'break_minutes' => $breakMinutes,
                'score' => $score,
                'remarks' => $remarks ?: null,
            ];
        }
        if (!$selectedEntries) {
            flash_set('error', 'Select at least one student from the attendance sheet.');
            return $back;
        }

        $pdo = getDB();
        if ($eventId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM events WHERE event_id=:id');
            $stmt->execute(['id' => $eventId]);
            if (!(int) $stmt->fetchColumn()) {
                flash_set('error', 'The selected event was not found.');
                return $back;
            }
        }

        $applicationIds = array_keys($selectedEntries);
        $placeholders = implode(',', array_fill(0, count($applicationIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT a.application_id,a.user_id FROM applications a
             JOIN application_types t ON t.type_id=a.type_id
             JOIN performer_profiles p ON p.user_id=a.user_id
             WHERE a.application_id IN ($placeholders) AND t.code='stipend'
               AND a.status <> 'Rejected' AND p.trainer_id=?"
        );
        $stmt->execute([...$applicationIds, (int) $trainer['user_id']]);
        $authorized = [];
        foreach ($stmt->fetchAll() as $application) {
            $authorized[(int) $application['application_id']] = $application;
        }
        if (count($authorized) !== count($selectedEntries)) {
            flash_set('error', 'One or more selected stipend records are not assigned to your trainer account.');
            return $back;
        }

        $destDir = ARTEMIS_UPLOAD_PATH . '/trainers/' . $trainer['user_id'];
        if (!is_dir($destDir) && !mkdir($destDir, 0775, true) && !is_dir($destDir)) {
            flash_set('error', 'The private trainer-document folder could not be prepared.');
            return $back;
        }
        $originalName = basename($file->getClientOriginalName());
        $mimeType = $file->getMimeType();
        $fileSize = (int) $file->getSize();
        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        try {
            $file->move($destDir, $safeName);
        } catch (\Throwable $e) {
            flash_set('error', 'The attendance sheet could not be saved. Please try again.');
            return $back;
        }
        $relativePath = 'uploads/documents/trainers/' . $trainer['user_id'] . '/' . $safeName;

        $ownsTransaction = !$pdo->inTransaction();
        try {
            if ($ownsTransaction) $pdo->beginTransaction();
            ksort($selectedEntries, SORT_NUMERIC);
            foreach (array_keys($selectedEntries) as $applicationId) {
                $application = $this->lockStipendApplication($pdo, $applicationId);
                $assignedTrainer = DB::table('performer_profiles')->where('user_id', $authorized[$applicationId]['user_id'])
                    ->lockForUpdate()->value('trainer_id');
                $disbursement = $this->stipendDisbursement($pdo, $applicationId);
                if (!$application || $application['status'] === 'Rejected' || (int) $assignedTrainer !== (int) $trainer['user_id']
                    || ($disbursement['status'] ?? null) === 'Released') {
                    if ($ownsTransaction) $pdo->rollBack();
                    @unlink($destDir . '/' . $safeName);
                    flash_set('error', 'A selected stipend record is closed or no longer assigned to you. Review the student list and submit again.');
                    return $back;
                }
            }
            $periodLabel = mb_substr(date('M j, Y', strtotime($activityDate)) . ' - ' . $activityName, 0, 80);
            $stmt = $pdo->prepare(
                "INSERT INTO trainer_documents
                 (trainer_user_id,engagement_id,period_label,document_type,original_name,storage_path,mime_type,file_size,uploaded_by)
                 VALUES (:trainer,NULL,:period,'IAWAAR',:name,:path,:mime,:size,:uploaded_by)"
            );
            $stmt->execute([
                'trainer' => $trainer['user_id'], 'period' => $periodLabel, 'name' => $originalName,
                'path' => $relativePath, 'mime' => $mimeType, 'size' => $fileSize,
                'uploaded_by' => $trainer['user_id'],
            ]);
            $documentId = (int) $pdo->lastInsertId();

            $insert = $pdo->prepare(
                "INSERT INTO stipend_attendance_entries
                 (application_id,student_user_id,trainer_user_id,event_id,activity_name,activity_date,activity_type,
                  time_in,time_out,break_minutes,hours_rendered,performance_score,trainer_remarks,trainer_document_id,evidence_reference,
                  verification_status,recorded_by)
                 VALUES (:application,:student,:trainer,:event,:activity,:date,:type,:time_in,:time_out,:break_minutes,:hours,:score,:remarks,
                         :document,:reference,'Submitted',:recorded_by)"
            );
            $potentialAmount = 0.0;
            foreach ($selectedEntries as $applicationId => $entry) {
                $insert->execute([
                    'application' => $applicationId,
                    'student' => $authorized[$applicationId]['user_id'],
                    'trainer' => $trainer['user_id'],
                    'event' => $eventId,
                    'activity' => $activityName,
                    'date' => date('Y-m-d', strtotime($activityDate)),
                    'type' => $activityType,
                    'time_in' => $entry['time_in'],
                    'time_out' => $entry['time_out'],
                    'break_minutes' => $entry['break_minutes'],
                    'hours' => $entry['hours'],
                    'score' => $entry['score'],
                    'remarks' => $entry['remarks'],
                    'document' => $documentId,
                    'reference' => $reference,
                    'recorded_by' => $trainer['user_id'],
                ]);
                $potentialAmount += $entry['hours'] * 60.00;
                $this->refreshStipendDisbursement($pdo, $applicationId);
            }
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            @unlink($destDir . '/' . $safeName);
            if ($e instanceof \PDOException && (string) $e->getCode() === '23000') {
                flash_set('error', 'This attendance-sheet reference is already recorded for one of the selected students.');
                return $back;
            }
            throw $e;
        }

        $count = count($selectedEntries);
        flash_set('success', "{$count} student attendance record(s) submitted. Potential stipend: Php " . number_format($potentialAmount, 2) . '; OCA verification is required.');
        return $back;
    }

    public function submitHonorariumClaim(Request $request)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $this->lockEngagement((int) $request->input('engagement_id'));
            return $this->submitPeriodClaim($request);
        });
    }

    private function lockEngagement(int $id): void
    {
        $lock = getDB()->prepare('SELECT engagement_id FROM trainer_service_engagements WHERE engagement_id=? FOR UPDATE');
        $lock->execute([$id]);
        $lock->fetchColumn();
    }

    private function submitPeriodClaim(Request $request)
    {
        $trainer = current_user();
        $engagementId = (int) $request->input('engagement_id', 0);
        $periodStart = trim((string) $request->input('period_start', ''));
        $periodEnd = trim((string) $request->input('period_end', ''));
        $back = redirect()->route('trainer.dashboard', ['tab' => 'records'])
            ->with('trainer_service_category', 'claims');
        if ($engagementId <= 0 || !strtotime($periodStart) || !strtotime($periodEnd)
            || strtotime($periodEnd) < strtotime($periodStart)) {
            flash_set('error', 'Select an engagement and a valid claim period.');
            return $back;
        }

        $pdo = getDB();
        $engagement = $this->trainerEngagement($pdo, $engagementId, (int) $trainer['user_id']);
        if (!$engagement || !in_array($engagement['status'], ['Approved', 'Active', 'Completed'], true)) {
            flash_set('error', 'The selected engagement is not eligible for an honorarium claim.');
            return $back;
        }
        $start = date('Y-m-d', strtotime($periodStart));
        $end = date('Y-m-d', strtotime($periodEnd));
        if ($start < $engagement['start_date'] || $end > $engagement['end_date']) {
            flash_set('error', 'The claim period must stay within the recorded contract period.');
            return $back;
        }

        $stmt = $pdo->prepare(
            'SELECT hourly_rate FROM trainer_evaluations
             WHERE trainer_user_id=:trainer AND hourly_rate IS NOT NULL
             ORDER BY created_at DESC,evaluation_id DESC LIMIT 1'
        );
        $stmt->execute(['trainer' => $trainer['user_id']]);
        $rate = $stmt->fetchColumn();
        if ($rate === false || (float) $rate <= 0) {
            flash_set('error', 'OCA must record your approved hourly rate before a claim can be generated.');
            return $back;
        }

        [$hours, $amount] = $this->trainerClaimTotals($pdo, $engagementId, $start, $end, (float) $rate);
        if ($hours <= 0) {
            flash_set('error', 'No OCA-verified attendance falls within this claim period.');
            return $back;
        }

        $overlap = $pdo->prepare("SELECT request_reference FROM honorarium_claims WHERE engagement_id=? AND period_start<=? AND period_end>=? LIMIT 1 FOR UPDATE");
        $overlap->execute([$engagementId, $end, $start]);
        if ($existing = $overlap->fetchColumn()) {
            flash_set('success', "Payment request {$existing} already covers dates in this period. See the payment tracker.");
            return $back;
        }

        $reference = 'HON-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO honorarium_claims
                 (trainer_user_id,engagement_id,period_start,period_end,hourly_rate,verified_hours,gross_amount,status,request_reference,requested_by)
                 VALUES (:trainer,:engagement,:start,:end,:rate,:hours,:amount,'Submitted',:reference,:requested_by)"
            );
            $stmt->execute([
                'trainer' => $trainer['user_id'], 'engagement' => $engagementId, 'start' => $start, 'end' => $end,
                'rate' => $rate, 'hours' => $hours, 'amount' => $amount, 'reference' => $reference,
                'requested_by' => $trainer['user_id'],
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                flash_set('error', 'A claim for that engagement and period already exists.');
                return $back;
            }
            throw $e;
        }

        flash_set('success', "Claim {$reference} generated from {$hours} verified hour(s).");
        return $back;
    }

    public function uploadTrainerDocument(Request $request)
    {
        $trainer = current_user();
        $documentType = trim((string) $request->input('document_type', ''));
        $periodLabel = trim((string) $request->input('period_label', ''));
        $engagementId = (int) $request->input('engagement_id', 0) ?: null;
        $file = $request->file('document');
        $back = redirect()->route('trainer.dashboard', ['tab' => 'records'])
            ->with('trainer_service_category', 'documents');

        if (!in_array($documentType, self::TRAINER_DOCUMENT_TYPES, true) || $periodLabel === '' || mb_strlen($periodLabel) > 80) {
            flash_set('error', 'Select a document type and enter a valid academic year/season.');
            return $back;
        }
        if (!$file || !$file->isValid() || $file->getSize() > 10 * 1024 * 1024) {
            flash_set('error', 'Attach a valid PDF or image no larger than 10MB.');
            return $back;
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)
            || !upload_content_type_ok($file->getRealPath(), $ext)) {
            flash_set('error', 'Trainer documents must be a valid PDF, JPG, or PNG file.');
            return $back;
        }

        $pdo = getDB();
        if ($engagementId !== null && !$this->trainerEngagement($pdo, $engagementId, (int) $trainer['user_id'])) {
            flash_set('error', 'The selected engagement is not assigned to your account.');
            return $back;
        }

        $destDir = ARTEMIS_UPLOAD_PATH . '/trainers/' . $trainer['user_id'];
        if (!is_dir($destDir) && !mkdir($destDir, 0775, true) && !is_dir($destDir)) {
            flash_set('error', 'The private trainer-document folder could not be prepared.');
            return $back;
        }
        $originalName = basename($file->getClientOriginalName());
        $mimeType = $file->getMimeType();
        $fileSize = (int) $file->getSize();
        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        try {
            $file->move($destDir, $safeName);
        } catch (\Throwable $e) {
            flash_set('error', 'The document could not be saved. Please try again.');
            return $back;
        }
        $relativePath = 'uploads/documents/trainers/' . $trainer['user_id'] . '/' . $safeName;

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO trainer_documents
                 (trainer_user_id,engagement_id,period_label,document_type,original_name,storage_path,mime_type,file_size,uploaded_by)
                 VALUES (:trainer,:engagement,:period,:type,:name,:path,:mime,:size,:uploaded_by)'
            );
            $stmt->execute([
                'trainer' => $trainer['user_id'], 'engagement' => $engagementId, 'period' => $periodLabel,
                'type' => $documentType, 'name' => $originalName, 'path' => $relativePath,
                'mime' => $mimeType, 'size' => $fileSize, 'uploaded_by' => $trainer['user_id'],
            ]);
        } catch (\Throwable $e) {
            @unlink($destDir . '/' . $safeName);
            throw $e;
        }

        flash_set('success', 'Seasonal trainer document uploaded for OCA verification.');
        return $back;
    }

    public function viewTrainerDocument(int $documentId)
    {
        $viewer = current_user();
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM trainer_documents WHERE document_id=:id');
        $stmt->execute(['id' => $documentId]);
        $document = $stmt->fetch();
        if (!$document) abort(404);
        if ($viewer['role'] !== 'admin' && !($viewer['role'] === 'trainer' && (int) $viewer['user_id'] === (int) $document['trainer_user_id'])) {
            abort(403);
        }
        $path = resolve_artemis_document_path($document['storage_path']);
        if ($path === null) abort(404);
        return response()->file($path, artemis_private_document_headers($document['original_name']))->setPrivate();
    }

    public function resubmitTrainerRecord(Request $request, string $kind, int $recordId)
    {
        $trainerId = (int) current_user()['user_id'];
        $back = redirect()->route('trainer.dashboard', ['tab' => 'records'])
            ->with('trainer_service_category', $kind);
        $newFile = null;
        $rules = match ($kind) {
            'attendance' => [
                'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'activity' => ['required', 'string', 'max:180'],
                'hours_rendered' => ['required', 'numeric', 'min:0.01', 'max:24'],
            ],
            'students' => [
                'activity_name' => ['required', 'string', 'max:180'],
                'activity_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'activity_type' => ['required', 'in:Training,Performance,Competition,OCA Service'],
                'time_in' => ['required', 'date_format:H:i'],
                'time_out' => ['required', 'date_format:H:i', 'after:time_in'],
                'break_minutes' => ['required', 'integer', 'in:0,15,30,45,60'],
                'performance_score' => ['nullable', 'numeric', 'between:0,100'],
                'trainer_remarks' => ['nullable', 'string', 'max:1000'],
                'document' => ['nullable', 'file', 'max:10240'],
            ],
            'documents' => [
                'period_label' => ['required', 'string', 'max:80'],
                'document' => ['required', 'file', 'max:10240'],
            ],
            'claims' => [],
        };

        try {
            $data = $request->validate($rules + [
                'correction_note' => ['required', 'string', 'max:1000'],
                'correction_version' => ['required', 'integer', 'min:0'],
            ]);
            $file = $data['document'] ?? null;
            if ($file) {
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || !upload_content_type_ok($file->getRealPath(), $ext)) {
                    throw ValidationException::withMessages(['document' => 'Attach a valid PDF, JPG, or PNG file.']);
                }
            }

            DB::transaction(function () use ($kind, $recordId, $trainerId, $data, $file, &$newFile): void {
                [$table, $idColumn, $statusColumn] = match ($kind) {
                    'attendance' => ['trainer_service_attendance', 'attendance_id', 'verification_status'],
                    'students' => ['stipend_attendance_entries', 'attendance_id', 'verification_status'],
                    'documents' => ['trainer_documents', 'document_id', 'verification_status'],
                    'claims' => ['honorarium_claims', 'claim_id', 'status'],
                };
                $query = DB::table($table)->where($idColumn, $recordId)->where('trainer_user_id', $trainerId);
                $original = $query->first();
                if (!$original) {
                    throw ValidationException::withMessages(['record' => 'This record is unavailable in your Service Records.']);
                }
                $pdo = getDB();
                if (in_array($kind, ['attendance', 'claims'], true)) {
                    $this->lockEngagement((int) $original->engagement_id);
                } elseif ($kind === 'students') {
                    $application = $this->lockStipendApplication($pdo, (int) $original->application_id);
                    $assignedTrainer = $application
                        ? DB::table('performer_profiles')->where('user_id', $application['user_id'])->lockForUpdate()->value('trainer_id')
                        : null;
                    $stipend = $this->stipendDisbursement($pdo, (int) $original->application_id);
                    if (!$application || $application['status'] === 'Rejected' || (int) $assignedTrainer !== $trainerId
                        || ($stipend['status'] ?? null) === 'Released') {
                        throw ValidationException::withMessages(['record' => 'This stipend record is closed or is no longer assigned to you.']);
                    }
                }
                $record = $query->lockForUpdate()->first();
                if (!$record || $record->{$statusColumn} !== 'Returned') {
                    throw ValidationException::withMessages(['record' => 'Only a returned record can be corrected. Refresh to see its current status.']);
                }
                $version = DB::table('trainer_record_corrections')->where('record_kind', $kind)->where('record_id', $recordId)
                    ->latest('id')->lockForUpdate()->value('id');
                if ((int) $version !== (int) $data['correction_version']) {
                    throw ValidationException::withMessages(['record' => 'This record changed after you opened it. Review the latest return note before resubmitting.']);
                }
                $changes = match ($kind) {
                    'attendance' => $this->correctTrainerAttendance($record, $data, $trainerId),
                    'students' => $this->correctStudentAttendance($record, $data, $file, $trainerId, $newFile),
                    'documents' => $this->correctTrainerDocument($record, $data, $file, $trainerId, $newFile),
                    'claims' => $this->correctHonorariumClaim($record, $trainerId),
                };

                DB::table('trainer_record_corrections')->insert([
                    'record_kind' => $kind,
                    'record_id' => $recordId,
                    'trainer_user_id' => $trainerId,
                    'return_reason' => $record->review_note,
                    'returned_by' => $record->verified_by,
                    'returned_at' => $record->verified_at,
                    'correction_note' => $data['correction_note'],
                    'previous_values' => json_encode(array_intersect_key((array) $record, $changes), JSON_THROW_ON_ERROR),
                    'corrected_values' => json_encode($changes, JSON_THROW_ON_ERROR),
                    'resubmitted_at' => now(),
                ]);
                $query->update($changes + [
                    $statusColumn => 'Submitted',
                    'review_note' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($newFile !== null) @unlink($newFile);
            if (!$exception instanceof ValidationException) throw $exception;
            flash_set('error', $exception->validator->errors()->first());
            return $back->with('trainer_correction_record', $kind . '-' . $recordId)
                ->withInput($request->except(['_token', 'csrf_token', 'document']));
        }

        flash_set('success', 'Correction submitted. OCA can review the same record again.');
        return $back;
    }

    private function correctTrainerAttendance(object $record, array $data, int $trainerId): array
    {
        $engagement = $this->trainerEngagement(getDB(), (int) $record->engagement_id, $trainerId);
        $date = $data['service_date'];
        if (!$engagement || !in_array($engagement['status'], ['Approved', 'Active', 'Completed'], true)
            || $date < $engagement['start_date'] || $date > $engagement['end_date']) {
            throw ValidationException::withMessages(['service_date' => 'Use a service date within your approved contract period.']);
        }
        $paidPeriod = DB::table('honorarium_claims')->where('engagement_id', $record->engagement_id)
            ->whereIn('status', ['OCA Verified', 'For Payment', 'Paid'])
            ->where('period_start', '<=', $date)->where('period_end', '>=', $date)
            ->lockForUpdate()->first();
        if ($paidPeriod) {
            throw ValidationException::withMessages(['service_date' => 'OCA must reconcile the approved payment request before the hours for this period can change.']);
        }

        return ['service_date' => $date, 'activity' => $data['activity'], 'hours_rendered' => round((float) $data['hours_rendered'], 2)];
    }

    private function correctStudentAttendance(object $record, array $data, ?UploadedFile $file, int $trainerId, ?string &$newFile): array
    {
        $minutes = (strtotime($data['time_out']) - strtotime($data['time_in'])) / 60 - (int) $data['break_minutes'];
        if ($minutes <= 0) {
            throw ValidationException::withMessages(['time_out' => 'Time out must leave positive attendance hours after the break.']);
        }
        $documentId = $record->trainer_document_id;
        if ($file) {
            $uploaded = $this->storeCorrectionFile($file, $trainerId, $newFile);
            // A batch sheet may already support other students' verified entries.
            $documentId = DB::table('trainer_documents')->insertGetId($uploaded + [
                'trainer_user_id' => $trainerId,
                'document_type' => 'IAWAAR',
                'period_label' => mb_substr($data['activity_date'] . ' - ' . $data['activity_name'], 0, 80),
                'uploaded_by' => $trainerId,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'document_id');
        } else {
            $sheet = DB::table('trainer_documents')->where('document_id', $documentId)->where('trainer_user_id', $trainerId)->lockForUpdate()->first();
            if (!$sheet || $sheet->verification_status === 'Returned' || !resolve_artemis_document_path($sheet->storage_path)) {
                throw ValidationException::withMessages(['document' => 'Attach a corrected certified attendance sheet for this entry.']);
            }
        }

        return [
            'activity_name' => $data['activity_name'],
            'activity_date' => $data['activity_date'],
            'activity_type' => $data['activity_type'],
            'time_in' => $data['time_in'] . ':00',
            'time_out' => $data['time_out'] . ':00',
            'break_minutes' => $data['break_minutes'],
            'hours_rendered' => round($minutes / 60, 2),
            'performance_score' => isset($data['performance_score']) ? round((float) $data['performance_score'], 2) : null,
            'trainer_remarks' => $data['trainer_remarks'] ?? null,
            'trainer_document_id' => $documentId,
        ];
    }

    private function correctTrainerDocument(object $record, array $data, UploadedFile $file, int $trainerId, ?string &$newFile): array
    {
        if (DB::table('stipend_attendance_entries')->where('trainer_document_id', $record->document_id)
            ->where('verification_status', 'Verified')->lockForUpdate()->first(['attendance_id'])) {
            throw ValidationException::withMessages(['document' => 'This sheet supports verified attendance. Submit a replacement on the specific returned student attendance entry.']);
        }

        return $this->storeCorrectionFile($file, $trainerId, $newFile) + ['period_label' => $data['period_label']];
    }

    private function correctHonorariumClaim(object $record, int $trainerId): array
    {
        $engagement = $this->trainerEngagement(getDB(), (int) $record->engagement_id, $trainerId);
        if (!$engagement || !in_array($engagement['status'], ['Approved', 'Active', 'Completed'], true)
            || $record->period_start < $engagement['start_date'] || $record->period_end > $engagement['end_date']) {
            throw ValidationException::withMessages(['record' => 'This request needs an eligible contract covering the original payment period.']);
        }
        [$hours, $amount] = $this->trainerClaimTotals(
            getDB(), (int) $record->engagement_id, $record->period_start, $record->period_end, (float) $record->hourly_rate
        );
        if ($hours <= 0) {
            throw ValidationException::withMessages(['record' => 'OCA must verify the attendance in this period before the request returns to review.']);
        }

        return [
            'verified_hours' => $hours,
            'gross_amount' => $amount,
            'verification_reference' => null,
            'payment_reference' => null,
            'payment_date' => null,
        ];
    }

    private function storeCorrectionFile(UploadedFile $file, int $trainerId, ?string &$newFile): array
    {
        $name = bin2hex(random_bytes(16)) . '.' . strtolower($file->getClientOriginalExtension());
        $metadata = [
            'original_name' => basename($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'storage_path' => "uploads/documents/trainers/{$trainerId}/{$name}",
        ];
        try {
            $newFile = $file->move(ARTEMIS_UPLOAD_PATH . '/trainers/' . $trainerId, $name)->getPathname();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['document' => 'The corrected attachment could not be saved. Please try again.']);
        }

        return $metadata;
    }

    public function reviewTrainerAttendance(Request $request)
    {
        $admin = current_user();
        $attendanceId = (int) $request->input('attendance_id', 0);
        $decision = trim((string) $request->input('decision', ''));
        $note = trim((string) $request->input('review_note', ''));
        if ($attendanceId <= 0 || !in_array($decision, ['Verified', 'Returned'], true) || ($decision === 'Returned' && $note === '')) {
            flash_set('error', 'Select a valid attendance decision; a return note is required.');
            return $this->adminTrainerRedirect();
        }
        $pdo = getDB();
        $message = \Illuminate\Support\Facades\DB::transaction(function () use ($pdo, $attendanceId, $decision, $note, $admin) {
            $find = $pdo->prepare('SELECT engagement_id FROM trainer_service_attendance WHERE attendance_id=?');
            $find->execute([$attendanceId]);
            $this->lockEngagement((int) $find->fetchColumn());
            $find = $pdo->prepare("SELECT * FROM trainer_service_attendance WHERE attendance_id=? FOR UPDATE");
            $find->execute([$attendanceId]);
            $entry = $find->fetch();
            if (!$entry) return ['error', 'Attendance is unavailable.'];
            $reopening = $decision === 'Returned' && $entry['verification_status'] === 'Verified';
            if (!$reopening && $entry['verification_status'] !== 'Submitted') {
                return ['error', 'Attendance has already been reviewed or is unavailable.'];
            }

            $date = $entry['service_date'];
            $claim = null;
            if ($decision === 'Verified' || $reopening) {
                $lookup = $pdo->prepare('SELECT * FROM honorarium_claims WHERE engagement_id=? AND period_start<=? AND period_end>=? FOR UPDATE');
                $lookup->execute([$entry['engagement_id'], $date, $date]);
                $claims = $lookup->fetchAll();
                $claim = $claims[0] ?? null;
                if ($reopening && (count($claims) !== 1 || $claim['status'] !== 'Returned')) {
                    return ['error', 'Return the associated payment request before returning previously verified attendance.'];
                }
                if (count($claims) > 1 || ($claim && !in_array($claim['status'], ['Submitted', 'Returned'], true))) {
                    return ['error', 'The service date is in a closed or overlapping payment period. Reconcile the payment record before verifying additional hours.'];
                }
            }

            $rate = (float) ($claim['hourly_rate'] ?? 0);
            if ($decision === 'Verified' && !$claim) {
                $rates = $pdo->prepare('SELECT hourly_rate FROM trainer_evaluations WHERE trainer_user_id=? AND hourly_rate IS NOT NULL ORDER BY created_at DESC,evaluation_id DESC LIMIT 1');
                $rates->execute([$entry['trainer_user_id']]);
                // Hold the request for a rate while preserving verified attendance.
                $rate = (float) $rates->fetchColumn();
            }
            $update = $pdo->prepare('UPDATE trainer_service_attendance SET verification_status=?,review_note=?,verified_by=?,verified_at=NOW() WHERE attendance_id=?');
            $update->execute([$decision, $note ?: null, $admin['user_id'], $attendanceId]);
            if ($decision === 'Returned' && !$reopening) return ['success', 'Attendance returned to the trainer.'];

            [$hours, $amount] = $this->trainerClaimTotals($pdo, $entry['engagement_id'], $claim['period_start'] ?? $date, $claim['period_end'] ?? $date, $rate);
            if ($claim) {
                $reference = $claim['request_reference'];
                $pdo->prepare('UPDATE honorarium_claims SET verified_hours=?,gross_amount=? WHERE claim_id=?')->execute([$hours,$amount,$claim['claim_id']]);
            } else {
                $reference = 'HON-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
                $pdo->prepare("INSERT INTO honorarium_claims (trainer_user_id,engagement_id,period_start,period_end,hourly_rate,verified_hours,gross_amount,status,request_reference,requested_by) VALUES (?,?,?,?,?,?,?,'Submitted',?,?)")
                    ->execute([$entry['trainer_user_id'],$entry['engagement_id'],$date,$date,$rate,$hours,$amount,$reference,$admin['user_id']]);
            }
            if ($reopening) return ['success', 'Attendance returned. The payment request now reflects the remaining verified hours.'];
            if (($claim['status'] ?? null) === 'Returned') return ['success', "Attendance verified. The trainer can resubmit payment request {$reference}."];
            if ($rate <= 0) return ['success', "Attendance verified. Request {$reference} is awaiting the approved hourly rate."];
            return ['success', "Attendance verified. Payment request {$reference} is ready for OCA review."];
        });
        flash_set(...$message);
        return $this->adminTrainerRedirect();
    }

    public function reviewTrainerDocument(Request $request)
    {
        $admin = current_user();
        $documentId = (int) $request->input('document_id', 0);
        $decision = trim((string) $request->input('decision', ''));
        $note = trim((string) $request->input('review_note', ''));
        if ($documentId <= 0 || !in_array($decision, ['Verified', 'Returned'], true) || ($decision === 'Returned' && $note === '')) {
            flash_set('error', 'Select a valid document decision; a return note is required.');
            return $this->adminTrainerRedirect();
        }
        $message = DB::transaction(function () use ($documentId, $decision, $note, $admin) {
            $document = DB::table('trainer_documents')->where('document_id', $documentId);
            if ($document->lockForUpdate()->value('verification_status') !== 'Submitted') {
                return ['error', 'Submitted document was not found or was already reviewed.'];
            }
            if ($decision === 'Returned' && DB::table('stipend_attendance_entries')->where('trainer_document_id', $documentId)
                ->where('verification_status', 'Verified')->lockForUpdate()->first(['attendance_id'])) {
                return ['error', 'This sheet already supports verified attendance. Return the specific pending student attendance entry to request its own replacement sheet.'];
            }
            $document->update([
                'verification_status' => $decision,
                'review_note' => $note ?: null,
                'verified_by' => $admin['user_id'],
                'verified_at' => now(),
            ]);
            return ['success', 'Trainer document review recorded.'];
        }, 3);
        flash_set(...$message);
        return $this->adminTrainerRedirect();
    }

    public function reviewHonorariumClaim(Request $request)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $lookup = getDB()->prepare('SELECT engagement_id FROM honorarium_claims WHERE claim_id=?');
            $lookup->execute([(int) $request->input('claim_id')]);
            $this->lockEngagement((int) $lookup->fetchColumn());
            return $this->advanceHonorariumClaim($request);
        });
    }

    private function advanceHonorariumClaim(Request $request)
    {
        $admin = current_user();
        $claimId = (int) $request->input('claim_id', 0);
        $next = trim((string) $request->input('next_status', ''));
        $reference = trim((string) $request->input('reference', ''));
        $note = trim((string) $request->input('review_note', ''));
        $paymentDate = trim((string) $request->input('payment_date', ''));
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM honorarium_claims WHERE claim_id=:id FOR UPDATE');
        $stmt->execute(['id' => $claimId]);
        $claim = $stmt->fetch();
        if (!$claim) {
            flash_set('error', 'Honorarium claim not found.');
            return $this->adminTrainerRedirect();
        }

        $transitions = [
            'Submitted' => ['OCA Verified', 'Returned', 'Cancelled'],
            'OCA Verified' => ['For Payment', 'Returned'],
            'For Payment' => ['Paid', 'Returned'],
        ];
        if (!in_array($next, $transitions[$claim['status']] ?? [], true)) {
            flash_set('error', 'Only the next documented claim state is allowed.');
            return $this->adminTrainerRedirect();
        }
        if (in_array($next, ['OCA Verified', 'For Payment'], true) && $reference === '') {
            flash_set('error', 'Enter the verification or payment-endorsement reference.');
            return $this->adminTrainerRedirect();
        }
        if ($next === 'Paid' && ($reference === '' || !strtotime($paymentDate))) {
            flash_set('error', 'Payment reference and payment date are required before marking a claim Paid.');
            return $this->adminTrainerRedirect();
        }
        if ($next === 'Returned' && $note === '') {
            flash_set('error', 'Explain what must be corrected.');
            return $this->adminTrainerRedirect();
        }

        if ((float) $claim['hourly_rate'] <= 0 && in_array($next, ['OCA Verified','For Payment','Paid'],true)) {
            $rates = $pdo->prepare('SELECT hourly_rate FROM trainer_evaluations WHERE trainer_user_id=? AND hourly_rate>0 ORDER BY created_at DESC,evaluation_id DESC LIMIT 1');
            $rates->execute([$claim['trainer_user_id']]);
            $claim['hourly_rate'] = $rates->fetchColumn();
            if (!$claim['hourly_rate']) {
                flash_set('error','Record the approved hourly rate before endorsing this request.');
                return $this->adminTrainerRedirect();
            }
        }
        [$hours, $amount] = $this->trainerClaimTotals(
            $pdo, (int) $claim['engagement_id'], $claim['period_start'], $claim['period_end'], (float) $claim['hourly_rate']
        );
        if (in_array($next, ['OCA Verified', 'For Payment', 'Paid'], true) && $hours <= 0) {
            flash_set('error', 'The claim has no verified attendance and cannot advance.');
            return $this->adminTrainerRedirect();
        }

        $verificationReference = $next === 'OCA Verified' ? $reference : $claim['verification_reference'];
        $paymentReference = in_array($next, ['For Payment', 'Paid'], true) ? $reference : $claim['payment_reference'];
        $resolvedPaymentDate = $next === 'Paid' ? date('Y-m-d', strtotime($paymentDate)) : $claim['payment_date'];
        $stmt = $pdo->prepare(
            'UPDATE honorarium_claims SET status=:status,hourly_rate=:approved_rate,verified_hours=:hours,gross_amount=:amount,
             verification_reference=:verification_reference,payment_reference=:payment_reference,
             payment_date=:payment_date,review_note=:note,verified_by=:admin,verified_at=NOW()
             WHERE claim_id=:id'
        );
        $stmt->execute([
            'status' => $next, 'approved_rate' => $claim['hourly_rate'], 'hours' => $hours, 'amount' => $amount,
            'verification_reference' => $verificationReference,
            'payment_reference' => $paymentReference,
            'payment_date' => $resolvedPaymentDate,
            'note' => $note ?: null, 'admin' => $admin['user_id'], 'id' => $claimId,
        ]);
        flash_set('success', "Honorarium claim moved to {$next}.");
        return $this->adminTrainerRedirect();
    }

    public function recordStipendAttendance(Request $request)
    {
        $admin = current_user();
        $applicationId = (int) $request->input('application_id', 0);
        $eventId = (int) $request->input('event_id', 0) ?: null;
        $activityDate = trim((string) $request->input('activity_date', ''));
        $type = trim((string) $request->input('activity_type', ''));
        $wholeHoursInput = $request->input('hours_whole');
        $minutesInput = $request->input('minutes_rendered');
        if ($wholeHoursInput !== null || $minutesInput !== null) {
            $wholeHoursText = trim((string) $wholeHoursInput);
            $minutesText = trim((string) $minutesInput);
            $validComponents = preg_match('/^\d+$/', $wholeHoursText)
                && preg_match('/^\d+$/', $minutesText)
                && (int) $wholeHoursText <= 24
                && in_array((int) $minutesText, [0, 15, 30, 45], true);
            $hours = $validComponents
                ? (int) $wholeHoursText + ((int) $minutesText / 60)
                : null;
        } else {
            // Retain compatibility with existing integrations that post decimal hours.
            $hours = $request->input('hours_rendered');
        }
        $reference = trim((string) $request->input('evidence_reference', ''));
        if ($applicationId <= 0 || !strtotime($activityDate) || !in_array($type, ['Training', 'Performance', 'Competition', 'OCA Service'], true)
            || !is_numeric($hours) || (float) $hours <= 0 || (float) $hours > 24 || $reference === '') {
            flash_set('error', 'Select a stipend application and enter valid verified attendance details.');
            return $this->adminFinanceRedirect();
        }
        $pdo = getDB();
        if ($eventId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM events WHERE event_id=:id');
            $stmt->execute(['id' => $eventId]);
            if (!(int) $stmt->fetchColumn()) {
                flash_set('error', 'Selected event was not found.');
                return $this->adminFinanceRedirect();
            }
        }
        try {
            return DB::transaction(function () use ($pdo, $applicationId, $eventId, $activityDate, $type, $hours, $reference, $admin) {
                $application = $this->lockStipendApplication($pdo, $applicationId);
                if (!$application || $application['status'] === 'Rejected') {
                    flash_set('error', 'Eligible stipend application not found.');
                    return $this->adminFinanceRedirect();
                }
                $disbursement = $this->stipendDisbursement($pdo, $applicationId);
                if (($disbursement['status'] ?? null) === 'Released') {
                    flash_set('error', 'A released stipend cannot accept additional payable hours.');
                    return $this->adminFinanceRedirect();
                }
                $stmt = $pdo->prepare(
                    "INSERT INTO stipend_attendance_entries
                     (application_id,student_user_id,event_id,activity_date,activity_type,hours_rendered,evidence_reference,verification_status,recorded_by,verified_by,verified_at)
                     VALUES (:application,:student,:event,:date,:type,:hours,:reference,'Verified',:admin,:admin2,NOW())"
                );
                $stmt->execute([
                    'application' => $applicationId, 'student' => $application['user_id'], 'event' => $eventId,
                    'date' => date('Y-m-d', strtotime($activityDate)), 'type' => $type, 'hours' => round((float) $hours, 2),
                    'reference' => $reference, 'admin' => $admin['user_id'], 'admin2' => $admin['user_id'],
                ]);
                $this->refreshStipendDisbursement($pdo, $applicationId);
                flash_set('success', 'Verified stipend attendance recorded and the amount was recalculated.');
                return $this->adminFinanceRedirect();
            });
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                flash_set('error', 'That evidence reference is already recorded for this stipend application.');
                return $this->adminFinanceRedirect();
            }
            throw $e;
        }
    }

    public function reviewStipendAttendance(Request $request)
    {
        $admin = current_user();
        $attendanceId = (int) $request->input('attendance_id', 0);
        $decision = trim((string) $request->input('decision', ''));
        $note = trim((string) $request->input('review_note', ''));
        if ($attendanceId <= 0 || !in_array($decision, ['Verified', 'Returned'], true)
            || ($decision === 'Returned' && $note === '')) {
            flash_set('error', 'Select Verify or Return; explain any returned attendance record.');
            return $this->adminFinanceRedirect();
        }

        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT application_id FROM stipend_attendance_entries WHERE attendance_id=:id');
        $stmt->execute(['id' => $attendanceId]);
        $entry = $stmt->fetch();
        if (!$entry) {
            flash_set('error', 'Submitted student attendance was not found or was already reviewed.');
            return $this->adminFinanceRedirect();
        }
        return DB::transaction(function () use ($pdo, $entry, $decision, $note, $attendanceId, $admin) {
            $applicationId = (int) $entry['application_id'];
            $application = $this->lockStipendApplication($pdo, $applicationId);
            $record = $this->stipendDisbursement($pdo, $applicationId);
            if (!$application || ($decision === 'Verified' && $application['status'] === 'Rejected')) {
                flash_set('error', 'Eligible stipend application not found.');
                return $this->adminFinanceRedirect();
            }
            if ($decision === 'Verified' && ($record['status'] ?? null) === 'Released') {
                flash_set('error', 'A released stipend cannot accept additional payable hours.');
                return $this->adminFinanceRedirect();
            }

            if ($decision === 'Verified') {
                $documentId = DB::table('stipend_attendance_entries')->where('attendance_id', $attendanceId)
                    ->where('verification_status', 'Submitted')->value('trainer_document_id');
                if ($documentId && DB::table('trainer_documents')->where('document_id', $documentId)
                    ->lockForUpdate()->value('verification_status') === 'Returned') {
                    flash_set('error', 'Return this attendance entry so the trainer can replace its returned certified sheet.');
                    return $this->adminFinanceRedirect();
                }
            }

            $stmt = $pdo->prepare(
                'UPDATE stipend_attendance_entries SET verification_status=:decision,review_note=:note,
                 verified_by=:admin,verified_at=NOW() WHERE attendance_id=:id AND verification_status=\'Submitted\''
            );
            $stmt->execute([
                'decision' => $decision,
                'note' => $note ?: null,
                'admin' => $admin['user_id'],
                'id' => $attendanceId,
            ]);
            if ($stmt->rowCount() !== 1) {
                flash_set('error', 'Submitted student attendance was not found or was already reviewed.');
                return $this->adminFinanceRedirect();
            }
            $total = $decision === 'Verified' ? $this->refreshStipendDisbursement($pdo, $applicationId) : null;
            flash_set(
                'success',
                $decision === 'Verified'
                    ? 'Attendance verified. Stipend automatically recalculated to Php ' . number_format((float) $total['computed_amount'], 2) . ' from ' . rtrim(rtrim(number_format((float) $total['verified_hours'], 2), '0'), '.') . ' hour(s).'
                    : 'Attendance returned to the trainer and excluded from the stipend calculation.'
            );
            return $this->adminFinanceRedirect();
        }, 3);
    }

    public function advanceStipendDisbursement(Request $request)
    {
        $admin = current_user();
        $applicationId = (int) $request->input('application_id', 0);
        $next = trim((string) $request->input('next_status', ''));
        $committeeReference = trim((string) $request->input('committee_reference', ''));
        $authorityReference = trim((string) $request->input('authority_reference', ''));
        $paymentReference = trim((string) $request->input('payment_reference', ''));
        $paymentDate = trim((string) $request->input('payment_date', ''));
        $note = trim((string) $request->input('review_note', ''));
        $pdo = getDB();
        return DB::transaction(function () use ($pdo, $applicationId, $next, $committeeReference, $authorityReference, $paymentReference, $paymentDate, $note, $admin) {
            $application = $this->lockStipendApplication($pdo, $applicationId);
            if (!$application || $application['status'] === 'Rejected') {
                flash_set('error', 'Eligible stipend application not found.');
                return $this->adminFinanceRedirect();
            }
            if (in_array($next, ['For Release', 'Released'], true) && $application['status'] !== 'Approved') {
                flash_set('error', 'Approve the stipend application before moving the payment to release.');
                return $this->adminFinanceRedirect();
            }
            $record = $this->refreshStipendDisbursement($pdo, $applicationId);
            $transitions = [
                'Evidence Review' => ['OCA Verified', 'Returned'],
                'Returned' => ['Evidence Review'],
                'OCA Verified' => ['For Release', 'Returned'],
                'For Release' => ['Released', 'Returned'],
            ];
            if (!in_array($next, $transitions[$record['status']] ?? [], true)) {
                flash_set('error', 'Only the next documented stipend state is allowed.');
                return $this->adminFinanceRedirect();
            }
            if ($next === 'OCA Verified' && ((float) $record['verified_hours'] <= 0 || $committeeReference === '' || $authorityReference === '')) {
                flash_set('error', 'Verified hours, the OCA evaluation reference, and the OCA decision reference are required.');
                return $this->adminFinanceRedirect();
            }
            if ($next === 'Released' && ($paymentReference === '' || !strtotime($paymentDate)
                || date('Y-m-d', strtotime($paymentDate)) !== $paymentDate || $paymentDate > today()->toDateString())) {
                flash_set('error', 'Enter a payment reference and a valid release date no later than today.');
                return $this->adminFinanceRedirect();
            }
            if ($next === 'Returned' && $note === '') {
                flash_set('error', 'Explain what must be corrected.');
                return $this->adminFinanceRedirect();
            }
            $stmt = $pdo->prepare(
                'UPDATE stipend_disbursements SET status=:status,
                 committee_reference=COALESCE(:committee,committee_reference),authority_reference=COALESCE(:authority,authority_reference),
                 payment_reference=COALESCE(:payment,payment_reference),payment_date=COALESCE(:payment_date,payment_date),
                 review_note=:note,verified_by=:admin,verified_at=CASE WHEN :verified=1 THEN NOW() ELSE verified_at END
                 WHERE application_id=:application'
            );
            $stmt->execute([
                'status' => $next, 'committee' => $next === 'OCA Verified' ? $committeeReference : null,
                'authority' => $next === 'OCA Verified' ? $authorityReference : null,
                'payment' => $next === 'Released' ? $paymentReference : null, 'payment_date' => $next === 'Released' ? date('Y-m-d', strtotime($paymentDate)) : null,
                'note' => $note ?: null, 'admin' => $admin['user_id'], 'verified' => $next === 'OCA Verified' ? 1 : 0,
                'application' => $applicationId,
            ]);
            if ($next === 'Released') {
                $pdo->prepare("UPDATE benefit_records b JOIN stipend_disbursements s ON s.application_id=b.application_id
                               SET b.amount=s.computed_amount WHERE b.application_id=:application AND b.benefit_type='Stipend'")
                    ->execute(['application' => $applicationId]);
            }
            flash_set('success', "Stipend record moved to {$next}.");
            return $this->adminFinanceRedirect();
        });
    }

    public function paymentRequest(string $kind, int $id)
    {
        $pdo = getDB();
        if ($kind === 'stipend') {
            $query = $pdo->prepare("SELECT a.application_code reference,CONCAT(u.first_name,' ',u.last_name) payee,
                d.rate_per_hour rate,d.verified_hours hours,d.computed_amount amount,d.status FROM stipend_disbursements d
                JOIN applications a ON a.application_id=d.application_id JOIN users u ON u.user_id=a.user_id
                WHERE d.application_id=? AND a.status<>'Rejected' AND d.verified_hours>0");
            $query->execute([$id]);
            $record = $query->fetch();
            $items = $pdo->prepare("SELECT activity_date service_date,activity_type activity,hours_rendered,evidence_reference
                FROM stipend_attendance_entries WHERE application_id=? AND verification_status='Verified' ORDER BY activity_date,attendance_id");
            $items->execute([$id]);
        } else {
            $query = $pdo->prepare("SELECT c.request_reference reference,CONCAT(u.first_name,' ',u.last_name) payee,
                c.hourly_rate rate,c.verified_hours hours,c.gross_amount amount,c.status,c.engagement_id,c.period_start,c.period_end
                FROM honorarium_claims c JOIN users u ON u.user_id=c.trainer_user_id WHERE c.claim_id=?");
            $query->execute([$id]);
            $record = $query->fetch();
            abort_unless($record,404);
            $items = $pdo->prepare("SELECT service_date,activity,hours_rendered,evidence_reference FROM trainer_service_attendance
                WHERE engagement_id=? AND service_date BETWEEN ? AND ? AND verification_status='Verified' ORDER BY service_date,attendance_id");
            $items->execute([$record['engagement_id'],$record['period_start'],$record['period_end']]);
        }
        abort_unless($record,404);
        return view('pages.payment_request', ['kind'=>$kind,'record'=>$record,'items'=>$items->fetchAll()]);
    }

    private function trainerEngagement(\PDO $pdo, int $engagementId, int $trainerId): array|false
    {
        $stmt = $pdo->prepare('SELECT * FROM trainer_service_engagements WHERE engagement_id=:id AND trainer_user_id=:trainer');
        $stmt->execute(['id' => $engagementId, 'trainer' => $trainerId]);
        return $stmt->fetch();
    }

    private function trainerClaimTotals(\PDO $pdo, int $engagementId, string $start, string $end, float $rate): array
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(hours_rendered),0) FROM trainer_service_attendance
             WHERE engagement_id=:engagement AND verification_status='Verified' AND service_date BETWEEN :start AND :end FOR UPDATE"
        );
        $stmt->execute(['engagement' => $engagementId, 'start' => $start, 'end' => $end]);
        $hours = round((float) $stmt->fetchColumn(), 2);
        return [$hours, round($hours * $rate, 2)];
    }

    private function lockStipendApplication(\PDO $pdo, int $applicationId): array|false
    {
        $stmt = $pdo->prepare(
            "SELECT a.user_id,a.status FROM applications a
             WHERE a.application_id=:id AND a.type_id IN (SELECT type_id FROM application_types WHERE code='stipend')
               AND NOT (a.status='Incomplete' AND EXISTS (
                 SELECT 1 FROM application_status_history h
                 WHERE h.application_id=a.application_id AND h.event_code='stipend_oca_intake'
               )) FOR UPDATE"
        );
        $stmt->execute(['id' => $applicationId]);
        return $stmt->fetch();
    }

    private function stipendDisbursement(\PDO $pdo, int $applicationId): array|false
    {
        $stmt = $pdo->prepare('SELECT * FROM stipend_disbursements WHERE application_id=:application FOR UPDATE');
        $stmt->execute(['application' => $applicationId]);
        return $stmt->fetch();
    }

    private function refreshStipendDisbursement(\PDO $pdo, int $applicationId): array
    {
        $record = $this->stipendDisbursement($pdo, $applicationId);
        if (($record['status'] ?? null) === 'Released') {
            return $record;
        }

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(hours_rendered),0) FROM stipend_attendance_entries WHERE application_id=:application AND verification_status='Verified' FOR UPDATE");
        $stmt->execute(['application' => $applicationId]);
        $hours = round((float) $stmt->fetchColumn(), 2);
        $rate = (float) ($record['rate_per_hour'] ?? 60);
        $amount = round($hours * $rate, 2);
        $totals = ['application' => $applicationId, 'hours' => $hours, 'amount' => $amount];

        if (!$record) {
            $stmt = $pdo->prepare(
                "INSERT INTO stipend_disbursements (application_id,verified_hours,computed_amount,status)
                 VALUES (:application,:hours,:amount,'Evidence Review')"
            );
            $stmt->execute($totals);
        } elseif ((float) $record['verified_hours'] !== $hours || (float) $record['computed_amount'] !== $amount) {
            $stmt = $pdo->prepare(
                "UPDATE stipend_disbursements
                 SET verified_hours=:hours, computed_amount=:amount,
                     committee_reference=NULL, authority_reference=NULL, verified_by=NULL, verified_at=NULL,
                     review_note=CASE WHEN status IN ('OCA Verified','For Release')
                         THEN 'Verified attendance changed. Review the revised amount and record the approval references again.'
                         ELSE review_note END,
                     status='Evidence Review'
                 WHERE application_id=:application"
            );
            $stmt->execute($totals);
        } else {
            return $record;
        }

        return $this->stipendDisbursement($pdo, $applicationId);
    }

    private function adminFinanceRedirect()
    {
        return redirect()->route('admin.stipends.index');
    }

    private function adminTrainerRedirect()
    {
        return redirect()->route('admin.dashboard', ['section' => 'trainers']);
    }
}
