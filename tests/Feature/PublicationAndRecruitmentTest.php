<?php

namespace Tests\Feature;

use App\Services\StudentApplicationProgress;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicationAndRecruitmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_audition_entry_keeps_its_destination_through_sign_in(): void
    {
        $this->get('/')->assertOk()->assertSee('/login?section=auditions', false);
        $this->get('/login?section=auditions')->assertOk()->assertSee('/login?section=auditions" id="loginForm"', false);
        $this->post('/login?section=auditions', [])->assertRedirect(route('login', ['section' => 'auditions']));
        $student = (array) DB::table('users')->where('role', 'student')->where('status', 'active')->first();
        $password = bin2hex(random_bytes(16));
        DB::table('users')->where('user_id', $student['user_id'])->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        $this->post('/login?section=auditions', ['email' => $student['email'], 'password' => $password])
            ->assertRedirect(route('student.dashboard', ['tab' => 'applications']).'#audition-calls');
    }

    public function test_oca_can_release_one_event_at_a_specific_minute(): void
    {
        $this->travelTo(now()->startOfMinute());
        $release = now()->addMinutes(5);
        $date = now()->addDays(2)->toDateString();
        $admin = (array) DB::table('users')->where('role', 'admin')->first();
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $this->withSession(['user' => $admin]);
        $event = ['action' => 'save', 'title' => 'Campus rehearsal', 'date' => $date, 'time' => '14:00', 'status' => 'Planning'];
        $id = $this->postJson('/admin/events/save', $event)->assertOk()->json('event_id');
        $draftId = $this->postJson('/admin/events/save', array_merge($event, ['title' => 'Second rehearsal']))->assertOk()->json('event_id');
        $this->postJson('/admin/events/save', array_merge($event, [
            'event_id' => $id, 'status' => 'Upcoming', 'publish_at' => $release->format('Y-m-d\TH:i'),
        ]))->assertOk();
        $this->withSession(['user' => $student]);
        $this->get('/events')->assertOk()->assertViewHas('eventsData', fn ($rows) => !in_array($id, array_column($rows, 'id')));
        $this->postJson('/events/rsvp', ['event_id' => $id, 'action' => 'register'])->assertNotFound();
        $this->get('/')->assertOk()->assertViewHas('upcomingEvents', fn ($rows) => !in_array($id, array_column($rows, 'event_id')));
        $this->travelTo($release);
        $this->get('/events')->assertOk()->assertViewHas('eventsData', fn ($rows) =>
            in_array($id, array_column($rows, 'id')) && !in_array($draftId, array_column($rows, 'id')));
        $this->postJson('/events/rsvp', ['event_id' => $id, 'action' => 'register'])->assertOk();
    }

    public function test_students_see_calls_in_publication_order_and_get_separate_group_timelines(): void
    {
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $adminId = DB::table('users')->where('role', 'admin')->value('user_id');
        $category = DB::table('talent_categories')->value('category_id');
        $type = DB::table('application_types')->where('code', 'audition_recruitment')->value('type_id');
        $ids = [];
        foreach (['Band', 'Dance', 'Choir'] as $i => $group) {
            $id = DB::table('audition_calls')->insertGetId([
                'call_code' => "QA-CALL-$i", 'title' => "$group call", 'rpag_group' => $group,
                'status' => 'Published', 'talent_category_id' => $category, 'created_by' => $adminId,
                'registration_opens_at' => now()->subDay(), 'registration_closes_at' => now()->addDay(),
                'audition_at' => now()->addDays(4 - $i), 'venue' => 'Rehearsal hall',
                'selection_criteria' => 'Prepare the assigned performance piece.',
            ]);
            DB::table('audition_call_history')->insert(['audition_call_id' => $id, 'to_status' => 'Published',
                'changed_at' => now()->subHours($i + 1), 'changed_by' => $adminId]);
            $ids[] = $id;
        }
        $this->withSession(['user' => $student])->get('/student/dashboard?tab=applications')->assertOk()
            ->assertSeeInOrder(array_map(fn ($id) => 'data-apply-call="'.$id.'"', $ids), false)
            ->assertSeeText('Prepare the assigned performance piece.');
        foreach ($ids as $i => $id) {
            DB::table('applications')->insert(['application_code' => "QA-APP-$i", 'user_id' => $student['user_id'],
                'type_id' => $type, 'audition_call_id' => $id, 'talent_category_id' => $category,
                'status' => 'Pending', 'current_stage' => 1]);
        }
        DB::table('applications')->where('application_code', 'QA-APP-0')->update(['status' => 'Approved', 'current_stage' => 5]);
        $response = $this->getJson('/student/applications/progress')->assertOk();
        $apps = collect($response->json('applications'))->keyBy('code');
        $this->assertSame(array_fill(0, 5, 'complete'), array_column($apps['QA-APP-0']['steps'], 'state'));
        $this->assertSame('Pending', $apps['QA-APP-1']['status']);
        $this->assertSame('Pending', $apps['QA-APP-2']['status']);
        $this->get('/student/dashboard?tab=applications')->assertOk()
            ->assertSee('data-journey-picker', false)->assertSeeText('View my application');
        $this->assertSame(array_fill(0, 5, 'complete'), array_column(StudentApplicationProgress::steps([
            'type_code' => 'pathfit_exemption', 'current_stage' => 5, 'status' => 'Approved',
        ]), 'state'));
    }
}
