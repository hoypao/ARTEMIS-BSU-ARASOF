<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentSessionStatusTest extends TestCase
{
    public static function studentAccounts(): array
    {
        return [
            'active' => ['active', null, false],
            'inactive' => ['inactive', null, true],
            'archived' => ['active', '2026-12-01 09:00:00', true],
            'missing' => [null, null, true],
        ];
    }

    #[DataProvider('studentAccounts')]
    public function test_existing_student_session_requires_an_active_account(?string $status, ?string $archivedAt, bool $blocked): void
    {
        $student = $status === null ? null : (object) ['status' => $status, 'graduation_archived_at' => $archivedAt];
        $query = Mockery::mock(Builder::class);
        DB::shouldReceive('table')->once()->with('users')->andReturn($query);
        $query->shouldReceive('where')->once()->with('user_id', 123)->andReturnSelf();
        $query->shouldReceive('first')->once()->with(['status', 'graduation_archived_at'])->andReturn($student);

        session()->start();
        session(['user' => ['user_id' => 123, 'role' => 'student']]);

        $response = app(EnsureRole::class)->handle(Request::create('/student/dashboard'), fn () => response('Dashboard'), 'student');

        if ($blocked) {
            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame(route('login'), $response->getTargetUrl());
            $this->assertNull(session('user'));
            return;
        }

        $this->assertSame('Dashboard', $response->getContent());
        $this->assertSame(123, session('user.user_id'));
    }
}
