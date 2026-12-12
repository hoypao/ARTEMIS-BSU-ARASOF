<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicHomeFeedTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_changes_between_guest_student_and_logged_out_views(): void
    {
        $this->get('/')->assertOk()->assertViewHas('isStudent',false)
            ->assertSeeText('Latest News & Updates')->assertSeeText('Cultural Calendar')->assertSee('href="'.e(route('events')).'"', false)
            ->assertDontSeeText('Student sign in')->assertDontSeeText('Browse programs')
            ->assertDontSeeText('Open my workspace')->assertDontSeeText('Welcome back,')
            ->assertSee('id="bsuHymnPlayer" data-video-id=', false)->assertSee('assets/js/campus-hymn.js');
        $student=(array)DB::table('users')->where('role','student')->first();
        unset($student['password'],$student['password_hash']);
        $this->withSession(['user'=>$student])->get('/')->assertOk()->assertViewHas('isStudent',true)
            ->assertSeeText('Your student space, all in one place.')->assertSeeText('Go to Dashboard')
            ->assertSeeText('Your ARTEMIS updates, in one view.')->assertSeeText('Explore auditions')
            ->assertSee('href="'.e(route('student.dashboard', ['tab' => 'applications', 'focus' => 'audition-calls'])).'"', false)
            ->assertSeeText('Open my workspace')->assertSeeText('View my application updates')
            ->assertSee('href="'.e(route('student.dashboard', ['tab'=>'applications'])).'"', false)
            ->assertSee('student/dashboard?tab=profile', false)
            ->assertSeeText('Contact OCA about new requests.')
            ->assertDontSeeText('PATHFit Exemption Applications Accepted')
            ->assertSee('id="bsuHymnPlayer" data-video-id=', false)->assertSee('assets/js/campus-hymn.js');
        $this->get('/logout')->assertRedirect(route('home'));
        $this->get('/')->assertOk()->assertViewHas('isStudent',false)
            ->assertSeeText('Cultural Calendar')->assertDontSeeText('Open my workspace');
    }

    public function test_event_labels_preserve_unknown_venues_and_cross_month_dates(): void
    {
        $this->assertSame('Community cultural hall',\App\Services\EventSchedule::campusLabel(['location'=>'Community cultural hall']));
        $this->assertSame('Pablo Borbon',\App\Services\EventSchedule::campusLabel(['location'=>'Narra Hall, BatStateU - Pablo Borbon']));
        $this->assertSame('ARASOF–Nasugbu',\App\Services\EventSchedule::campusLabel(['location'=>'BatStateU - ARASOF-Nasugbu campus']));
        $this->assertSame('Oct 31 – Nov 2, 2026',\App\Services\EventSchedule::dateLabel(['event_date'=>'2026-10-31','event_end_date'=>'2026-11-02']));
    }

    public function test_manual_guides_are_separate_from_dated_office_notices_without_mutating_their_records(): void
    {
        DB::table('announcements')->delete();
        foreach ([
            ['Stipend guide','Student stipend: eligibility and supporting evidence','Manual stipend reference.'],
            ['Program information','HULMAHAN: Culture and Arts Training Program','Manual training reference.'],
            ['Program information','New music workshop registration','Published workshop registration details.'],
            ['General','PATHFit Exemption Applications Accepted','Apply through the retired faculty portal.'],
        ] as [$tag,$title,$content]) DB::table('announcements')->insert(compact('tag','title','content')+['audience'=>'All Students','created_at'=>now()->subDay()]);
        $before=DB::table('announcements')->orderBy('announcement_id')->get()->toJson();
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $this->withSession(['user' => $student])->get('/')->assertOk()->assertSeeText('Student guides')->assertSeeText('OCA notices')
            ->assertSeeText('New music workshop registration')
            ->assertViewHas('studentGuides',fn($guides)=>count($guides)===2)
            ->assertViewHas('announcements',fn($notices)=>count($notices)===1 && $notices[0]['title']==='New music workshop registration')
            ->assertDontSeeText('Student stipend: eligibility and supporting evidence');
        $this->assertSame($before,DB::table('announcements')->orderBy('announcement_id')->get()->toJson());
    }

    public function test_home_shows_full_event_dates_and_only_concluded_records_in_recent_activities(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-10-22 10:00:00','Asia/Manila'));
        try {
            DB::table('events')->update(['status'=>'Planning']);
            DB::table('events')->insert([
                ['title'=>'Current multi-day symposium','status'=>'Ongoing','event_date'=>'2026-10-21','event_end_date'=>'2026-10-23','location'=>'Pablo Borbon','event_type'=>'Symposium','registration_mode'=>'closed','source_url'=>'https://pssfns3.batstate-u.edu.ph/'],
                ['title'=>'Concluded dance performance','status'=>'Completed','event_date'=>'2026-10-08','event_end_date'=>'2026-10-08','location'=>'Pablo Borbon','event_type'=>'Performance','registration_mode'=>'closed','source_url'=>'https://example.org/completed-performance'],
                ['title'=>'Incorrect future completion','status'=>'Completed','event_date'=>'2026-12-08','event_end_date'=>'2026-12-08','location'=>'Pablo Borbon','event_type'=>'Performance','registration_mode'=>'closed','source_url'=>'https://example.org/future'],
            ]);
            $before=DB::table('event_attendance')->count();
            $this->get('/')->assertOk()->assertSeeText('October 21–23, 2026')->assertSeeText('Latest News & Updates')
                ->assertSeeText('Concluded dance performance')->assertDontSeeText('Incorrect future completion')
                ->assertViewHas('upcomingEvents',fn($events)=>count($events)===1)
                ->assertViewHas('recentEvents',fn($events)=>count($events)===1 && $events[0]['title']==='Concluded dance performance')
                ->assertViewHas('eventsForJs',fn($events)=>count($events)===2 && $events[1]['status']==='Completed' && !empty($events[1]['registrationReason']));
            $this->assertSame($before,DB::table('event_attendance')->count());
        } finally { \Illuminate\Support\Carbon::setTestNow(); }
    }

    public function test_home_feed_keeps_personal_staff_and_sample_notices_out_of_public_html(): void
    {
        foreach ([
            ['Campus arts notice', 'General', 'All Students', 'See the OCA office for the published schedule.'],
            ['Missing Document: APP-2099-991', 'Action Required', 'All Students', 'PRIVATE-CORRECTION-BODY'],
            ['Application decision', 'General', 'All Students', 'PRIVATE-RESULT-BODY APP-2099-992'],
            ['Staff coordination only', 'General', 'All Staff', 'PRIVATE-STAFF-BODY'],
            ['[UAT] Announcement', 'General', 'All Students', 'SAMPLE-NOTICE-BODY'],
        ] as [$title, $tag, $audience, $content]) {
            DB::table('announcements')->insert(compact('title', 'tag', 'audience', 'content'));
        }
        $response = $this->get('/');
        $response->assertOk()->assertDontSeeText('Campus arts notice')
            ->assertDontSee('PRIVATE-CORRECTION-BODY')->assertDontSee('PRIVATE-RESULT-BODY')
            ->assertDontSee('PRIVATE-STAFF-BODY')->assertDontSee('SAMPLE-NOTICE-BODY');
        $user = (array) DB::table('users')->where('role', 'student')->first();
        unset($user['password'], $user['password_hash']);
        $this->withSession(['user' => $user])->get('/')->assertOk()
            ->assertSeeText('Campus arts notice')->assertDontSee('PRIVATE-CORRECTION-BODY')->assertDontSee('PRIVATE-RESULT-BODY')
            ->assertDontSee('PRIVATE-STAFF-BODY')->assertDontSee('SAMPLE-NOTICE-BODY')->assertSeeText('Go to Dashboard');
    }

    public function test_upcoming_feed_requires_future_upcoming_records_without_sample_markers(): void
    {
        DB::table('events')->update(['status' => 'Completed']);
        $ids = DB::table('events')->orderBy('event_id')->limit(6)->pluck('event_id');
        $this->assertCount(6, $ids);
        $future = now()->addWeek()->toDateString();
        $records = [
            ['Campus Arts Gathering', 'Upcoming', $future, 'Meet student artists on campus.'],
            ['Previous Arts Gathering', 'Upcoming', now()->subDay()->toDateString(), 'A previous activity.'],
            ['Planning Arts Gathering', 'Planning', $future, 'Not published.'],
            ['Cancelled Arts Gathering', 'Cancelled', $future, 'Cancelled.'],
            ['[VALIDATION] Arts Gathering', 'Upcoming', $future, 'Workflow validation.'],
            ['Sample Arts Gathering', 'Upcoming', $future, 'Sample schedule for system demonstration.'],
        ];
        foreach ($records as $index => [$title, $status, $event_date, $description]) {
            DB::table('events')->where('event_id', $ids[$index])->update(compact('title', 'status', 'event_date', 'description'));
        }
        foreach (range(1, 3) as $number) {
            DB::table('events')->insert([
                'title' => "Current campus activity {$number}",
                'status' => 'Ongoing',
                'event_date' => now()->subDay()->toDateString(),
                'event_end_date' => now()->addDay()->toDateString(),
            ]);
        }
        $response = $this->get('/');
        $response->assertOk()->assertViewHas('upcomingEvents', fn ($events) => count($events) === 3 && $events[0]['title'] === 'Campus Arts Gathering')
            ->assertSeeTextInOrder(['Cultural Calendar', 'Campus Arts Gathering', 'Upcoming', 'Current campus activity 1', 'Happening now'])
            ->assertDontSee('Previous Arts Gathering')->assertDontSee('Planning Arts Gathering')
            ->assertDontSee('Cancelled Arts Gathering')->assertDontSee('[VALIDATION] Arts Gathering')->assertDontSee('Sample Arts Gathering');
        $this->get('/events')->assertOk()->assertDontSee('[VALIDATION] Arts Gathering')->assertDontSee('Sample Arts Gathering');
        DB::table('events')->where('event_id', $ids[0])->update(['status' => 'Completed']);
        $this->get('/')->assertOk()
            ->assertSeeTextInOrder(['Cultural Calendar', 'Current campus activity 1', 'Happening now'])
            ->assertSee('href="'.e(route('events', ['focus' => 'calendar'])).'"', false)
            ->assertDontSee('#eventExplorer', false);
    }
    public function test_only_known_rescheduled_samples_can_be_displayed_with_a_sample_label(): void
    {
        $sample = ['title' => 'RPAG Orientation', 'description' => 'Sample schedule for system demonstration. Updated sample schedule: 2026-10-29.'];
        $this->assertTrue(\App\Services\PublicFeedVisibility::event($sample));
        $this->assertTrue(\App\Services\PublicFeedVisibility::isRescheduledSample($sample));
        $sample['title'] = '[UAT] RPAG Orientation';
        $this->assertFalse(\App\Services\PublicFeedVisibility::event($sample));
        $sample['title'] = 'RPAG Orientation';
        $sample['description'] = 'Sample schedule for system demonstration.';
        $this->assertFalse(\App\Services\PublicFeedVisibility::event($sample));
    }
}
