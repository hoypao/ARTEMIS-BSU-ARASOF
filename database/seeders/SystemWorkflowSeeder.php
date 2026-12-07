<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Non-destructive ARTEMIS workflow coverage using existing accounts only.
 *
 * The seeder never creates users, changes credentials, deletes rows, or
 * rewrites an existing workflow. Stable natural keys plus application- and
 * database-level guards make repeated runs idempotent.
 */
class SystemWorkflowSeeder extends Seeder
{
    /** @var array<string, object> */
    private array $users = [];

    /** @var array<string, int> */
    private array $typeIds = [];

    /** @var array<int, object> */
    private array $categories = [];

    private const USERS = [
        'admin' => 'admin@batstate-u.edu.ph',
        'juan' => '23-75900@g.batstate-u.edu.ph',
        'maria' => 'maria.santos@g.batstate-u.edu.ph',
        'carlo' => 'carlo.reyes@g.batstate-u.edu.ph',
        'ana' => 'ana.lim@g.batstate-u.edu.ph',
        'ramon' => 'trainer@batstate-u.edu.ph',
        'liza' => 'liza.fernandez@batstate-u.edu.ph',
        'jerico' => 'jerico.mendoza@batstate-u.edu.ph',
    ];

    /** @var array<string, string> */
    private const CATEGORY_STUDENTS = [
        'Choir (Adlibitum Chorus)' => 'maria',
        'Rondalla (BatStateU Rondalla)' => 'maria',
        'Brass Band (BatStateU Brass Band)' => 'maria',
        'Band (BatStateU Band, MeloPhiles)' => 'maria',
        'Folkloric Dance (Diwayanis Dance Theater)' => 'juan',
        'Modern Dance (Indak Yaman Dance Varsity)' => 'juan',
        'Contemporary Dance (BatStateU Dance Company)' => 'juan',
        'Theater Arts (Dulaang Batangan)' => 'carlo',
        'Film (ALIWANA)' => 'carlo',
        'Visual Arts (BatStateU SIKHA)' => 'ana',
    ];

    /** @var array<string, string> */
    private const CATEGORY_TRAINERS = [
        'Choir (Adlibitum Chorus)' => 'liza',
        'Rondalla (BatStateU Rondalla)' => 'liza',
        'Brass Band (BatStateU Brass Band)' => 'liza',
        'Band (BatStateU Band, MeloPhiles)' => 'liza',
        'Folkloric Dance (Diwayanis Dance Theater)' => 'ramon',
        'Modern Dance (Indak Yaman Dance Varsity)' => 'ramon',
        'Contemporary Dance (BatStateU Dance Company)' => 'ramon',
        'Theater Arts (Dulaang Batangan)' => 'jerico',
        'Film (ALIWANA)' => 'jerico',
        'Visual Arts (BatStateU SIKHA)' => 'jerico',
    ];

    /** @var array<int, array{status:string,stage:int}> */
    private const AUDITION_OUTCOMES = [
        0 => ['status' => 'Rejected', 'stage' => 5],
        1 => ['status' => 'Approved', 'stage' => 5],
        2 => ['status' => 'Evaluation', 'stage' => 3],
        3 => ['status' => 'Under Review', 'stage' => 2],
        4 => ['status' => 'Approved', 'stage' => 5],
        5 => ['status' => 'Evaluation', 'stage' => 3],
        6 => ['status' => 'Pending', 'stage' => 1],
        7 => ['status' => 'Rejected', 'stage' => 5],
        8 => ['status' => 'Approved', 'stage' => 5],
        9 => ['status' => 'Pending', 'stage' => 1],
    ];

    public function run(): void
    {
        \App\Support\FixtureDatabaseGuard::ensure();

        $this->loadExistingReferences();

        DB::transaction(function (): void {
            $profiles = $this->ensureProfilesAndTalents();
            $this->seedCategoryAuditions($profiles);
            $this->seedSupportedApplications();
            $this->seedEventsAndAttendance();
            $this->seedTrainerEvaluations();
        });

        $this->command?->info('ARTEMIS workflow coverage added using existing accounts only. No accounts, credentials, or existing workflow rows were changed.');
    }

