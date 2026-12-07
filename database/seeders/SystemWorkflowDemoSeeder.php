<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Connected, re-runnable demo scenarios for the active ARTEMIS portals.
 *
 * This deliberately uses the existing README demo accounts. It never creates
 * or changes credentials, and it deletes only rows carrying the DEMO codes,
 * titles, IDs, or names declared by this class.
 *
 * Run manually in the development database:
 *
 *   php artisan db:seed --class=SystemWorkflowDemoSeeder
 */
class SystemWorkflowDemoSeeder extends Seeder
{
    private const APPLICATION_CODES = [
        'APP-DEMO-AUD-D',
        'APP-DEMO-AUD-S',
        'APP-DEMO-STIP',
        'APP-DEMO-PATH',
        'APP-DEMO-BANTOG',
        'APP-DEMO-EXT',
        'APP-DEMO-APPEAL',
    ];

    private const AUDITION_CALL_CODES = [
        'AUD-DEMO-DANCE-26',
        'AUD-DEMO-CHOIR-26',
    ];

    private const APPEAL_IDS = [950, 951, 952, 953];

    private const FACULTY_CASES = [
        '[DEMO] Prof. Elena Cruz',
        '[DEMO] Prof. Mateo Reyes',
        '[DEMO] Prof. Lydia Ramos',
    ];

    private const EVENT_TITLES = [
        '[DEMO] Open Campus Arts Orientation',
        '[DEMO] Regional Cultural Competition',
        '[DEMO] Live QR Check-in Rehearsal',
    ];

    private const ANNOUNCEMENT_TITLE = '[DEMO] ARTEMIS Workflow Testing Week';

    /** @var array<string, object> */
    private array $users = [];

    /** @var array<string, int> */
    private array $typeIds = [];

    /** @var array<string, int> */
    private array $talentIds = [];

    public function run(): void
    {
        \App\Support\FixtureDatabaseGuard::ensure();

        $this->loadReferenceData();

        DB::transaction(function (): void {
            $this->clearPreviousDemoRows();
            $this->prepareExistingAccounts();

            $calls = $this->seedAuditionCalls();
            $applications = $this->seedApplications($calls);

            $this->seedApplicationRelations($applications);
            $this->seedAdmissionAppeals();
            $this->seedFacultyComplianceCases();
            $this->seedEventsAndAttendance();
            $this->seedTrainerEvaluation();
            $this->seedAnnouncement();
        });

        $this->command?->info('ARTEMIS demo workflows seeded for Student, OCA Admin, and Trainer.');
        $this->command?->info('Exactly one existing demo student (Maria Santos) is assigned to Choir / Singing.');
    }

    private function loadReferenceData(): void
    {
        $requiredEmails = [
            'juan' => '23-75900@g.batstate-u.edu.ph',
            'maria' => 'maria.santos@g.batstate-u.edu.ph',
            'carlo' => 'carlo.reyes@g.batstate-u.edu.ph',
            'ana' => 'ana.lim@g.batstate-u.edu.ph',
            'admin' => 'admin@batstate-u.edu.ph',
            'ramon' => 'trainer@batstate-u.edu.ph',
            'liza' => 'liza.fernandez@batstate-u.edu.ph',
            'jerico' => 'jerico.mendoza@batstate-u.edu.ph',
        ];

        $rows = DB::table('users')->whereIn('email', array_values($requiredEmails))->get()->keyBy('email');
        foreach ($requiredEmails as $key => $email) {
            if (!isset($rows[$email])) {
                throw new RuntimeException("Missing required demo account: {$email}. Restore the README demo accounts before running this seeder.");
            }
            $this->users[$key] = $rows[$email];
        }

        $this->typeIds = DB::table('application_types')->pluck('type_id', 'code')
            ->map(static fn ($id): int => (int) $id)->all();
        foreach (['audition_recruitment', 'stipend', 'pathfit_exemption', 'bantog_recognition', 'external_invitation', 'appeal_admission'] as $code) {
            if (!isset($this->typeIds[$code])) {
                throw new RuntimeException("Missing application type: {$code}.");
            }
        }

        $this->talentIds = DB::table('talent_categories')->pluck('category_id', 'name')
            ->map(static fn ($id): int => (int) $id)->all();
        foreach ([
            'Choir (Adlibitum Chorus)',
            'Folkloric Dance (Diwayanis Dance Theater)',
            'Theater Arts (Dulaang Batangan)',
            'Visual Arts (BatStateU SIKHA)',
        ] as $name) {
            if (!isset($this->talentIds[$name])) {
                throw new RuntimeException("Missing talent category: {$name}.");
            }
        }
    }

