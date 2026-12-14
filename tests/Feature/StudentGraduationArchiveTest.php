<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentGraduationArchiveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sr_codes_reach_expiry_in_the_fourth_calendar_year_without_automatic_archiving(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 1)->startOfDay());
        $admin = $this->fixtureUser('admin');
        $expired = '22-9750001';
        $active = '22-9750002';
        foreach ([$expired, $active, '23-9750001', '22-TEST', '20-9750001'] as $index => $number) {
            DB::table('users')->insert([
                'role' => 'student', 'id_number' => $number, 'first_name' => 'SR expiry', 'last_name' => 'Check',
                'email' => "sr-check-$index@example.test", 'password_hash' => 'unused',
                'status' => $number === $active ? 'active' : 'inactive',
                'graduation_archived_at' => $number === '20-9750001' ? now() : null,
            ]);
        }
        $student = (array) DB::table('users')->where('id_number', $active)->first();

        $this->withSession(['user' => $admin])->get(route('admin.dashboard', [
            'section' => 'student-archive', 'sr_code' => $active,
        ]))->assertOk()->assertSee('SR code expired in 2026.')
            ->assertViewHas('archiveDirectory', function ($rows) use ($expired, $active) {
                $codes = $rows->pluck('id_number');
                return $codes->contains($expired) && !$codes->contains($active) && !$codes->contains('23-9750001')
                    && !$codes->contains('22-TEST') && !$codes->contains('20-9750001');
            });
        $this->get(route('admin.dashboard', [
            'section' => 'student-archive', 'archive_filter' => 'archived',
        ]))->assertOk()->assertViewHas('archiveDirectory', fn ($rows) => $rows->pluck('id_number')->contains('20-9750001'));
        $pane = route('admin.student-archive.pane', ['archive_filter' => 'archived']);
        $this->get($pane)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-archive-loaded', false)
            ->assertSee('20-9750001')
            ->assertDontSee('<html', false)
            ->assertDontSee('studentArchiveWorkspace', false);
        $this->withSession(['user' => $student])->get(route('student.dashboard', ['tab' => 'profile']))
            ->assertOk()->assertSee('Expired in 2026');
        $this->get($pane)->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('users', ['user_id' => $student['user_id'], 'graduation_archived_at' => null]);
    }

    public function test_oca_can_archive_and_restore_exact_sr_code_with_history_intact(): void
    {
        $admin = $this->fixtureUser('admin');
        $student = $this->fixtureUser('student');
        $application = DB::table('applications')->where('user_id', $student['user_id'])->first();
        $this->assertNotNull($application);
        $recordsUrl = route('admin.dashboard', ['section' => 'student-archive', 'sr_code' => $student['id_number']]);
        $archiveUrl = route('admin.student-archive.update');
        $fields = ['student_id' => $student['user_id'], 'sr_code' => $student['id_number']];

        $this->withSession(['user' => $student])->post($archiveUrl, $fields + ['action' => 'archive', 'confirm_graduation' => '1'])
            ->assertRedirect(route('student.dashboard'));

        $this->withSession(['user' => $admin])->get($recordsUrl)->assertOk()
            ->assertSee('Archive student');
        $this->post($archiveUrl, $fields + ['action' => 'archive', 'confirm_graduation' => '1', 'practice_archive' => '1'])
            ->assertNotFound();
        $this->post($archiveUrl, $fields + ['action' => 'archive'])->assertSessionHasErrors('confirm_graduation');
        $this->post($archiveUrl, array_replace($fields, ['sr_code' => 'UNMATCHED-SR', 'action' => 'archive', 'confirm_graduation' => '1']))
            ->assertSessionHas('archive_error');
        $this->assertDatabaseHas('users', ['user_id' => $student['user_id'], 'graduation_archived_at' => null]);

        $this->post($archiveUrl, $fields + ['action' => 'archive', 'confirm_graduation' => '1'])
            ->assertRedirect($recordsUrl)->assertSessionHas('archive_success');
        $this->assertDatabaseHas('users', [
            'user_id' => $student['user_id'], 'status' => $student['status'], 'graduation_archived_by' => $admin['user_id'],
        ]);
        $this->assertDatabaseHas('applications', ['application_id' => $application->application_id, 'status' => $application->status]);
        $this->get($recordsUrl)->assertOk()->assertSee('Restore student')->assertSee($application->application_code);
        $directory = route('admin.applications.directory', ['q' => $application->application_code]);
        $this->getJson($directory)->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson(route('admin.applications.review'), [
            'action' => 'remark', 'application_id' => $application->application_id, 'remarks' => 'Archived record',
        ])->assertConflict();

        $this->withSession(['user' => $student])->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->withSession(['user' => $admin])->post($archiveUrl, $fields + ['action' => 'restore'])
            ->assertRedirect($recordsUrl)->assertSessionHas('archive_success');
        $this->assertDatabaseHas('users', ['user_id' => $student['user_id'], 'graduation_archived_at' => null]);
        $this->getJson($directory)->assertOk()->assertJsonFragment(['application_code' => $application->application_code]);
        $this->withSession(['user' => $student])->get(route('student.dashboard'))->assertOk();
    }

    private function fixtureUser(string $role): array
    {
        $user = DB::table('users')->where('role', $role)->where('status', 'active')
            ->when($role === 'student', fn ($query) => $query->whereNotNull('id_number')->where('id_number', '<>', '')
                ->whereIn('user_id', DB::table('applications')->select('user_id')))
            ->first(['user_id', 'role', 'id_number', 'email', 'first_name', 'last_name', 'course', 'college', 'status']);
        $this->assertNotNull($user);

        return (array) $user;
    }
}
