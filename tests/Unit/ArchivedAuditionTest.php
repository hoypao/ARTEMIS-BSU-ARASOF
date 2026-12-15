<?php

namespace Tests\Unit;

use App\Http\Controllers\StudentDashboardController;
use App\Services\StudentRecordsSchema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArchivedAuditionTest extends TestCase
{
    public function test_archived_applications_do_not_feed_the_student_call_picker_or_progress(): void
    {
        $pdo = $this->createMock(\PDO::class);
        $statement = $this->createMock(\PDOStatement::class);
        $pdo->expects($this->once())->method('prepare')
            ->with($this->stringContains("a.user_id = :id AND a.status <> 'Archived'"))->willReturn($statement);
        $statement->expects($this->once())->method('execute')->with(['id' => 42])->willReturn(true);
        $statement->method('fetchAll')->willReturn([]);
        $method = new \ReflectionMethod(StudentDashboardController::class, 'loadApplications');
        $this->assertSame([[], [], []], $method->invoke(new StudentDashboardController(), $pdo, 42));
    }

    public function test_a_stale_trainer_form_cannot_change_an_archived_rating(): void
    {
        $stage = ['current_stage' => 3, 'audition_call_id' => 2, 'call_status' => 'Published'];
        $this->assertNotNull(audition_rating_lock_reason(['status' => 'Archived'] + $stage));
        $this->assertNull(audition_rating_lock_reason(['status' => 'Evaluation'] + $stage));
    }

    public function test_extending_the_status_enum_preserves_order_and_is_idempotent(): void
    {
        $base = "enum('Pending','Under Review','Evaluation','Incomplete','Approved','Rejected')";
        $extended = substr($base, 0, -1).",'Archived')";
        DB::shouldReceive('selectOne')->twice()->andReturn(
            (object) ['Type' => $base, 'Null' => 'NO', 'Default' => 'Pending'],
            (object) ['Type' => $extended],
        );
        DB::shouldReceive('statement')->once()->with(\Mockery::on(fn ($sql) =>
            str_contains(strtolower($sql), strtolower($extended)) && str_contains($sql, 'ALGORITHM=INPLACE, LOCK=NONE')
        ))->andReturn(true);
        StudentRecordsSchema::archivedApplicationStatus();
        StudentRecordsSchema::archivedApplicationStatus();
    }

    public function test_unknown_status_schema_is_left_untouched(): void
    {
        DB::shouldReceive('selectOne')->once()->andReturn((object) ['Type' => "enum('Custom')"]);
        DB::shouldNotReceive('statement');
        $this->expectException(\RuntimeException::class);
        StudentRecordsSchema::archivedApplicationStatus();
    }
}