    private function loadExistingReferences(): void
    {
        $rows = DB::table('users')->whereIn('email', array_values(self::USERS))->get()->keyBy('email');
        foreach (self::USERS as $key => $email) {
            $user = $rows->get($email);
            if (!$user) {
                throw new RuntimeException("Required existing account is missing: {$email}.");
            }
            $this->users[$key] = $user;
        }

        $this->typeIds = DB::table('application_types')->pluck('type_id', 'code')
            ->map(static fn ($id): int => (int) $id)->all();
        foreach (['audition_recruitment', 'stipend', 'pathfit_exemption', 'bantog_recognition', 'external_invitation', 'appeal_admission'] as $code) {
            if (!isset($this->typeIds[$code])) {
                throw new RuntimeException("Required application type is missing: {$code}.");
            }
        }

        $categories = DB::table('talent_categories')->orderBy('category_id')->get();
        foreach ($categories as $category) {
            if (!isset(self::CATEGORY_STUDENTS[$category->name], self::CATEGORY_TRAINERS[$category->name])) {
                throw new RuntimeException("No existing-account coverage mapping exists for category: {$category->name}.");
            }
            $this->categories[(int) $category->category_id] = $category;
        }
        if (count($this->categories) !== count(self::CATEGORY_STUDENTS)) {
            throw new RuntimeException('The official Talent / Discipline catalog does not match the reviewed coverage plan.');
        }
    }

