<?php

namespace Tests\Unit;

use App\Support\StudentSrCode;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StudentDemoArchiveTest extends TestCase
{
    public function test_only_reserved_rpag_aliases_can_use_the_demo_archive(): void
    {
        config(['artemis.archived_rpag_demo_ids' => ['21-12345', 'TEST-RPAG-900', 'TEST-RPAG-9x', 'TEST-999', null]]);
        $this->assertSame(['TEST-RPAG-900'], StudentSrCode::archivedDemoIds());
    }

    public function test_stale_form_cannot_record_a_demo_as_a_graduate(): void
    {
        config(['artemis.archived_rpag_demo_ids' => ['TEST-RPAG-900']]);
        $this->withSession(['user' => ['role' => 'admin', 'user_id' => 1]])
            ->post(route('admin.student-archive.update'), [
                'sr_code' => 'test-rpag-900', 'student_id' => 10,
                'action' => 'archive', 'confirm_graduation' => 1,
            ])->assertSessionHas('archive_error', 'A demo account cannot be recorded as a confirmed graduate.');
    }

    public function test_archive_keeps_demo_training_readable_and_graduation_controls_separate(): void
    {
        session(['user' => ['role' => 'admin', 'user_id' => 1]]);
        $student = (object) [
            'user_id' => 10, 'id_number' => 'TEST-RPAG-900', 'first_name' => 'Demo', 'last_name' => 'Record',
            'course' => null, 'status' => 'inactive', 'graduation_archived_at' => null,
            'archived_by' => null, 'demo_archive_id' => 10,
        ];
        $history = array_fill_keys([
            'evaluations', 'assessments', 'payments', 'actions', 'applications', 'documents', 'attendance', 'benefits', 'grades',
        ], collect());
        $history['membership'] = null;
        $history['training'] = collect([(object) [
            'session_id' => 2, 'title' => 'Movement workshop', 'label' => 'Attended',
            'session_date' => '2026-11-15', 'times' => '10:00 to 10:02',
            'attendance_verified_at' => null, 'qr_verified_at' => '2026-11-15 10:05:00',
        ]]);
        $render = fn (string $filter) => view('partials.admin_student_archive', [
            'srCode' => $student->id_number, 'srCodeYear' => 2026, 'srCodeExpiry' => StudentSrCode::expiryYear($student->id_number),
            'archiveDirectory' => new Paginator([$student], 15, 1), 'archiveFilter' => $filter,
            'archiveStudent' => $student, 'archiveRecords' => $history, 'errors' => new ViewErrorBag(),
        ])->fragment('student-archive-content');

        $demo = $render('archived');
        $this->assertStringContainsString('Archived demo', $demo);
        $this->assertStringContainsString('Movement workshop', $demo);
        $this->assertStringContainsString('No stipend credit', $demo);
        $this->assertStringNotContainsString('Date archived', $demo);
        $this->assertStringNotContainsString('method="POST"', $demo);
        $this->assertMatchesRegularExpression('/<details\s+open\s*>\s*<summary>.*Training attendance/', $demo);

        $student->demo_archive_id = null;
        $student->id_number = '21-12345';
        $inactive = $render('inactive');
        $this->assertStringContainsString('name="confirm_graduation"', $inactive);
        $this->assertStringNotContainsString('Archived demo', $inactive);

        $student->graduation_archived_at = '2026-12-01 09:00:00';
        $graduate = $render('archived');
        $this->assertStringContainsString('Restore student', $graduate);
        $this->assertStringContainsString('Date archived', $graduate);
        $this->assertStringNotContainsString('Archived demo', $graduate);
    }
}
