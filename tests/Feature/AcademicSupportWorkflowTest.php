<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AcademicSupportWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAdmin(): void
    {
        $adminId = (int) DB::table('users')->where('role', 'admin')->orderBy('user_id')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($adminId)]);
    }

    private function loginStudent(): int
    {
        $studentId = (int) DB::table('users')->where('email', '23-75900@g.batstate-u.edu.ph')->value('user_id');
        $this->withSession(['user' => $this->sessionUser($studentId)]);
        return $studentId;
    }

    public function test_student_grade_declaration_stays_submitted_until_oca_verifies_it(): void
    {
        $studentId = $this->loginStudent();
        DB::table('academic_monitoring_reports')->where([
            'user_id' => $studentId, 'term' => 'Final', 'academic_year' => '2098-2099', 'semester' => '2nd',
        ])->delete();
        DB::table('performer_profiles')->updateOrInsert(['user_id' => $studentId], [
            'probation_status' => 'None',
            'probation_reason' => null,
            'probation_started_at' => null,
        ]);

        $base = [
            'term' => 'Final', 'academic_year' => '2098-2099', 'semester' => '2nd',
            'gwa' => '5.00', 'notes' => 'Possible failing-course evidence for OCA review.',
            'has_failing_grade' => '1',
        ];
        $this->post('/academic/report', $base)->assertRedirect('/student/dashboard?tab=support');
        $this->assertDatabaseMissing('academic_monitoring_reports', [
            'user_id' => $studentId, 'academic_year' => '2098-2099',
        ]);

        $response = $this->post('/academic/report', $base + [
            'grade_document' => $this->gradePdf(['Faculty grade submission']),
        ])->assertRedirect('/student/dashboard?tab=support');
        $response->assertSessionHas('flash.success', 'Grade evidence submitted for OCA verification. Your official academic standing does not change until an authorized review is recorded.');

        $report = DB::table('academic_monitoring_reports')->where([
            'user_id' => $studentId, 'academic_year' => '2098-2099',
        ])->first();
        $this->assertNotNull($report);
        $this->assertNotNull($report->grade_document_path);
        $this->assertSame('Submitted', $report->verification_status);
        $this->assertFileExists(artemis_document_storage_path($report->grade_document_path));
        $this->assertFileDoesNotExist(public_path($report->grade_document_path));
        $this->assertSame('None', DB::table('performer_profiles')->where('user_id', $studentId)->value('probation_status'));

        config(['artemis.document_screening.ollama_enabled' => false]);
        Http::fake();
        $this->artisan('queue:work', ['connection' => 'academic-grade', '--once' => true])->assertSuccessful();
        $this->assertDatabaseHas('academic_monitoring_reports', [
            'report_id' => $report->report_id, 'grade_ai_status' => 'manual', 'verification_status' => 'Submitted',
        ]);
        Http::assertNothingSent();

        $this->loginAdmin();
        $finding = [
            'action' => 'verify_grade_report',
            'report_id' => $report->report_id,
            'decision' => 'Verified',
            'verification_notes' => 'OCA reviewed the attached official grade evidence and confirmed the failing mark.',
        ];
        $this->postJson('/admin/academic-support', $finding)->assertUnprocessable();
        $this->postJson('/admin/academic-support', $finding + [
            'grade_source_reference' => 'Registrar grade record checked', 'confirmed_grade_finding' => 'Failing',
        ])->assertOk()->assertJsonPath('probationApplied', true);
        $this->assertDatabaseHas('academic_monitoring_reports', [
            'report_id' => $report->report_id, 'verification_status' => 'Verified',
        ]);
        $this->assertDatabaseHas('performer_profiles', [
            'user_id' => $studentId, 'probation_status' => 'Probation',
        ]);

        File::delete((string) artemis_document_storage_path($report->grade_document_path));
    }

    public function test_grade_import_checks_identity_and_saves_only_the_selected_period(): void
    {
        $studentId = $this->loginStudent();
        $student = $this->sessionUser($studentId);
        $header = [
            'BATANGAS STATE UNIVERSITY', 'ARASOF-Nasugbu Campus', 'REPORT OF GRADES',
            'SRCODE: '.$student['id_number'], 'FULLNAME: '.$student['last_name'].', '.$student['first_name'],
        ];
        $periods = [
            'SUMMER AY 2091-2092', 'Code    Description    Credits    Grade    Instructor',
            'IT 331    Application Development    3    1.75    INSTRUCTOR A',
            'Total Subjects : 1    GWA : 1.7500',
            'SECOND SEMESTER AY 2091-2092', 'Code    Description    Credits    Grade    Instructor',
            'IT 322    Systems Integration    3    INC/3.00    INSTRUCTOR B',
            'Total Subjects : 1    GWA : 1.7857',
        ];
        $foreignHeader = array_replace($header, [0 => 'University of Another School']);
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf($foreignHeader)])
            ->assertUnprocessable()->assertJsonPath('message', 'Use a grade report from BatStateU ARASOF-Nasugbu.');
        $mismatched = array_replace($header, [3 => 'SRCODE: 99-987654']);
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf($mismatched)])
            ->assertUnprocessable()->assertJsonPath('message', 'The student number on the report does not match your ARTEMIS account.');
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf(array_merge($header, $periods))])
            ->assertOk()->assertJsonPath('periods.0.semester', 'Summer')->assertJsonPath('periods.0.courses.0.grade', '1.75')
            ->assertJsonPath('periods.1.gwa', '1.7857')->assertJsonPath('periods.1.courses.0.grade', 'INC/3.00');

        $submission = ['term' => 'Final', 'academic_year' => '2091-2092', 'semester' => '2nd', 'gwa' => '1.00'];
        $this->post('/academic/report', array_replace($submission, [
            'semester' => '1st', 'grade_document' => $this->gradePdf(array_merge($header, $periods)),
        ]))->assertSessionHas('flash.error', 'Select a semester and academic year listed on the uploaded report.');
        $this->post('/academic/report', $submission + ['grade_document' => $this->gradePdf($foreignHeader)])
            ->assertSessionHas('flash.error', 'Use a grade report from BatStateU ARASOF-Nasugbu.');
        $this->post('/academic/report', $submission + ['grade_document' => $this->gradePdf(array_merge($header, $periods))])
            ->assertSessionHas('flash.success');
        $report = DB::table('academic_monitoring_reports')->where('user_id', $studentId)->where('academic_year', '2091-2092')->first();
        $path = artemis_document_storage_path($report->grade_document_path);
        try {
            $this->assertSame('Submitted', $report->verification_status);
            $this->assertEquals(1.79, $report->gwa);
            $this->assertSame('1.7857', json_decode($report->grade_import, true)['gwa']);
            $this->assertSame(['IT 322'], array_column(json_decode($report->grade_import, true)['courses'], 'code'));
            $this->get('/student/dashboard?tab=support')->assertOk()->assertSee('1.7857')->assertSee('Systems Integration');

            $this->assertSame('pending', $report->grade_ai_status);
            $this->assertDatabaseHas('jobs', ['queue' => 'academic-grade']);
            config([
                'artemis.document_screening.ollama_enabled' => true,
                'artemis.document_screening.ollama_url' => 'http://127.0.0.1:11434',
                'artemis.document_screening.ollama_model' => 'local-qa',
            ]);
            Http::preventStrayRequests();
            Http::fake(['http://127.0.0.1:11434/api/generate' => function ($request) {
                $lines = json_decode($request['prompt'], true)['reportLines'];
                $gradeLine = collect($lines)->first(fn ($line) => str_contains($line['text'], 'INC/3.00'));

                return Http::response(['response' => json_encode(['findings' => [
                    ['finding' => 'special_mark', 'line' => $gradeLine['line']],
                    ['finding' => 'period', 'line' => 999],
                ]])]);
            }]);
            $this->artisan('queue:work', ['connection' => 'academic-grade', '--once' => true])->assertSuccessful();
            Http::assertSent(function ($request) use ($student) {
                $document = json_decode($request['prompt'], true);
                return $document['selectedPeriod']['semester'] === '2nd'
                    && !str_contains($request['prompt'], $student['id_number'])
                    && !str_contains($request['prompt'], 'Application Development');
            });
            $reviewed = DB::table('academic_monitoring_reports')->where('report_id', $report->report_id)->first();
            $this->assertSame('ready', $reviewed->grade_ai_status);
            $this->assertSame('Submitted', $reviewed->verification_status);
            $this->assertCount(1, json_decode($reviewed->grade_ai_findings, true)['observations']);
            $this->loginAdmin();
            $this->get('/admin/dashboard?section=academic')->assertOk()->assertSee('AI feedback')
                ->assertSee('Check the incomplete or dropped mark against the source record.');

            File::append($path, 'changed');
            $this->postJson('/admin/academic-support', [
                'action' => 'verify_grade_report', 'report_id' => $report->report_id, 'decision' => 'Verified',
                'verification_notes' => 'Checked the official record', 'grade_source_reference' => 'Registrar reference',
                'confirmed_grade_finding' => 'Passing',
            ])->assertUnprocessable()->assertJsonPath('error', 'The stored grade evidence is unavailable or changed. Return the report for a fresh copy.');
        } finally {
            File::delete($path);
        }
    }

    public function test_student_copy_autofills_course_table_and_flags_inconsistent_totals_for_oca(): void
    {
        $studentId = $this->loginStudent();
        $student = $this->sessionUser($studentId);
        $reportLines = [
            'BATANGAS STATE UNIVERSITY', 'ARASOF-Nasugbu Campus', "Student's Copy of Grades",
            'Fullname: '.$student['last_name'].', '.$student['first_name'].'    SRCODE: '.$student['id_number'],
            'Academic Year: 2092-2093', 'Semester: FIRST',
            'Course Code | Course Title | Units | Grade | Section',
            '1 | IT 300 | Human Computer Interaction | 3 | 1.50 | IT 3-A',
            '2 | IT 301 | Web Systems | 2 | 2.00 | IT 3-A',
            'NOTHING FOLLOWS', 'Total no of Course 2', 'Total no of Units 5',
            'General Weighted Average (GWA) 1.7000',
        ];
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf($reportLines)])
            ->assertOk()
            ->assertJsonPath('status', 'BatStateU format matched')
            ->assertJsonPath('periods.0.academicYear', '2092-2093')->assertJsonPath('periods.0.semester', '1st')
            ->assertJsonPath('periods.0.gwa', '1.7000')->assertJsonPath('periods.0.courses.1.grade', '2.00');

        $foreign = array_replace($reportLines, [0 => 'University of Another School']);
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf($foreign)])
            ->assertUnprocessable()->assertJsonPath('message', 'Use a grade report from BatStateU ARASOF-Nasugbu.');

        $changed = array_replace($reportLines, [11 => 'Total no of Units 9', 12 => 'General Weighted Average (GWA) 1.0000']);
        $this->post('/academic/report/preview', ['grade_document' => $this->gradePdf($changed)])
            ->assertOk()->assertJsonPath('status', 'Discrepancies found')
            ->assertJsonCount(2, 'periods.0.checks');

        $this->post('/academic/report', [
            'term' => 'Final', 'academic_year' => '2092-2093', 'semester' => '1st',
            'grade_document' => $this->gradePdf($changed),
        ])->assertSessionHas('flash.success');
        $report = DB::table('academic_monitoring_reports')->where('user_id', $studentId)->where('academic_year', '2092-2093')->first();
        try {
            $this->assertSame('Submitted', $report->verification_status);
            $this->assertSame('Discrepancies found', $report->grade_document_check);
            $this->loginAdmin();
            $this->get('/admin/dashboard?section=academic')->assertOk()
                ->assertSee('The course units do not add up to the total units printed on the report.')
                ->assertSee('The printed GWA differs from the average calculated from the listed grades and units.');
        } finally {
            File::delete((string) artemis_document_storage_path($report->grade_document_path));
        }
    }

    private function gradePdf(array $lines): UploadedFile
    {
        $stream = "BT /F1 9 Tf 14 TL 40 790 Td\n";
        foreach ($lines as $line) {
            $stream .= '('.addcslashes($line, "\\()").") Tj T*\n";
        }
        $stream .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
            '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $xref = "0000000000 65535 f \n";
        foreach ($objects as $index => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $offset = strlen($pdf);

        return UploadedFile::fake()->createWithContent('grade-report.pdf', $pdf."xref\n0 6\n{$xref}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$offset}\n%%EOF\n");
    }

    public function test_grade_evidence_is_private_to_owner_and_oca(): void
    {
        $ownerId = (int) DB::table('users')->where('role', 'student')->value('user_id');
        $otherStudentId = (int) DB::table('users')->where('role', 'student')->where('user_id', '<>', $ownerId)->value('user_id');
        $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
        $storedPath = 'uploads/documents/tests/academic-evidence-' . uniqid() . '.pdf';
        $absolutePath = artemis_document_storage_path($storedPath);
        File::ensureDirectoryExists(dirname($absolutePath));
        File::put($absolutePath, "%PDF-1.4\n%%EOF");
        $reportId = DB::table('academic_monitoring_reports')->insertGetId([
            'user_id' => $ownerId, 'term' => 'Midterm', 'academic_year' => '2097-2098',
            'semester' => 'Summer', 'has_failing_grade' => 0, 'grade_document_path' => $storedPath,
        ], 'report_id');
        $url = route('academic.reports.document', ['reportId' => $reportId], false);

        try {
            $this->get($url)->assertRedirect('/login');
            $this->withSession(['user' => $this->sessionUser($ownerId)])->get($url)->assertOk();
            $this->withSession(['user' => $this->sessionUser($otherStudentId)])->get($url)->assertForbidden();
            $this->withSession(['user' => $this->sessionUser($adminId)])->get($url)->assertOk();
            $this->withSession(['user' => ['user_id' => 999999, 'role' => 'college_dean']])
                ->get($url)->assertRedirect('/login')->assertSessionMissing('user');
        } finally {
            File::delete($absolutePath);
        }
    }

    public function test_returned_grade_evidence_can_be_corrected_without_creating_a_duplicate(): void
    {
        $studentId = $this->loginStudent();
        $key = [
            'user_id' => $studentId, 'term' => 'Midterm',
            'academic_year' => '2094-2095', 'semester' => '1st',
        ];
        DB::table('academic_monitoring_reports')->where($key)->delete();

        $this->post('/academic/report', $key + [
            'notes' => 'Initial evidence.',
            'grade_document' => $this->gradePdf(['Initial grade evidence']),
        ])->assertRedirect('/student/dashboard?tab=support');
        $report = DB::table('academic_monitoring_reports')->where($key)->first();
        $oldPath = artemis_document_storage_path($report->grade_document_path);

        $this->loginAdmin();
        $this->postJson('/admin/academic-support', [
            'action' => 'verify_grade_report', 'report_id' => $report->report_id,
            'decision' => 'Returned',
            'verification_notes' => 'Upload a clearer copy showing the student name and term.',
        ])->assertOk()->assertJsonPath('probationApplied', false);

        $this->withSession(['user' => $this->sessionUser($studentId)]);
        $this->post('/academic/report', $key + [
            'notes' => 'Corrected evidence.',
            'grade_document' => $this->gradePdf(['Corrected grade evidence']),
        ])->assertRedirect('/student/dashboard?tab=support');

        $corrected = DB::table('academic_monitoring_reports')->where($key)->first();
        $this->assertSame((int) $report->report_id, (int) $corrected->report_id);
        $this->assertSame('Submitted', $corrected->verification_status);
        $this->assertNull($corrected->verification_notes);
        $this->assertNull($corrected->verified_by);
        $this->assertSame(1, DB::table('academic_monitoring_reports')->where($key)->count());
        $this->assertFileDoesNotExist((string) $oldPath);

        File::delete((string) artemis_document_storage_path($corrected->grade_document_path));
    }

    public function test_oca_can_open_grade_reports_beyond_the_first_dashboard_page(): void
    {
        $studentId = $this->loginStudent();
        $this->loginAdmin();

        for ($offset = 0; $offset < 9; $offset++) {
            $reportId = DB::table('academic_monitoring_reports')->insertGetId([
                'user_id' => $studentId,
                'term' => 'Midterm',
                'academic_year' => (2070 + $offset).'-'.(2071 + $offset),
                'semester' => '1st',
                'grade_document_path' => 'uploads/documents/tests/pagination-grade.pdf',
                'verification_status' => 'Submitted',
                'submitted_at' => '2037-12-'.(10 - $offset).' 09:00:00',
            ], 'report_id');
        }

        $this->get('/admin/dashboard?section=academic')
            ->assertOk()
            ->assertSee('aria-label="Grade report pages"', false)
            ->assertDontSee('id="admin-academic-report-'.$reportId.'"', false);
        $this->get('/admin/dashboard?section=academic&grade_page=2')
            ->assertOk()
            ->assertSee('id="admin-academic-report-'.$reportId.'"', false)
            ->assertSee('Page 2 of');

        $this->postJson('/admin/academic-support', [
            'action' => 'verify_grade_report', 'report_id' => $reportId,
            'decision' => 'Returned', 'verification_notes' => 'Please attach the full grade sheet.',
        ])->assertOk();
        $this->assertDatabaseHas('academic_monitoring_reports', [
            'report_id' => $reportId, 'verification_status' => 'Returned',
        ]);
    }

    public function test_oca_assigns_a_mentor_without_a_dean_reference_and_prevents_parallel_active_records(): void
    {
        $this->loginAdmin();
        $studentId = (int) DB::table('users as u')
            ->where('u.role', 'student')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('student_mentorships as m')
                    ->whereColumn('m.student_user_id', 'u.user_id')->where('m.status', 'Active');
            })->value('u.user_id');
        $this->assertGreaterThan(0, $studentId);

        $base = [
            'action' => 'assign_mentor', 'student_user_id' => $studentId,
            'mentor_name' => 'Prof. Workflow Mentor', 'reason' => 'Voluntary Request',
            'target_completion_date' => now()->addMonth()->toDateString(),
        ];
        $this->postJson('/admin/academic-support', $base)->assertUnprocessable();

        $complete = $base + [
            'oca_transmittal_reference' => 'OCA-TR-TEST-001',
            'support_plan' => 'Weekly course review, time planning, and progress monitoring.',
        ];
        $response = $this->postJson('/admin/academic-support', $complete)->assertOk();
        $this->assertDatabaseHas('student_mentorships', [
            'mentorship_id' => $response->json('mentorship_id'),
            'oca_transmittal_reference' => 'OCA-TR-TEST-001',
            'dean_assignment_reference' => null,
            'status' => 'Active',
        ]);
        $this->postJson('/admin/academic-support', $complete)->assertStatus(409);
    }

    public function test_probation_clearance_requires_later_passing_evidence_and_completes_failing_grade_mentorship(): void
    {
        $this->loginAdmin();
        $adminId = (int) DB::table('users')->where('role', 'admin')->value('user_id');
        $studentId = (int) DB::table('users as u')->where('u.role', 'student')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('student_mentorships as m')
                    ->whereColumn('m.student_user_id', 'u.user_id')->where('m.status', 'Active');
            })->value('u.user_id');
        $this->assertGreaterThan(0, $studentId);
        DB::table('performer_profiles')->updateOrInsert(['user_id' => $studentId], [
            'probation_status' => 'Probation', 'probation_reason' => 'Failed test course',
            'probation_started_at' => now()->subDay(),
        ]);
        $mentorshipId = DB::table('student_mentorships')->insertGetId([
            'student_user_id' => $studentId, 'mentor_name' => 'Prof. Academic Guide', 'reason' => 'Failing Grade',
            'oca_transmittal_reference' => 'OCA-TR-TEST-002', 'dean_assignment_reference' => 'DEAN-ASG-TEST-002',
            'support_plan' => 'Continue mentoring until the failed course is passed.',
            'target_completion_date' => now()->addMonth()->toDateString(), 'assigned_by' => $adminId,
        ], 'mentorship_id');

        $this->postJson('/admin/academic-support', [
            'action' => 'complete_mentorship', 'mentorship_id' => $mentorshipId,
            'completion_evidence' => 'Mentor meetings recorded.',
        ])->assertUnprocessable()->assertJsonPath('error', 'Clear academic probation to complete this mentorship.');
        $this->assertDatabaseHas('student_mentorships', [
            'mentorship_id' => $mentorshipId, 'status' => 'Active',
        ]);

        $payload = [
            'action' => 'clear_probation', 'student_user_id' => $studentId,
            'clearance_reference' => 'VERIFIED-GRADE-TEST-001',
            'clearance_note' => 'OCA verified that the previously failed course now has a passing grade.',
        ];
        $this->postJson('/admin/academic-support', $payload)->assertUnprocessable();

        DB::table('academic_monitoring_reports')->insert([
            'user_id' => $studentId, 'term' => 'Final', 'academic_year' => '2096-2097', 'semester' => 'Summer',
            'has_failing_grade' => 0, 'grade_document_path' => 'uploads/documents/tests/verified-passing-grade.pdf',
            'verification_status' => 'Verified', 'verification_notes' => 'OCA verified passing-course evidence.',
            'verified_by' => $adminId, 'verified_at' => now(),
            'submitted_at' => now(),
        ]);
        $this->postJson('/admin/academic-support', $payload)->assertOk();
        $this->assertDatabaseHas('performer_profiles', [
            'user_id' => $studentId, 'probation_status' => 'None',
            'probation_clearance_reference' => 'VERIFIED-GRADE-TEST-001',
        ]);
        $this->assertDatabaseHas('student_mentorships', [
            'mentorship_id' => $mentorshipId, 'status' => 'Completed', 'completed_by' => $adminId,
        ]);
    }

    public function test_competition_accommodation_follows_the_documented_sequence(): void
    {
        $this->loginAdmin();
        $studentId = (int) DB::table('users')->where('role', 'student')->value('user_id');
        $response = $this->postJson('/admin/academic-support', [
            'action' => 'record_accommodation', 'student_user_id' => $studentId,
            'notice_date' => '2095-01-01', 'competition_date' => '2095-01-10',
            'communication_reference' => 'OCA-NOTICE-TEST-001', 'vcaa_reference' => 'VCAA-NOTE-TEST-001',
            'chancellor_reference' => 'CHANCELLOR-TEST-001', 'dean_transmittal_reference' => 'DEAN-TR-TEST-001',
            'catchup_plan' => 'Alternative assignment and faculty consultation within the agreed period.',
            'excuse_status' => 'Completed',
        ])->assertOk();
        $id = (int) $response->json('accommodation_id');
        $this->assertDatabaseHas('academic_accommodations', ['accommodation_id' => $id, 'excuse_status' => 'For Transmittal']);

        $this->postJson('/admin/academic-support', [
            'action' => 'advance_accommodation', 'accommodation_id' => $id, 'next_status' => 'Completed',
        ])->assertStatus(409);
        $this->advanceAccommodation($id, 'Transmitted')->assertOk();
        $this->advanceAccommodation($id, 'Acknowledged')->assertUnprocessable();
        $this->advanceAccommodation($id, 'Acknowledged', ['acknowledgement_reference' => 'COLLEGE-ACK-TEST-001'])->assertOk();
        $this->advanceAccommodation($id, 'Completed')->assertUnprocessable();
        $this->advanceAccommodation($id, 'Completed', ['completion_note' => 'Make-up work received and verified.'])->assertOk();
        $this->assertDatabaseHas('academic_accommodations', [
            'accommodation_id' => $id, 'excuse_status' => 'Completed',
            'acknowledgement_reference' => 'COLLEGE-ACK-TEST-001',
            'completion_note' => 'Make-up work received and verified.',
        ]);
    }

    private function advanceAccommodation(int $id, string $status, array $extra = [])
    {
        return $this->postJson('/admin/academic-support', array_merge([
            'action' => 'advance_accommodation', 'accommodation_id' => $id, 'next_status' => $status,
        ], $extra));
    }

    /** @return array<string, mixed> */
    private function sessionUser(int $userId): array
    {
        $user = (array) DB::table('users')->where('user_id', $userId)->first();
        return [
            'user_id' => (int) $user['user_id'], 'role' => $user['role'], 'id_number' => $user['id_number'],
            'email' => $user['email'], 'first_name' => $user['first_name'], 'last_name' => $user['last_name'],
            'course' => $user['course'], 'college' => $user['college'] ?? null,
        ];
    }
}