    private function clearPreviousDemoRows(): void
    {
        $applicationIds = DB::table('applications')
            ->whereIn('application_code', self::APPLICATION_CODES)
            ->pluck('application_id');
        if ($applicationIds->isNotEmpty()) {
            // benefit_records uses ON DELETE SET NULL, so remove the demo benefits
            // explicitly before the application rows are deleted.
            DB::table('benefit_records')->whereIn('application_id', $applicationIds)->delete();
            DB::table('applications')->whereIn('application_id', $applicationIds)->delete();
        }

        DB::table('audition_calls')->whereIn('call_code', self::AUDITION_CALL_CODES)->delete();
        DB::table('admission_appeals')->whereIn('appeal_id', self::APPEAL_IDS)->delete();
        DB::table('faculty_noncompliance_complaints')->whereIn('faculty_name', self::FACULTY_CASES)->delete();
        DB::table('events')->whereIn('title', self::EVENT_TITLES)->delete();
        DB::table('trainer_evaluations')
            ->where('discipline', 'Folkloric Dance - DEMO WORKFLOW')
            ->delete();
        DB::table('announcements')->where('title', self::ANNOUNCEMENT_TITLE)->delete();
    }

    private function prepareExistingAccounts(): void
    {
        $profileSpecs = [
            'juan' => [
                'troupe_name' => 'Diwayanis Dance Theater',
                'gwa' => 1.75,
                'active_member' => 1,
                'trainer_id' => $this->id('ramon'),
                'years_active' => 3,
                'bio' => 'Folk-dance performer preparing for the ARTEMIS demo audition workflow.',
                'talent' => 'Folkloric Dance (Diwayanis Dance Theater)',
                'level' => 'Advanced',
            ],
            'maria' => [
                'troupe_name' => 'Adlibitum Chorus',
                'gwa' => 2.10,
                'active_member' => 1,
                'trainer_id' => $this->id('liza'),
                'years_active' => 2,
                'bio' => 'Vocalist used as the single Choir / Singing demo participant.',
                'talent' => 'Choir (Adlibitum Chorus)',
                'level' => 'Expert',
            ],
            'carlo' => [
                'troupe_name' => 'Dulaang Batangan',
                'gwa' => 2.45,
                'active_member' => 0,
                'trainer_id' => $this->id('jerico'),
                'years_active' => 1,
                'bio' => 'Theater applicant used to exercise BANTOG screening and trainer endorsement.',
                'talent' => 'Theater Arts (Dulaang Batangan)',
                'level' => 'Intermediate',
            ],
            'ana' => [
                'troupe_name' => 'BatStateU SIKHA',
                'gwa' => 1.85,
                'active_member' => 1,
                'trainer_id' => $this->id('jerico'),
                'years_active' => 2,
                'bio' => 'Visual Arts student used for PATHFit and BSU admission-appeal workflow testing.',
                'talent' => 'Visual Arts (BatStateU SIKHA)',
                'level' => 'Advanced',
            ],
        ];

        foreach ($profileSpecs as $userKey => $spec) {
            $userId = $this->id($userKey);
            $profileId = DB::table('performer_profiles')->where('user_id', $userId)->value('profile_id');
            $profileValues = [
                'troupe_name' => $spec['troupe_name'],
                'gwa' => $spec['gwa'],
                'active_member' => $spec['active_member'],
                'trainer_id' => $spec['trainer_id'],
                'trainer_name' => $this->fullName($this->userKeyForId($spec['trainer_id'])),
                'years_active' => $spec['years_active'],
                'bio' => $spec['bio'],
                'updated_at' => now(),
            ];

            if ($profileId) {
                DB::table('performer_profiles')->where('profile_id', $profileId)->update($profileValues);
            } else {
                $profileId = DB::table('performer_profiles')->insertGetId($profileValues + [
                    'user_id' => $userId,
                    'probation_status' => 'None',
                    'created_at' => now(),
                ]);
            }

            DB::table('performer_talents')->updateOrInsert(
                ['profile_id' => $profileId, 'category_id' => $this->talentIds[$spec['talent']]],
                ['proficiency_level' => $spec['level']]
            );
        }

        foreach (['juan', 'maria', 'carlo', 'ana'] as $studentKey) {
            $userId = $this->id($studentKey);
            DB::table('users')->where('user_id', $userId)->whereNull('qr_token')->update([
                'qr_token' => hash('sha256', 'artemis-demo-qr-' . $userId),
            ]);
        }
    }

