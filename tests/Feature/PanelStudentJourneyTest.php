<?php

namespace Tests\Feature;

use App\Services\EventSchedule;
use App\Services\StudentApplicationProgress;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelStudentJourneyTest extends TestCase
{
    use DatabaseTransactions;

    private function student(): array
    {
        $id = DB::table('applications as a')->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->join('users as u', 'u.user_id', '=', 'a.user_id')->where('u.role', 'student')
            ->where('t.code', 'audition_recruitment')->value('u.user_id');
        $this->assertNotNull($id);
        $user = (array) DB::table('users')->where('user_id', $id)->first();
        unset($user['password'], $user['password_hash']);
        return $user;
    }

    public function test_progress_snapshot_is_private_and_changes_with_the_official_record(): void
    {
        $student = $this->student();
        $id = DB::table('applications as a')->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->where('a.user_id', $student['user_id'])->where('t.code', 'audition_recruitment')->value('a.application_id');
        DB::table('applications')->where('application_id', $id)->update(['current_stage' => 2, 'status' => 'Under Review', 'remarks' => 'INTERNAL-PANEL-REVIEW']);
        $this->withSession(['user' => $student]);
        $first = $this->getJson('/student/applications/progress')->assertOk();
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->assertSame((int) $student['user_id'], $first->json('studentId'));
        $first->assertDontSee('INTERNAL-PANEL-REVIEW');
        $own = DB::table('applications as a')->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->where('a.user_id', $student['user_id'])->pluck('a.application_id')->all();
        $this->assertEqualsCanonicalizing($own, array_column($first->json('applications'), 'id'));
        $app = collect($first->json('applications'))->firstWhere('id', $id);
        $this->assertSame(['complete','current','upcoming','upcoming','upcoming'], array_column($app['steps'], 'state'));
        $this->assertNull($app['decisionRecord']);
        DB::table('applications')->where('application_id', $id)->update(['current_stage' => 5, 'status' => 'Approved']);
        $updated = $this->getJson('/student/applications/progress')->assertOk();
        $app = collect($updated->json('applications'))->firstWhere('id', $id);
        $this->assertSame('Approved', $app['status']);
        $this->assertSame(array_fill(0, 5, 'complete'), array_column($app['steps'], 'state'));
        $this->assertArrayNotHasKey('ai_score', $app);
    }

    public function test_completed_color_does_not_hide_returned_or_rejected_stages(): void
    {
        $app = ['type_code' => 'audition_recruitment', 'current_stage' => 2, 'status' => 'Incomplete'];
        $this->assertSame(['complete','action','upcoming','upcoming','upcoming'], array_column(StudentApplicationProgress::steps($app), 'state'));
        $app['status'] = 'Rejected';
        $this->assertSame(['complete','closed','upcoming','upcoming','upcoming'], array_column(StudentApplicationProgress::steps($app), 'state'));
        $app['status'] = 'Approved'; $app['current_stage'] = 4;
        $this->assertSame(['complete','complete','complete','current','upcoming'], array_column(StudentApplicationProgress::steps($app), 'state'));
    }

    public function test_snapshot_rejects_anonymous_and_other_roles(): void
    {
        $this->getJson('/student/applications/progress')->assertRedirect('/login');
        $admin = (array) DB::table('users')->where('role', 'admin')->first();
        unset($admin['password'], $admin['password_hash']);
        $this->withSession(['user' => $admin])->getJson('/student/applications/progress')->assertRedirect('/admin/dashboard');
    }

    public function test_student_guide_and_upcoming_dates_are_visible_without_new_clickable_stages(): void
    {
        $this->withSession(['user' => $this->student()])->get('/student/dashboard')->assertOk()
            ->assertSee('data-journey-stages', false)->assertSeeText('Application progress')
            ->assertSeeText('New or first-year student?')->assertSeeText('Audition calls')
            ->assertDontSeeText('Culture and Arts Development Manual · WI-OCA-03, WI-OCA-04, WI-OCA-05 and WI-OCA-10')
            ->assertSeeText('Membership alone does not automatically grant a financial benefit.')
            ->assertSeeText('Event date · Soonest first')->assertSeeText('Latest from OCA')
            ->assertSeeText('PATHFit')->assertDontSee('data-open-progress-stage', false);
    }

    public function test_schedule_uses_event_dates_and_times_rather_than_posting_or_registration_order(): void
    {
        $events = [
            ['event_id'=>1,'event_date'=>'2026-10-18','event_time'=>'09:00:00','status'=>'Completed'],
            ['event_id'=>2,'event_date'=>'2026-11-01','event_time'=>'09:00:00','status'=>'Upcoming'],
            ['event_id'=>3,'event_date'=>'2026-10-20','event_time'=>'14:00:00','status'=>'Upcoming'],
            ['event_id'=>4,'event_date'=>'2026-10-20','event_time'=>'08:00:00','status'=>'Upcoming'],
            ['event_id'=>5,'event_date'=>'2026-10-01','event_time'=>'09:00:00','status'=>'Completed'],
        ];
        $this->assertSame([4,3,2,1,5], array_column(EventSchedule::ordered($events, '2026-10-19'), 'event_id'));
    }

    public function test_student_upcoming_feed_omits_planning_and_past_records(): void
    {
        DB::table('events')->update(['status' => 'Completed']);
        $ids = DB::table('events')->orderBy('event_id')->limit(3)->pluck('event_id');
        $this->assertCount(3, $ids);
        foreach ([['Near arts activity','Upcoming',now()->addDay()->toDateString()], ['Past arts activity','Upcoming',now()->subDay()->toDateString()], ['Unpublished arts activity','Planning',now()->addDays(2)->toDateString()]] as $index => [$title,$status,$event_date]) {
            DB::table('events')->where('event_id', $ids[$index])->update(compact('title','status','event_date') + ['description'=>'Official university arts activity.']);
        }
        $this->withSession(['user' => $this->student()])->get('/student/dashboard')->assertOk()
            ->assertViewHas('upcomingEvents', fn ($events) => count($events) === 1 && $events[0]['title'] === 'Near arts activity');
    }
}