    /** @return array<string, int> */
    private function ensureProfilesAndTalents(): array
    {
        $profiles = [];
        foreach (array_unique(array_values(self::CATEGORY_STUDENTS)) as $studentKey) {
            $userId = $this->id($studentKey);
            $profileId = (int) DB::table('performer_profiles')->where('user_id', $userId)->value('profile_id');
            if (!$profileId) {
                $trainerKey = $studentKey === 'ana' ? 'jerico' : ($studentKey === 'maria' ? 'liza' : ($studentKey === 'juan' ? 'ramon' : 'jerico'));
                $profileId = (int) DB::table('performer_profiles')->insertGetId([
                    'user_id' => $userId,
                    'troupe_name' => $studentKey === 'ana' ? 'BatStateU SIKHA' : null,
                    'active_member' => 1,
                    'probation_status' => 'None',
                    'trainer_id' => $this->id($trainerKey),
                    'trainer_name' => $this->fullName($trainerKey),
                    'bio' => 'Student Artist profile connected to the official ARTEMIS discipline catalog.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $profiles[$studentKey] = $profileId;
        }

        foreach ($this->categories as $categoryId => $category) {
            $studentKey = self::CATEGORY_STUDENTS[$category->name];
            $exists = DB::table('performer_talents')
                ->where('profile_id', $profiles[$studentKey])
                ->where('category_id', $categoryId)
                ->exists();
            if (!$exists) {
                DB::table('performer_talents')->insert([
                    'profile_id' => $profiles[$studentKey],
                    'category_id' => $categoryId,
                    'proficiency_level' => in_array($studentKey, ['maria', 'juan'], true) ? 'Advanced' : 'Intermediate',
                ]);
            }
        }

        return $profiles;
    }

    /** @param array<string, int> $profiles */
    private function seedCategoryAuditions(array $profiles): void
    {
        foreach (array_values($this->categories) as $index => $category) {
            $number = $index + 1;
            $callCode = 'AUD-2026-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $appCode = 'APP-2026-' . str_pad((string) ($number + 8), 3, '0', STR_PAD_LEFT);
            $studentKey = self::CATEGORY_STUDENTS[$category->name];
            $trainerKey = self::CATEGORY_TRAINERS[$category->name];
            $outcome = self::AUDITION_OUTCOMES[$index];
            $isFinal = in_array($outcome['status'], ['Approved', 'Rejected'], true);

            $callId = (int) DB::table('audition_calls')->where('call_code', $callCode)->value('audition_call_id');
            if (!$callId) {
                $callId = (int) DB::table('audition_calls')->insertGetId([
                    'call_code' => $callCode,
                    'title' => $category->name . ' Audition and Recruitment',
                    'rpag_group' => $category->name,
                    'talent_category_id' => $category->category_id,
                    'status' => $isFinal ? 'Closed' : 'Published',
                    'request_note' => 'Recruitment need documented for the official discipline roster.',
                    'approval_reference' => 'OCA-AR-2026-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                    'registration_opens_at' => $isFinal ? now()->subDays(60) : now()->subDays(7),
                    'registration_closes_at' => $isFinal ? now()->subDays(35) : now()->addDays(21),
                    'audition_at' => $isFinal ? now()->subDays(30)->setTime(9, 0) : now()->addDays(28)->setTime(9, 0),
                    'venue' => 'OCA Cultural Arts Studio ' . $number,
                    'publication_note' => 'Published through the ARTEMIS audition-call workflow.',
                    'created_by' => $this->id('admin'),
                    'created_at' => now()->subDays($isFinal ? 65 : 8),
                    'updated_at' => now(),
                ]);
                $this->seedCallHistory($callId, $isFinal);
            }

            DB::table('audition_call_evaluators')->insertOrIgnore([
                'audition_call_id' => $callId,
                'trainer_id' => $this->id($trainerKey),
                'assigned_by' => $this->id('admin'),
                'assigned_at' => now()->subDays(5),
            ]);

            $applicationId = $this->existingApplication($appCode, $this->id($studentKey), $this->typeIds['audition_recruitment'], $callId);
            if (!$applicationId) {
                $applicationId = (int) DB::table('applications')->insertGetId([
                    'application_code' => $appCode,
                    'user_id' => $this->id($studentKey),
                    'type_id' => $this->typeIds['audition_recruitment'],
                    'audition_call_id' => $callId,
                    'talent_category_id' => $category->category_id,
                    'status' => $outcome['status'],
                    'current_stage' => $outcome['stage'],
                    'details' => 'Audition application for ' . $category->name . '.',
                    'remarks' => $isFinal ? ($outcome['status'] === 'Approved' ? 'Evaluator recommendation accepted; OCA final decision recorded.' : 'Development areas documented; applicant may reapply in a future call.') : null,
                    'reviewed_by' => $outcome['stage'] > 1 ? $this->id('admin') : null,
                    'submitted_at' => now()->subDays($isFinal ? 45 : 2),
                    'decided_at' => $isFinal ? now()->subDays(29) : null,
                    'updated_at' => now(),
                ]);
                $this->seedApplicationHistory($applicationId, $outcome['status'], $outcome['stage'], $studentKey);
            }
            $this->attachRequiredDocuments($applicationId, $appCode, $studentKey, 'audition_recruitment', $category->name);

            if ($outcome['stage'] >= 3) {
                DB::table('audition_ratings')->insertOrIgnore([
                    'application_id' => $applicationId,
                    'trainer_id' => $this->id($trainerKey),
                    'score' => $outcome['status'] === 'Rejected' ? 68 : 88,
                    'decision' => $outcome['status'] === 'Rejected' ? 'Fail' : 'Pass',
                    'remarks' => $outcome['status'] === 'Rejected'
                        ? 'Core technique and ensemble readiness require further development.'
                        : 'Technique, preparation, and ensemble readiness meet the discipline criteria.',
                    'rated_at' => now()->subDays($isFinal ? 31 : 1),
                ]);
            }

            unset($profiles[$studentKey]);
        }
    }

    private function seedSupportedApplications(): void
    {
        $rows = [
            [
                'code' => 'APP-2026-019', 'student' => 'juan', 'type' => 'stipend', 'status' => 'Approved', 'stage' => 5,
                'values' => ['hours_claimed' => 72, 'details' => 'Certified regular rehearsals and University cultural performances for the current academic year.', 'remarks' => 'Required evidence and trainer endorsement verified; stipend approved.', 'reviewed_by' => $this->id('admin'), 'decided_at' => now()->subDay()],
                'endorser' => 'ramon',
            ],
            [
                'code' => 'APP-2026-020', 'student' => 'maria', 'type' => 'pathfit_exemption', 'status' => 'Approved', 'stage' => 5,
                'values' => ['pathfit_subject_code' => 'PATHFIT 2', 'pathfit_section' => 'BSED-2201', 'pathfit_semester' => '1st', 'pathfit_academic_year' => $this->academicYear(), 'pathfit_grade_transmittal_status' => 'Pending', 'details' => 'Completed RPAG training equivalency evidence for PATHFit review.', 'remarks' => 'Initial and final evidence verified; grade 1.00 approved for transmittal.', 'decided_at' => now()->subDay()],
                'endorser' => 'liza',
                'optional' => ['membership', 'performance_proof'],
            ],
            [
                'code' => 'APP-2026-021', 'student' => 'ana', 'type' => 'bantog_recognition', 'status' => 'Approved', 'stage' => 5,
                'values' => ['bantog_category' => 'BANTOG sa Larangan ng Sining Biswal', 'bantog_award_title' => 'BANTOG sa Larangan ng Sining Biswal', 'bantog_score_training' => 18, 'bantog_score_production' => 36, 'bantog_score_award' => 34, 'details' => 'Visual Arts recognition application with documented training, production, and award evidence.', 'remarks' => 'Evaluation score 88/100; final recognition approved.', 'reviewed_by' => $this->id('admin'), 'decided_at' => now()->subDay()],
                'endorser' => 'jerico',
            ],
            [
                'code' => 'APP-2026-022', 'student' => 'carlo', 'type' => 'external_invitation', 'status' => 'Approved', 'stage' => 5,
                'values' => ['details' => 'External theater participation endorsed after schedule, invitation, and academic obligations review.', 'remarks' => 'Approved through the OCA and VPAA endorsement workflow.', 'reviewed_by' => $this->id('admin'), 'decided_at' => now()->subDay()],
                'endorser' => 'jerico', 'optional' => ['oath', 'request_form'],
            ],
            [
                'code' => 'APP-2026-023', 'student' => 'ana', 'type' => 'appeal_admission', 'status' => 'Under Review', 'stage' => 2,
                'values' => ['details' => 'Authenticated BSU admission-appeal record for OCA documentary screening.', 'remarks' => 'OCA screening is in progress.', 'reviewed_by' => $this->id('admin')],
                'endorser' => 'jerico',
            ],
        ];

        foreach ($rows as $row) {
            $applicationId = $this->existingApplication($row['code'], $this->id($row['student']), $this->typeIds[$row['type']]);
            if (!$applicationId) {
                $applicationId = (int) DB::table('applications')->insertGetId([
                    'application_code' => $row['code'],
                    'user_id' => $this->id($row['student']),
                    'type_id' => $this->typeIds[$row['type']],
                    'status' => $row['status'],
                    'current_stage' => $row['stage'],
                    'submitted_at' => now()->subDays(7),
                    'updated_at' => now(),
                ] + $row['values']);
                $this->seedApplicationHistory($applicationId, $row['status'], $row['stage'], $row['student']);
            }
            $this->attachRequiredDocuments($applicationId, $row['code'], $row['student'], $row['type'], $row['type'], $row['optional'] ?? []);

            DB::table('application_endorsements')->insertOrIgnore([
                'application_id' => $applicationId,
                'trainer_user_id' => $this->id($row['endorser']),
                'note' => 'Trainer reviewed the submitted evidence and endorsed the application workflow.',
                'endorsed_at' => now()->subDays(5),
            ]);

            if ($row['status'] === 'Approved') {
                $this->ensureBenefit($applicationId, $row);
            }
        }
    }

    private function ensureBenefit(int $applicationId, array $row): void
    {
        $map = ['stipend' => 'Stipend', 'pathfit_exemption' => 'PATHFit Exemption', 'bantog_recognition' => 'BANTOG Recognition'];
        if (!isset($map[$row['type']]) || DB::table('benefit_records')->where('application_id', $applicationId)->where('benefit_type', $map[$row['type']])->exists()) {
            return;
        }

        $benefitType = $map[$row['type']];
        $periodExists = DB::table('benefit_records')
            ->where('user_id', $this->id($row['student']))
            ->where('benefit_type', $benefitType)
            ->where('academic_year', $this->academicYear())
            ->where('semester', $row['type'] === 'pathfit_exemption' ? '1st' : null)
            ->where('status', 'Active')
            ->exists();
        if ($periodExists) {
            throw new RuntimeException("An active {$benefitType} benefit already exists for this user and period.");
        }

        DB::table('benefit_records')->insert([
            'user_id' => $this->id($row['student']),
            'application_id' => $applicationId,
            'benefit_type' => $benefitType,
            'academic_year' => $this->academicYear(),
            'semester' => $row['type'] === 'pathfit_exemption' ? '1st' : null,
            'amount' => $row['type'] === 'stipend' ? 4320 : null,
            'grade' => $row['type'] === 'pathfit_exemption' ? 1.00 : null,
            'status' => 'Active',
            'remarks' => 'Granted from approved application ' . $row['code'] . '.',
            'granted_at' => now()->subDay(),
        ]);
    }

    private function seedEventsAndAttendance(): void
    {
        $events = [
            ['title' => 'Student Artist Orientation and Enrollment Briefing', 'type' => 'Orientation', 'days' => 7, 'travel' => 0, 'status' => 'Upcoming'],
            ['title' => 'Inter-Campus Cultural Arts Competition 2026', 'type' => 'Cultural Competition', 'days' => 14, 'travel' => 1, 'status' => 'Upcoming'],
            ['title' => 'RPAG General Rehearsal and Attendance Validation', 'type' => 'Rehearsal', 'days' => 0, 'travel' => 0, 'status' => 'Ongoing'],
        ];

        $eventIds = [];
        foreach ($events as $event) {
            $sample = \App\Support\PolicyEventSamples::all()[$event['title']];
            $id = (int) DB::table('events')->whereIn('title', [$sample['title'], $event['title']])->orderBy('event_id')->value('event_id');
            if (!$id) {
                $id = (int) DB::table('events')->insertGetId([
                    'title' => $sample['title'],
                    'description' => \App\Support\PolicyEventSamples::description($sample),
                    'event_type' => $event['type'],
                    'event_date' => now()->addDays($event['days'])->toDateString(),
                    'event_time' => '09:00:00',
                    'location' => $event['travel'] ? 'Batangas State University Main Campus' : 'OCA Cultural Hall',
                    'audience' => 'Student Artists',
                    'expected_attendees' => 50,
                    'status' => $event['status'],
                    'color_hex' => $event['travel'] ? '#D4AF37' : '#B11226',
                    'requires_travel' => $event['travel'],
                    'created_by' => $this->id('admin'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $eventIds[$event['title']] = $id;
        }

        $this->insertAttendance($eventIds[$events[0]['title']], 'maria', 'Registered', false, false, null);
        $this->insertAttendance($eventIds[$events[1]['title']], 'juan', 'Registered', true, true, 'Travel and Code of Conduct acknowledgments recorded.');
        $this->insertAttendance($eventIds[$events[1]['title']], 'carlo', 'Absent', true, true, 'No-show recorded after the attendance window closed.');
        $this->insertAttendance($eventIds[$events[2]['title']], 'ana', 'Registered', false, false, 'Ready for QR check-in.');
        $this->insertAttendance($eventIds[$events[2]['title']], 'maria', 'Attended', false, false, 'Attendance verified at the venue.');
    }

    private function insertAttendance(int $eventId, string $studentKey, string $status, bool $travel, bool $conduct, ?string $notes): void
    {
        DB::table('event_attendance')->insertOrIgnore([
            'event_id' => $eventId,
            'user_id' => $this->id($studentKey),
            'status' => $status,
            'registered_at' => now()->subDay(),
            'marked_at' => in_array($status, ['Attended', 'Absent'], true) ? now() : null,
            'travel_acknowledged_at' => $travel ? now()->subDay() : null,
            'conduct_acknowledged_at' => $conduct ? now()->subDay() : null,
            'notes' => $notes,
        ]);
    }

    private function seedTrainerEvaluations(): void
    {
        foreach ($this->categories as $category) {
            $trainerKey = self::CATEGORY_TRAINERS[$category->name];
            $trainerId = $this->id($trainerKey);
            if (DB::table('trainer_evaluations')->where('trainer_user_id', $trainerId)->where('discipline', $category->name)->exists()) {
                continue;
            }
            DB::table('trainer_evaluations')->insert([
                'trainer_name' => $this->fullName($trainerKey),
                'trainer_user_id' => $trainerId,
                'discipline' => $category->name,
                'score_experience' => 4,
                'score_recognition' => 4,
                'score_contributions' => 4,
                'score_skills' => 4,
                'score_credentials' => 4,
                'total_score' => 20,
                'recommended_level' => 'Training Specialist IV',
                'recommended_salary_grade' => 22,
                'evaluated_by' => $this->id('admin'),
                'created_at' => now(),
            ]);
        }
    }

    private function seedCallHistory(int $callId, bool $closed): void
    {
        $events = [
            [null, 'Draft', 'Recruitment requirement recorded.'],
            ['Draft', 'Endorsed for Approval', 'OCA Head endorsement recorded.'],
            ['Endorsed for Approval', 'Approved', 'Approval authority reference recorded.'],
            ['Approved', 'Published', 'Registration published to Student Artists.'],
        ];
        if ($closed) {
            $events[] = ['Published', 'Closed', 'Audition completed and results recorded.'];
        }
        foreach ($events as $offset => [$from, $to, $note]) {
            DB::table('audition_call_history')->insert([
                'audition_call_id' => $callId,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $this->id('admin'),
                'changed_at' => now()->subDays(count($events) - $offset),
            ]);
        }
    }

    private function seedApplicationHistory(int $applicationId, string $status, int $stage, string $studentKey): void
    {
        $events = [[1, 'Pending', 'Application submitted with required evidence.', $studentKey]];
        if ($stage >= 2) $events[] = [2, 'Under Review', 'OCA documentary review recorded.', 'admin'];
        if ($stage >= 3) $events[] = [3, 'Evaluation', 'Application forwarded for role-based evaluation.', 'admin'];
        if ($stage >= 4) $events[] = [4, 'Evaluation', 'Approval authority review recorded.', 'admin'];
        if ($stage >= 5) $events[] = [5, $status, 'Final decision and supporting remarks recorded.', 'admin'];
        foreach ($events as $offset => [$historyStage, $historyStatus, $remarks, $actorKey]) {
            DB::table('application_status_history')->insert([
                'application_id' => $applicationId,
                'stage' => $historyStage,
                'status' => $historyStatus,
                'remarks' => $remarks,
                'changed_by' => $this->id($actorKey),
                'changed_at' => now()->subDays(count($events) - $offset),
            ]);
        }
    }

    /** @param array<int, string> $optionalKeys */
    private function attachRequiredDocuments(int $applicationId, string $applicationCode, string $studentKey, string $typeCode, string $context, array $optionalKeys = []): void
    {
        $required = array_keys(array_filter(application_document_requirements()[$typeCode] ?? []));
        foreach (array_values(array_unique(array_merge($required, $optionalKeys))) as $key) {
            $label = ARTEMIS_DOCUMENT_CATALOG[$key] ?? $key;
            $relativePath = 'uploads/documents/' . $this->id($studentKey) . '/' . $applicationCode . '/workflow-' . str_replace('_', '-', $key) . '.pdf';
            if (DB::table('application_documents')
                ->where('application_id', $applicationId)
                ->where(function ($query) use ($label, $relativePath): void {
                    $query->where('document_type', mb_substr($label, 0, 80))
                        ->orWhere('file_path', $relativePath);
                })->exists()) {
                continue;
            }

            $absolutePath = artemis_document_storage_path($relativePath);
            if ($absolutePath === null) throw new \RuntimeException('Invalid workflow document path.');
            File::ensureDirectoryExists(dirname($absolutePath));
            if (!File::exists($absolutePath)) {
                File::put($absolutePath, $this->evidencePdf($label, $studentKey, $applicationCode, $context));
            }
            DB::table('application_documents')->insert([
                'application_id' => $applicationId,
                'document_type' => $label,
                'file_name' => $label . ' - ' . $this->fullName($studentKey) . '.pdf',
                'file_path' => $relativePath,
                'file_type' => 'pdf',
                'uploaded_at' => now()->subDays(6),
            ]);
        }
    }

    private function existingApplication(string $code, int $userId, int $typeId, ?int $callId = null): int
    {
        $row = DB::table('applications')->where('application_code', $code)->first();
        if (!$row) return 0;
        if ((int) $row->user_id !== $userId || (int) $row->type_id !== $typeId || ($callId !== null && (int) $row->audition_call_id !== $callId)) {
            throw new RuntimeException("Application code {$code} already belongs to a different workflow.");
        }
        return (int) $row->application_id;
    }

    private function evidencePdf(string $title, string $studentKey, string $reference, string $context): string
    {
        $user = $this->users[$studentKey];
        $lines = [
            'ARTEMIS WORKFLOW EVIDENCE RECORD',
            $title,
            'Name: ' . $this->fullName($studentKey),
            'Student ID: ' . ($user->id_number ?? 'Not applicable'),
            'Reference: ' . $reference,
            'Workflow: ' . $context,
            'Recorded for document submission, screening, and access verification.',
        ];
        $content = "BT\n/F1 12 Tf\n72 740 Td\n";
        foreach ($lines as $index => $line) {
            if ($index > 0) $content .= "0 -23 Td\n";
            $content .= '(' . $this->escapePdfText($line) . ") Tj\n";
        }
        $content .= "ET\n";
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            4 => "<< /Length " . strlen($content) . ">>\nstream\n{$content}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n% ARTEMIS\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $object . "\nendobj\n";
        }
        while (strlen($pdf) < 1400) $pdf .= '% ARTEMIS RECORD ' . $reference . "\n";
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($number = 1; $number <= 5; $number++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        return $pdf . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }

    private function escapePdfText(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function academicYear(): string
    {
        $year = (int) now()->format('Y');
        return (int) now()->format('n') >= 6 ? $year . '-' . ($year + 1) : ($year - 1) . '-' . $year;
    }

    private function id(string $key): int
    {
        return (int) $this->users[$key]->user_id;
    }

    private function fullName(string $key): string
    {
        $user = $this->users[$key];
        return trim($user->first_name . ' ' . $user->last_name);
    }
}