    /** @return array{dance:int,choir:int} */
    private function seedAuditionCalls(): array
    {
        $danceId = DB::table('audition_calls')->insertGetId([
            'call_code' => self::AUDITION_CALL_CODES[0],
            'title' => '[DEMO] Folk Dance Recruitment Audition',
            'rpag_group' => 'Diwayanis Dance Theater',
            'status' => 'Published',
            'request_note' => 'Demo request from the RPAG trainer for additional folk-dance performers.',
            'approval_reference' => 'DEMO-CHANCELLOR-APPROVAL-001',
            'registration_opens_at' => now()->subDays(7),
            'registration_closes_at' => now()->addDays(21),
            'audition_at' => now()->addDays(28)->setTime(9, 0),
            'venue' => 'Dance Studio A',
            'publication_note' => 'Published for end-to-end ARTEMIS role testing.',
            'created_by' => $this->id('admin'),
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(1),
        ]);

        $choirId = DB::table('audition_calls')->insertGetId([
            'call_code' => self::AUDITION_CALL_CODES[1],
            'title' => '[DEMO] Choir Vocal Audition - Completed',
            'rpag_group' => 'Adlibitum Chorus',
            'status' => 'Closed',
            'request_note' => 'Completed demo call retained to show a failed/rejected vocal audition.',
            'approval_reference' => 'DEMO-CHANCELLOR-APPROVAL-002',
            'registration_opens_at' => now()->subDays(60),
            'registration_closes_at' => now()->subDays(35),
            'audition_at' => now()->subDays(30)->setTime(13, 0),
            'venue' => 'OCA Music Room',
            'publication_note' => 'Closed after evaluator results were recorded.',
            'created_by' => $this->id('admin'),
            'created_at' => now()->subDays(65),
            'updated_at' => now()->subDays(29),
        ]);

        $this->seedCallHistory($danceId, [
            [null, 'Draft', 'RPAG recruitment need recorded.', now()->subDays(8)],
            ['Draft', 'Endorsed for Approval', 'OCA Head endorsement recorded.', now()->subDays(7)->addHour()],
            ['Endorsed for Approval', 'Approved', 'Chancellor approval reference recorded.', now()->subDays(6)],
            ['Approved', 'Published', 'Registration opened to Student Artists.', now()->subDays(5)],
        ]);
        $this->seedCallHistory($choirId, [
            [null, 'Draft', 'Choir recruitment need recorded.', now()->subDays(65)],
            ['Draft', 'Endorsed for Approval', 'OCA Head endorsement recorded.', now()->subDays(63)],
            ['Endorsed for Approval', 'Approved', 'Chancellor approval reference recorded.', now()->subDays(61)],
            ['Approved', 'Published', 'Vocal audition registration opened.', now()->subDays(60)],
            ['Published', 'Closed', 'Audition completed and results released.', now()->subDays(29)],
        ]);

        DB::table('audition_call_evaluators')->insert([
            [
                'audition_call_id' => $danceId,
                'trainer_id' => $this->id('ramon'),
                'assigned_by' => $this->id('admin'),
                'assigned_at' => now()->subDays(5),
            ],
            [
                'audition_call_id' => $choirId,
                'trainer_id' => $this->id('liza'),
                'assigned_by' => $this->id('admin'),
                'assigned_at' => now()->subDays(60),
            ],
        ]);

        return ['dance' => (int) $danceId, 'choir' => (int) $choirId];
    }

    /** @param array<int, array{0:?string,1:string,2:string,3:mixed}> $events */
    private function seedCallHistory(int $callId, array $events): void
    {
        foreach ($events as [$from, $to, $note, $changedAt]) {
            DB::table('audition_call_history')->insert([
                'audition_call_id' => $callId,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $this->id('admin'),
                'changed_at' => $changedAt,
            ]);
        }
    }

    /** @return array<string, int> */
    private function seedApplications(array $calls): array
    {
        $applications = [];

        $applications['audition_dance'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-AUD-D',
            'user_id' => $this->id('juan'),
            'type_id' => $this->typeIds['audition_recruitment'],
            'audition_call_id' => $calls['dance'],
            'status' => 'Pending',
            'current_stage' => 1,
            'details' => 'Demo audition: Juan is applying as a folk-dance performer. Trainer rating is intentionally pending.',
            'submitted_at' => now()->subDays(2),
        ], 'audition_recruitment', 'juan', false, [
            [1, 'Pending', 'Application submitted for the published folk-dance audition.', 'juan', now()->subDays(2)],
        ]);

        $applications['audition_singing'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-AUD-S',
            'user_id' => $this->id('maria'),
            'type_id' => $this->typeIds['audition_recruitment'],
            'audition_call_id' => $calls['choir'],
            'status' => 'Rejected',
            'current_stage' => 5,
            'details' => 'Demo vocal audition: Maria is the only Choir / Singing participant in this scenario set.',
            'remarks' => 'Evaluator recommendation was Fail. Applicant may join the next vocal-development workshop and reapply.',
            'reviewed_by' => $this->id('admin'),
            'submitted_at' => now()->subDays(45),
            'decided_at' => now()->subDays(29),
        ], 'audition_recruitment', 'maria', true, [
            [1, 'Pending', 'Vocal audition application submitted.', 'maria', now()->subDays(45)],
            [2, 'Under Review', 'Documents verified by OCA.', 'admin', now()->subDays(40)],
            [3, 'Evaluation', 'Forwarded to the assigned vocal evaluator.', 'admin', now()->subDays(35)],
            [5, 'Rejected', 'Evaluator recommendation was Fail; official OCA result recorded.', 'admin', now()->subDays(29)],
        ]);

        $applications['stipend'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-STIP',
            'user_id' => $this->id('maria'),
            'type_id' => $this->typeIds['stipend'],
            'status' => 'Under Review',
            'current_stage' => 2,
            'details' => 'Stipend request covering certified rehearsals and University performances for the current academic year.',
            'hours_claimed' => 96,
            'remarks' => 'OCA document review is ready; Evaluation Committee action remains pending.',
            'reviewed_by' => $this->id('admin'),
            'submitted_at' => now()->subDays(6),
        ], 'stipend', 'maria', false, [
            [1, 'Pending', 'Stipend application submitted with required evidence.', 'maria', now()->subDays(6)],
            [2, 'Under Review', 'OCA opened the application for document review.', 'admin', now()->subDays(4)],
        ]);

        $applications['pathfit'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-PATH',
            'user_id' => $this->id('ana'),
            'type_id' => $this->typeIds['pathfit_exemption'],
            'pathfit_subject_code' => 'PATHFIT 3',
            'pathfit_section' => 'BSN 4-A',
            'pathfit_semester' => '1st',
            'pathfit_academic_year' => $this->academicYear(),
            'status' => 'Pending',
            'current_stage' => 1,
            'details' => 'Initial PATHFit exemption request. Faculty qualification is intentionally pending; final evidence is not preloaded.',
            'submitted_at' => now()->subDays(3),
        ], 'pathfit_exemption', 'ana', false, [
            [1, 'Pending', 'PATHFit request and initial evidence submitted to the assigned faculty member.', 'ana', now()->subDays(3)],
        ]);

        $applications['bantog'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-BANTOG',
            'user_id' => $this->id('carlo'),
            'type_id' => $this->typeIds['bantog_recognition'],
            'status' => 'Evaluation',
            'current_stage' => 3,
            'details' => 'BANTOG theater recognition entry ready for evidence-based scoring. Digital trainer endorsement remains pending for testing.',
            'bantog_category' => 'Theater Arts',
            'remarks' => 'First screening completed; score sheet and final eligibility decision are pending.',
            'reviewed_by' => $this->id('admin'),
            'submitted_at' => now()->subDays(12),
        ], 'bantog_recognition', 'carlo', false, [
            [1, 'Pending', 'BANTOG nomination/application submitted.', 'carlo', now()->subDays(12)],
            [2, 'Under Review', 'OCA first screening completed.', 'admin', now()->subDays(10)],
            [3, 'Evaluation', 'Moved to second screening and evaluator scoring.', 'admin', now()->subDays(8)],
        ]);

        $applications['external'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-EXT',
            'user_id' => $this->id('carlo'),
            'type_id' => $this->typeIds['external_invitation'],
            'status' => 'Approved',
            'current_stage' => 5,
            'details' => 'Completed external invitation for a University theater presentation at a partner institution.',
            'remarks' => 'Approved with Chancellor authority through VPAA; requester notified.',
            'reviewed_by' => $this->id('admin'),
            'submitted_at' => now()->subDays(35),
            'decided_at' => now()->subDays(20),
        ], 'external_invitation', 'carlo', true, [
            [1, 'Pending', 'External invitation requirements submitted.', 'carlo', now()->subDays(35)],
            [2, 'Under Review', 'Qualification and invitation documents verified.', 'admin', now()->subDays(31)],
            [3, 'Evaluation', 'Receiving authority review recorded.', 'admin', now()->subDays(27)],
            [4, 'Evaluation', 'Forwarded for Chancellor approval via VPAA.', 'admin', now()->subDays(24)],
            [5, 'Approved', 'Approval authority recorded and requester notified.', 'admin', now()->subDays(20)],
        ], ['oath', 'request_form']);

        $applications['bsu_appeal'] = $this->seedApplication([
            'application_code' => 'APP-DEMO-APPEAL',
            'user_id' => $this->id('ana'),
            'type_id' => $this->typeIds['appeal_admission'],
            'status' => 'Under Review',
            'current_stage' => 2,
            'details' => 'Admission appeal submitted through Ana Lim\'s authenticated BSU Student Artist account.',
            'remarks' => 'OCA screening is in progress. This record exercises the BSU Student source filter.',
            'reviewed_by' => $this->id('admin'),
            'submitted_at' => now()->subDay(),
        ], 'appeal_admission', 'ana', false, [
            [1, 'Pending', 'Authenticated BSU Student admission appeal submitted.', 'ana', now()->subDay()],
            [2, 'Under Review', 'OCA opened the appeal for screening.', 'admin', now()->subHours(12)],
        ]);

        return $applications;
    }

    /**
     * @param array<int, array{0:int,1:string,2:string,3:string,4:mixed}> $history
     * @param array<int, string> $optionalDocumentKeys
     */
    private function seedApplication(
        array $row,
        string $typeCode,
        string $userKey,
        bool $screened,
        array $history,
        array $optionalDocumentKeys = []
    ): int {
        $row['updated_at'] = $row['decided_at'] ?? now();
        $applicationId = (int) DB::table('applications')->insertGetId($row);

        foreach ($history as [$stage, $status, $remarks, $actorKey, $changedAt]) {
            DB::table('application_status_history')->insert([
                'application_id' => $applicationId,
                'stage' => $stage,
                'status' => $status,
                'remarks' => $remarks,
                'changed_by' => $this->id($actorKey),
                'changed_at' => $changedAt,
            ]);
        }

        $requiredKeys = array_keys(array_filter(application_document_requirements()[$typeCode] ?? []));
        $this->attachDocuments(
            $applicationId,
            self::APPLICATION_CODES[array_search($row['application_code'], self::APPLICATION_CODES, true)],
            $userKey,
            array_values(array_unique(array_merge($requiredKeys, $optionalDocumentKeys))),
            $screened
        );

        return $applicationId;
    }

    /** @param array<int, string> $documentKeys */
    private function attachDocuments(int $applicationId, string $applicationCode, string $userKey, array $documentKeys, bool $screened): void
    {
        $user = $this->users[$userKey];
        foreach ($documentKeys as $documentKey) {
            $label = ARTEMIS_DOCUMENT_CATALOG[$documentKey] ?? $documentKey;
            $relativePath = 'uploads/documents/' . $user->user_id . '/' . $applicationCode . '/demo-' . str_replace('_', '-', $documentKey) . '.pdf';
            $absolutePath = artemis_document_storage_path($relativePath);
            if ($absolutePath === null) throw new \RuntimeException('Invalid demo document path.');
            File::ensureDirectoryExists(dirname($absolutePath));
            File::put($absolutePath, $this->demoPdf(
                $label,
                trim($user->first_name . ' ' . $user->last_name),
                (string) ($user->id_number ?? ''),
                $applicationCode
            ));

            $documentId = (int) DB::table('application_documents')->insertGetId([
                'application_id' => $applicationId,
                'document_type' => $label,
                'file_name' => 'DEMO - ' . $label . '.pdf',
                'file_path' => $relativePath,
                'file_type' => 'pdf',
                'uploaded_at' => now()->subDay(),
            ]);

            if ($screened) {
                DB::table('document_screenings')->insert([
                    'document_id' => $documentId,
                    'verdict' => 'Needs Manual Verification',
                    'risk_score' => 0,
                    'signals' => json_encode([
                        ['level' => 'info', 'message' => 'Seeded demo document; manual verification remains required.'],
                        ['level' => 'pass', 'message' => 'Demo file is present and readable.'],
                    ], JSON_THROW_ON_ERROR),
                    'file_sha256' => hash_file('sha256', $absolutePath),
                    'engine' => 'demo-seeder-v1',
                    'screened_by' => $this->id('admin'),
                    'screened_at' => now()->subHours(20),
                ]);
            }
        }
    }

    private function seedApplicationRelations(array $applications): void
    {
        DB::table('audition_ratings')->insert([
            'application_id' => $applications['audition_singing'],
            'trainer_id' => $this->id('liza'),
            'score' => 64,
            'decision' => 'Fail',
            'remarks' => 'Pitch accuracy and ensemble blending need further development before RPAG placement.',
            'rated_at' => now()->subDays(31),
        ]);

        DB::table('application_endorsements')->insert([
            'application_id' => $applications['external'],
            'trainer_user_id' => $this->id('jerico'),
            'note' => 'Participation is endorsed; schedule and academic obligations were reviewed.',
            'endorsed_at' => now()->subDays(32),
        ]);
    }

    private function seedAdmissionAppeals(): void
    {
        $rows = [
            [
                'appeal_id' => 950,
                'full_name' => '[DEMO] Sofia Mendoza',
                'email' => 'demo.appeal.submitted@example.test',
                'contact_number' => '09170000950',
                'secondary_school' => 'Batangas Arts Senior High School',
                'discipline' => 'Dance',
                'achievements_summary' => 'Regional folk-dance finalist with three years of community cultural work.',
                'academic_standing_note' => 'General average 89; no failing subjects reported.',
                'status' => 'Submitted',
                'remarks' => null,
                'reviewed_by' => null,
                'submitted_at' => now()->subDays(2),
                'decided_at' => null,
            ],
            [
                'appeal_id' => 951,
                'full_name' => '[DEMO] Adrian Flores',
                'email' => 'demo.appeal.evaluation@example.test',
                'contact_number' => '09170000951',
                'secondary_school' => 'Lipa Integrated School for the Arts',
                'discipline' => 'Theater Arts',
                'achievements_summary' => 'Best actor award and documented participation in provincial theater productions.',
                'academic_standing_note' => 'General average 91.',
                'status' => 'Evaluation Stage (OCA)',
                'remarks' => 'OCA screening completed; the verified record is under OCA evaluation.',
                'oca_screening_reference' => 'DEMO-OCA-SCREEN-951',
                'reviewed_by' => $this->id('admin'),
                'submitted_at' => now()->subDays(10),
                'decided_at' => null,
            ],
            [
                'appeal_id' => 952,
                'full_name' => '[DEMO] Bianca Torres',
                'email' => 'demo.appeal.decision@example.test',
                'contact_number' => '09170000952',
                'secondary_school' => 'Nasugbu National High School',
                'discipline' => 'Visual Arts',
                'achievements_summary' => 'National visual-arts competition finalist with a verified school portfolio.',
                'academic_standing_note' => 'General average 90; consistent honor student.',
                'status' => 'For OCA Decision',
                'remarks' => 'OCA completed screening and evaluation; the appeal is ready for final decision.',
                'oca_screening_reference' => 'DEMO-OCA-SCREEN-952',
                'oca_evaluation_reference' => 'DEMO-OCA-EVAL-952',
                'reviewed_by' => $this->id('admin'),
                'submitted_at' => now()->subDays(18),
                'decided_at' => null,
            ],
            [
                'appeal_id' => 953,
                'full_name' => '[DEMO] Daniel Navarro',
                'email' => 'demo.appeal.rejected@example.test',
                'contact_number' => '09170000953',
                'secondary_school' => 'Calaca Senior High School',
                'discipline' => 'Film',
                'achievements_summary' => 'Submitted a short-film portfolio and local participation certificates.',
                'academic_standing_note' => 'Academic record was reviewed together with the appeal evidence.',
                'status' => 'Rejected',
                'remarks' => 'The submitted evidence did not establish the exceptional-achievement threshold for this admission cycle.',
                'tao_remarks' => 'TAO completed evaluation and forwarded an unfavorable recommendation.',
                'presidential_decision_note' => 'Presidential decision reference DEMO-UP-2026-REJ-001 recorded by TAO Central.',
                'reviewed_by' => null,
                'submitted_at' => now()->subDays(30),
                'decided_at' => now()->subDays(5),
            ],
        ];

        foreach ($rows as $row) {
            $appealId = (int) $row['appeal_id'];
            $paths = [];
            foreach ([
                'certificates_path' => 'Certificates and Awards',
                'recommendation_letter_path' => 'Recommendation Letter',
                'school_statement_path' => 'Secondary School Statement',
            ] as $column => $label) {
                $relativePath = 'uploads/documents/demo-workflows/admission-appeals/' . $appealId . '/' . str_replace('_path', '', $column) . '.pdf';
                $absolutePath = artemis_document_storage_path($relativePath);
                if ($absolutePath === null) throw new \RuntimeException('Invalid demo appeal document path.');
                File::ensureDirectoryExists(dirname($absolutePath));
                File::put($absolutePath, $this->demoPdf($label, $row['full_name'], 'Prospective Applicant', 'APPEAL-' . str_pad((string) $appealId, 5, '0', STR_PAD_LEFT)));
                $paths[$column] = $relativePath;
            }

            DB::table('admission_appeals')->insert($row + $paths + [
                'campus' => 'ARASOF-Nasugbu',
                'linked_user_id' => null,
            ]);
        }
    }

    private function seedFacultyComplianceCases(): void
    {
        $college = (string) $this->users['maria']->college;

        $firstId = (int) DB::table('faculty_noncompliance_complaints')->insertGetId([
            'faculty_name' => self::FACULTY_CASES[0],
            'college' => $college,
            'rpag_group' => 'Adlibitum Chorus',
            'complainant_name' => 'Maria Santos',
            'description' => 'Repeatedly missed an approved consultation schedule without advance notice.',
            'evidence_reference' => 'DEMO attendance log and email thread dated this semester.',
            'witness_statements' => 'Two Student Artists confirmed the missed sessions.',
            'oca_review_notes' => 'OCA verified the intake requirements and identity of the complainant.',
            'endorsement_reference' => 'DEMO-EN-04-001',
            'endorsed_at' => now()->subDay(),
            'validity_decision' => 'Pending',
            'escalation_level' => 'First Violation',
            'status' => 'Endorsed to Dean',
            'filed_by' => $this->id('admin'),
            'updated_by' => $this->id('admin'),
            'created_at' => now()->subDays(4),
            'updated_at' => now()->subDay(),
        ]);
        $this->seedFacultyHistory($firstId, [
            ['Formal complaint received by OCA', null, 'Submitted', 'Demo complaint received from Maria Santos.', 'admin', now()->subDays(4)],
            ['Complaint reviewed by OCA', 'Submitted', 'OCA Review', 'Intake requirements verified.', 'admin', now()->subDays(3)],
            ['Complaint endorsed to College Dean', 'OCA Review', 'Endorsed to Dean', 'DEMO-EN-04-001', 'admin', now()->subDay()],
        ]);

        $repeatId = (int) DB::table('faculty_noncompliance_complaints')->insertGetId([
            'faculty_name' => self::FACULTY_CASES[1],
            'college' => $college,
            'rpag_group' => 'Dulaang Batangan',
            'complainant_name' => 'Carlo Reyes',
            'description' => 'A second substantiated non-compliance incident following an earlier written warning.',
            'evidence_reference' => 'DEMO case file and prior warning DEMO-WARN-001.',
            'witness_statements' => 'Student and trainer statements are included in the case packet.',
            'oca_review_notes' => 'OCA verified that this is a repeated complaint.',
            'endorsement_reference' => 'DEMO-EN-04-002',
            'endorsed_at' => now()->subDays(8),
            'validity_decision' => 'Valid',
            'validity_notes' => 'Complaint and prior-offense records were verified.',
            'validity_decided_at' => now()->subDays(7),
            'investigation_findings' => 'The current incident and earlier warning were substantiated; Chancellor referral is ready.',
            'investigated_at' => now()->subDays(5),
            'escalation_level' => 'Repeated Violation',
            'status' => 'Under Investigation',
            'filed_by' => $this->id('admin'),
            'updated_by' => null,
            'created_at' => now()->subDays(12),
            'updated_at' => now()->subDays(5),
        ]);
        $this->seedFacultyHistory($repeatId, [
            ['Formal complaint received by OCA', null, 'Submitted', 'Repeated demo complaint received.', 'admin', now()->subDays(12)],
            ['Complaint reviewed by OCA', 'Submitted', 'OCA Review', 'Prior warning located and verified.', 'admin', now()->subDays(10)],
            ['Complaint endorsed to College Dean', 'OCA Review', 'Endorsed to Dean', 'DEMO-EN-04-002', 'admin', now()->subDays(8)],
            ['Complaint confirmed valid by College Dean', 'Endorsed to Dean', 'Under Investigation', 'Validity supported by the submitted case packet.', null, now()->subDays(7)],
            ['Dean investigation completed', 'Under Investigation', 'Under Investigation', 'Repeated-offense finding recorded; ready for Chancellor referral.', null, now()->subDays(5)],
        ]);

        $invalidId = (int) DB::table('faculty_noncompliance_complaints')->insertGetId([
            'faculty_name' => self::FACULTY_CASES[2],
            'college' => $college,
            'rpag_group' => 'Diwayanis Dance Theater',
            'complainant_name' => 'Juan Dela Cruz',
            'description' => 'Demo complaint retained to show a supported invalid/closed outcome.',
            'evidence_reference' => 'DEMO scheduling record.',
            'oca_review_notes' => 'Forwarded for Dean validity assessment.',
            'endorsement_reference' => 'DEMO-EN-04-003',
            'endorsed_at' => now()->subDays(15),
            'validity_decision' => 'Invalid',
            'validity_notes' => 'Official class-suspension notice explained the reported absence.',
            'validity_decided_at' => now()->subDays(13),
            'oca_informed_at' => now()->subDays(13),
            'escalation_level' => 'First Violation',
            'status' => 'Invalid - Closed',
            'filed_by' => $this->id('admin'),
            'updated_by' => null,
            'created_at' => now()->subDays(18),
            'updated_at' => now()->subDays(13),
        ]);
        $this->seedFacultyHistory($invalidId, [
            ['Formal complaint received by OCA', null, 'Submitted', 'Demo complaint received.', 'admin', now()->subDays(18)],
            ['Complaint reviewed by OCA', 'Submitted', 'OCA Review', 'Intake review completed.', 'admin', now()->subDays(17)],
            ['Complaint endorsed to College Dean', 'OCA Review', 'Endorsed to Dean', 'DEMO-EN-04-003', 'admin', now()->subDays(15)],
            ['Complaint found invalid and closed by College Dean', 'Endorsed to Dean', 'Invalid - Closed', 'Class-suspension notice verified.', null, now()->subDays(13)],
        ]);
    }

    /** @param array<int, array{0:string,1:?string,2:string,3:string,4:?string,5:mixed}> $events */
    private function seedFacultyHistory(int $complaintId, array $events): void
    {
        foreach ($events as [$action, $from, $to, $notes, $actorKey, $createdAt]) {
            DB::table('faculty_noncompliance_history')->insert([
                'complaint_id' => $complaintId,
                'actor_id' => $actorKey !== null ? $this->id($actorKey) : null,
                'action' => $action,
                'from_status' => $from,
                'to_status' => $to,
                'notes' => $notes,
                'created_at' => $createdAt,
            ]);
        }
    }

    private function seedEventsAndAttendance(): void
    {
        $orientationId = (int) DB::table('events')->insertGetId([
            'title' => self::EVENT_TITLES[0],
            'description' => 'Open RSVP scenario. Students can register and cancel to verify attendance-state changes.',
            'event_type' => 'Orientation',
            'event_date' => now()->addDays(7)->toDateString(),
            'event_time' => '09:00:00',
            'location' => 'OCA Conference Hall',
            'audience' => 'All Student Artists',
            'expected_attendees' => 60,
            'status' => 'Upcoming',
            'color_hex' => '#B11226',
            'requires_travel' => 0,
            'created_by' => $this->id('admin'),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $competitionId = (int) DB::table('events')->insertGetId([
            'title' => self::EVENT_TITLES[1],
            'description' => 'Off-campus competition scenario with both travel and conduct acknowledgments.',
            'event_type' => 'Cultural Competition',
            'event_date' => now()->addDays(14)->toDateString(),
            'event_time' => '07:00:00',
            'location' => 'Batangas Provincial Capitol',
            'audience' => 'Selected Student Artists',
            'expected_attendees' => 35,
            'status' => 'Upcoming',
            'color_hex' => '#D4AF37',
            'requires_travel' => 1,
            'created_by' => $this->id('admin'),
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDay(),
        ]);

        $checkinId = (int) DB::table('events')->insertGetId([
            'title' => self::EVENT_TITLES[2],
            'description' => 'Ongoing rehearsal used to test the OCA QR scanner and duplicate check-in protection.',
            'event_type' => 'Rehearsal',
            'event_date' => now()->toDateString(),
            'event_time' => now()->format('H:i:s'),
            'location' => 'University Gymnasium',
            'audience' => 'RPAG Members',
            'expected_attendees' => 25,
            'status' => 'Ongoing',
            'color_hex' => '#B11226',
            'requires_travel' => 0,
            'created_by' => $this->id('admin'),
            'created_at' => now()->subHours(5),
            'updated_at' => now()->subHour(),
        ]);

        // Leave orientation with no seeded attendance so students can exercise
        // the normal RSVP/cancel buttons from a clean state.
        DB::table('event_attendance')->insert([
            [
                'event_id' => $competitionId,
                'user_id' => $this->id('maria'),
                'status' => 'Registered',
                'registered_at' => now()->subDay(),
                'marked_at' => null,
                'travel_acknowledged_at' => now()->subDay(),
                'conduct_acknowledged_at' => now()->subDay(),
            ],
            [
                'event_id' => $checkinId,
                'user_id' => $this->id('juan'),
                'status' => 'Registered',
                'registered_at' => now()->subHours(3),
                'marked_at' => null,
                'travel_acknowledged_at' => null,
                'conduct_acknowledged_at' => null,
            ],
        ]);

        unset($orientationId);
    }

    private function seedTrainerEvaluation(): void
    {
        DB::table('trainer_evaluations')->insert([
            'trainer_name' => $this->fullName('ramon'),
            'trainer_user_id' => $this->id('ramon'),
            'discipline' => 'Folkloric Dance - DEMO WORKFLOW',
            'score_experience' => 4,
            'score_recognition' => 4,
            'score_contributions' => 4,
            'score_skills' => 4,
            'score_credentials' => 4,
            'total_score' => 20,
            'recommended_level' => 'Training Specialist IV',
            'recommended_salary_grade' => 22,
            'hourly_rate' => 300,
            'hours_rendered' => null,
            'computed_honorarium' => null,
            'evaluated_by' => $this->id('admin'),
            'created_at' => now(),
        ]);
    }

    private function seedAnnouncement(): void
    {
        DB::table('announcements')->insert([
            'title' => self::ANNOUNCEMENT_TITLE,
            'content' => 'Use the DEMO-tagged records to test each role. Actions update the same connected records across dashboards.',
            'tag' => 'Action Required',
            'audience' => 'All Students',
            'is_urgent' => 0,
            'posted_by' => $this->id('admin'),
            'created_at' => now(),
        ]);
    }

    private function demoPdf(string $documentTitle, string $personName, string $identifier, string $reference): string
    {
        $lines = [
            'ARTEMIS DEMO DOCUMENT - NOT FOR OFFICIAL USE',
            $documentTitle,
            'Name: ' . $personName,
            'Student ID / Applicant Type: ' . $identifier,
            'Reference: ' . $reference,
            'Purpose: Connected workflow and document-view testing.',
        ];
        $content = "BT\n/F1 13 Tf\n72 740 Td\n";
        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $content .= "0 -24 Td\n";
            }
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

        $pdf = "%PDF-1.4\n% ARTEMIS DEMO\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $object . "\nendobj\n";
        }
        while (strlen($pdf) < 1400) {
            $pdf .= '% DEMO PADDING ' . $reference . "\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($number = 1; $number <= 5; $number++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function escapePdfText(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function academicYear(): string
    {
        $year = (int) now()->format('Y');
        return (int) now()->format('n') >= 6
            ? $year . '-' . ($year + 1)
            : ($year - 1) . '-' . $year;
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

    private function userKeyForId(int $userId): string
    {
        foreach ($this->users as $key => $user) {
            if ((int) $user->user_id === $userId) {
                return $key;
            }
        }

        throw new RuntimeException("Unknown demo user ID: {$userId}.");
    }
}
