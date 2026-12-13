<?php

namespace Tests\Feature;

use App\Services\EventRegistration;
use App\Services\EventSchedule;
use App\Support\VerifiedUniversityEvents;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerifiedEventsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_import_is_idempotent_and_does_not_manufacture_applicants_or_participation(): void
    {
        $before=[];
        foreach (['users','applications','audition_calls','event_attendance','benefit_records'] as $table) $before[$table]=DB::table($table)->count();
        $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
        $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
        $keys=array_column(VerifiedUniversityEvents::all(),'source_key');
        $this->assertSame(count($keys),DB::table('events')->whereIn('source_key',$keys)->count());
        foreach ($before as $table=>$count) $this->assertSame($count,DB::table($table)->count(),$table.' must not change');
        $this->assertSame(0,DB::table('events')->whereIn('source_key',$keys)->whereNotNull('event_time')->count());
        $this->assertSame(0,DB::table('events')->whereIn('source_key',$keys)->whereNotNull('expected_attendees')->count());
    }

    public function test_events_display_a_clean_pdf_url_for_previously_imported_sources(): void
    {
        $this->artisan('artemis:import-verified-events', ['--apply' => true])->assertExitCode(0);
        $sourceKey = EventRegistration::PRACTICE_SOURCE_KEY;
        $event = DB::table('events')->where('source_key', $sourceKey)->first();
        $cleanUrl = $event->source_url . '?download=1';
        $savedUrl = $cleanUrl . '#page=3';
        DB::table('events')->where('event_id', $event->event_id)->update(['source_url' => $savedUrl]);

        $this->get('/events')->assertOk()->assertViewHas('eventsData', function ($events) use ($event, $cleanUrl) {
            $displayedEvent = collect($events)->firstWhere('id', (int) $event->event_id);
            return $displayedEvent['sourceUrl'] === $cleanUrl;
        });
        $this->assertDatabaseHas('events', ['event_id' => $event->event_id, 'source_url' => $savedUrl]);
    }

    public function test_closed_source_registration_cannot_be_bypassed_with_a_direct_request(): void
    {
        $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
        $eventId=DB::table('events')->where('source_key','pssfns3-2026')->value('event_id');
        DB::table('events')->where('event_id',$eventId)->update(['status'=>'Upcoming','event_date'=>now()->addWeek()->toDateString()]);
        $student=(array)DB::table('users')->where('role','student')->first();
        $before=DB::table('event_attendance')->count();
        $this->withSession(['user'=>$student])->postJson('/events/rsvp',['event_id'=>$eventId,'action'=>'register'])
            ->assertStatus(409)->assertJsonFragment(['error'=>'Organizer registration ended September 15, 2026 for presenters/competitors and October 2, 2026 for non-presenters. No new ARTEMIS RSVP is accepted.']);
        $this->assertSame($before,DB::table('event_attendance')->count());
    }

    public function test_local_rsvp_practice_uses_the_student_session_for_the_closed_exchange(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'Asia/Manila'));
        $this->app->instance('env', 'local');
        $this->artisan('artemis:import-verified-events', ['--apply' => true])->assertExitCode(0);
        $event = DB::table('events')->where('source_key', EventRegistration::PRACTICE_SOURCE_KEY)->first();
        $defenseEvent = DB::table('events')->where('source_key', EventRegistration::DEFENSE_FEATURED_SOURCE)->first();
        $newArchiveEvent = DB::table('events')->where('source_key', 'paskong-red-spartans-pb-2019')->first();
        $strasucSource = 'strasuc-caf-closing-pb-2022';
        $strasucEvent = DB::table('events')->where('source_key', $strasucSource)->first();
        $this->assertSame('2019-12-06', $newArchiveEvent->event_date);
        $this->assertSame('Completed', $newArchiveEvent->status);
        $this->assertSame('2022-11-18', $strasucEvent->event_date);
        $this->assertSame('Completed', $strasucEvent->status);
        DB::table('event_practice_rsvps')->where('event_id', $defenseEvent->event_id)->delete();
        $additionalPastIds = DB::table('events')->whereIn('source_key', [
            'pssfns3-2026', 'nbdb-book-nook-visit-nasugbu-2026', 'steam-library-book-fair-pb-2026', '58th-commencement-nasugbu-2026',
        ])->pluck('event_id');
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $token = bin2hex(random_bytes(20));
        $request = ['event_id' => $event->event_id, 'action' => 'register', 'practice' => true, 'csrf_token' => $token];
        $sessionKey = 'event_rsvp_practice.' . $student['user_id'];
        $practiceIds = [$event->event_id, $defenseEvent->event_id, $newArchiveEvent->event_id, $strasucEvent->event_id, ...$additionalPastIds];
        $attendanceBefore = DB::table('event_attendance')->whereIn('event_id', $practiceIds)->count();

        $this->get('/events')->assertOk()->assertViewHas('eventsData', function ($events) use ($strasucSource) {
            $row = collect($events)->firstWhere('practiceSource', $strasucSource);
            return $row && $row['practiceOpen'] && !$row['practiceAvailable'];
        });
        $loginUrl = route('login', ['practice' => $strasucSource]);
        $this->get($loginUrl)->assertOk()->assertSee('action="' . $loginUrl . '"', false);
        $this->withSession(['_token' => $token])->post($loginUrl, ['_token' => $token])->assertRedirect($loginUrl);
        $this->withSession(['_token' => $token])->postJson('/events/rsvp', $request)->assertRedirect('/login');
        DB::table('performer_profiles')->updateOrInsert(['user_id' => $student['user_id']], ['active_member' => 0]);
        $this->withSession(['user' => $student, '_token' => $token])->get('/student/dashboard')->assertSeeText('Practice RSVP');
        $this->get('/events')->assertOk()->assertViewHas('eventsData', function ($events) use ($defenseEvent) {
            $row = collect($events)->firstWhere('id', (int) $defenseEvent->event_id);
            return $row['practiceRpagOnly'] && !$row['practiceAvailable'];
        });
        $this->postJson('/events/rsvp', ['event_id' => $defenseEvent->event_id] + $request)->assertForbidden();
        DB::table('performer_profiles')->where('user_id', $student['user_id'])->update(['active_member' => 1]);
        $this->postJson('/events/rsvp', ['practice' => false] + $request)->assertStatus(409);
        $this->assertCount(4, $additionalPastIds);
        foreach ($additionalPastIds as $eventId) {
            $this->postJson('/events/rsvp', ['event_id' => $eventId, 'practice' => false] + $request)->assertStatus(409);
            $this->postJson('/events/rsvp', ['event_id' => $eventId] + $request)->assertOk()->assertJsonPath('registered', true);
        }
        $this->postJson('/events/rsvp', $request)->assertOk()->assertJsonPath('registered', true)
            ->assertSessionHas($sessionKey, true);
        $this->get('/events?practice=1')->assertOk()->assertSeeText('December 12, 2026')
            ->assertViewHas('eventsData', function ($events) use ($event, $defenseEvent) {
                $rows = collect($events)->keyBy('id');
                return $rows[$event->event_id]['practiceRegistered']
                    && $rows[$defenseEvent->event_id]['practiceAvailable']
                    && !$rows[$defenseEvent->event_id]['practiceRegistered'];
            });
        $this->postJson('/events/rsvp', ['event_id' => $defenseEvent->event_id] + $request)->assertOk()->assertJsonPath('registered', true);
        $this->postJson('/events/rsvp', ['event_id' => $newArchiveEvent->event_id] + $request)->assertOk()->assertJsonPath('registered', true);
        $this->get($loginUrl)->assertRedirect(route('events', ['practice' => $strasucSource]));
        $this->postJson('/events/rsvp', ['event_id' => $strasucEvent->event_id] + $request)->assertOk()->assertJsonPath('registered', true);
        $this->postJson('/events/rsvp', ['action' => 'cancel'] + $request)->assertOk()->assertJsonPath('registered', false)
            ->assertSessionMissing($sessionKey);
        $this->get('/events')->assertOk()
            ->assertViewHas('eventsData', fn ($events) => collect($events)->firstWhere('id', (int) $defenseEvent->event_id)['practiceRegistered']);

        $rosterUrl = route('admin.events.practice-rsvps', $defenseEvent->event_id);
        $bantogRequest = ['event_id' => $defenseEvent->event_id] + $request;
        $this->getJson($rosterUrl)->assertRedirect(route('student.dashboard'));
        $this->postJson('/events/rsvp', $bantogRequest)->assertOk()->assertJsonPath('registered', true);
        $admin = (array) DB::table('users')->where('role', 'admin')->first();
        $this->withSession(['user' => $admin])->getJson($rosterUrl)->assertOk()
            ->assertJsonCount(1, 'participants')
            ->assertJsonPath('participants.0.name', trim($student['first_name'] . ' ' . $student['last_name']));
        $this->getJson(route('admin.events.practice-rsvps', $newArchiveEvent->event_id))->assertNotFound();
        $this->withSession(['user' => $student])->postJson('/events/rsvp', ['action' => 'cancel'] + $bantogRequest)
            ->assertOk()->assertJsonPath('registered', false);
        $this->withSession(['user' => $admin])->getJson($rosterUrl)->assertOk()->assertJsonCount(0, 'participants');
        $this->withSession(['user' => $student]);

        $this->assertSame($attendanceBefore, DB::table('event_attendance')->whereIn('event_id', $practiceIds)->count());
        $this->assertDatabaseHas('events', ['event_id' => $event->event_id, 'status' => 'Completed', 'registration_mode' => 'closed']);

        $this->travelTo(Carbon::parse('2026-12-12 23:59:59', 'Asia/Manila'));
        $this->postJson('/events/rsvp', $request)->assertOk()->assertJsonPath('registered', true);
        $this->travelTo(Carbon::parse('2026-12-13 00:00:00', 'Asia/Manila'));
        $this->get('/student/dashboard')->assertDontSeeText('Practice RSVP');
        $this->postJson('/events/rsvp', $request)->assertNotFound();
        foreach ($additionalPastIds as $eventId) {
            $this->postJson('/events/rsvp', ['event_id' => $eventId] + $request)->assertNotFound();
        }

        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'Asia/Manila'));
        $this->app->instance('env', 'production');
        $this->get('/student/dashboard')->assertDontSeeText('Practice RSVP');
        $this->postJson('/events/rsvp', $request)->assertNotFound();
    }

    public function test_rescheduled_practice_is_available_to_students_through_december_20(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 23:59:59', 'Asia/Manila'));
        $this->app->instance('env', 'local');
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $token = bin2hex(random_bytes(20));
        $this->withSession(['user' => $student, '_token' => $token]);

        $samples = [];
        $statuses = ['Ongoing', 'Upcoming', 'Ongoing', 'Upcoming'];
        foreach (array_combine(EventRegistration::DEFENSE_SAMPLE_SOURCES, $statuses) as $source => $status) {
            $eventId = DB::table('events')->insertGetId([
                'title' => '[Sample] '.strtolower($status).' defense event',
                'source_key' => $source,
                'status' => $status,
                'event_date' => $status === 'Ongoing' ? '2026-12-08' : '2026-12-20',
                'event_end_date' => '2026-12-20',
                'registration_mode' => 'closed',
            ]);
            $samples[$eventId] = $status;
            $request = ['event_id' => $eventId, 'action' => 'register', 'csrf_token' => $token];
            $this->postJson('/events/rsvp', $request)->assertStatus(409);
            $this->postJson('/events/rsvp', $request + ['practice' => true])->assertOk()->assertJsonPath('registered', true);
            $this->assertDatabaseMissing('event_attendance', ['event_id' => $eventId]);
        }

        $this->get('/events')->assertOk()->assertViewHas('eventsData', function ($events) use ($samples) {
            $rows = collect($events)->keyBy('id');
            foreach ($samples as $id => $status) {
                if (!$rows->has($id) || $rows[$id]['status'] !== $status || !$rows[$id]['practiceRegistered']) return false;
            }
            return true;
        });
        $this->app->instance('env', 'production');
        $this->get('/events')->assertOk()->assertSee('December 20, 2026')->assertSee('modalRsvpPractice');
        $this->postJson('/events/rsvp', $request + ['practice' => true])->assertOk()->assertJsonPath('registered', true);
        $this->travelTo(Carbon::parse('2026-12-21 00:00:00', 'Asia/Manila'));
        $this->get('/events')->assertOk()->assertDontSee('[Sample] ongoing defense event')->assertDontSee('[Sample] upcoming defense event');
        $this->postJson('/events/rsvp', $request + ['practice' => true])->assertNotFound();
    }

    public function test_import_catalogue_is_limited_to_verified_nasugbu_or_pablo_borbon_events(): void
    {
        $events=VerifiedUniversityEvents::all();
        $this->assertNotEmpty($events);
        foreach ($events as $event) {
            $this->assertMatchesRegularExpression('/ARASOF-Nasugbu|Pablo Borbon/',$event['location']);
            $this->assertStringStartsWith('https://',$event['source_url']);
        }
        $keys=array_column($events,'source_key');
        foreach (['ccp-pasinaya-batstateu-2026','hiraya-batstateu-leg-2025','journo-eskwela-2025','lex-opening-2025'] as $excluded) {
            $this->assertNotContains($excluded,$keys);
        }
        $this->assertSame(count($keys),count(array_unique($keys)));
    }

    public function test_same_day_rsvp_closes_at_published_start_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 14:00:00', 'Asia/Manila'));
        $eventId = DB::table('events')->insertGetId([
            'title' => 'Campus arts open rehearsal', 'status' => 'Upcoming',
            'event_date' => now()->toDateString(), 'event_time' => '14:00:00',
            'event_type' => 'Training', 'registration_mode' => 'internal',
        ]);
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $this->assertNull(EventRegistration::closedReason([
            'status' => 'Upcoming', 'event_date' => now()->toDateString(), 'event_time' => '14:15:00',
        ]));
        $this->withSession(['user' => $student])->postJson('/events/rsvp', ['event_id' => $eventId, 'action' => 'register'])
            ->assertStatus(409)->assertJsonPath('error', 'This event has already started or ended. New RSVP is closed.');
        $this->assertDatabaseMissing('event_attendance', ['event_id' => $eventId, 'user_id' => $student['user_id']]);
    }

    public function test_completed_2026_arts_import_keeps_kpi_targets_separate_from_actual_awards_and_participation(): void
    {
        $counts=[];
        foreach (['benefit_records','event_attendance','qeo_measurements'] as $table) $counts[$table]=DB::table($table)->count();
        $competitionCount=DB::table('events')->where('status','Completed')->where('event_type','like','%Competition%')->count();
        $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
        $historical=array_filter(VerifiedUniversityEvents::all(),fn($event)=>$event['event_date']>='2026-01-01' && $event['event_end_date']<'2026-10-21');
        $this->assertGreaterThanOrEqual(5,count($historical));
        foreach ($historical as $event) {
            $this->assertStringStartsWith('2026-',$event['event_date']);
            $stored=DB::table('events')->where('source_key',$event['source_key'])->first();
            $this->assertSame('Completed',$stored->status);
            $this->assertSame('closed',$stored->registration_mode);
            $this->assertNotNull(EventRegistration::closedReason((array)$stored));
        }
        foreach ($counts as $table=>$count) $this->assertSame($count,DB::table($table)->count(),$table.' must not gain fabricated evidence');
        $this->assertSame($competitionCount,DB::table('events')->where('status','Completed')->where('event_type','like','%Competition%')->count());
        $this->get('/events')->assertOk()->assertSeeText('BANTOG 2026: Pista sa Nayon')
            ->assertSeeText('Cultural Exchange for Glocal Teachers 2026');
    }

    public function test_commitment_wall_uses_organizer_link_through_the_published_last_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 23:59:59', 'Asia/Manila'));
        $source = 'gad-nasugbu-commitment-wall-2026';
        $this->artisan('artemis:import-verified-events', ['--apply' => true, '--source' => $source])->assertExitCode(0);
        $id = (int) DB::table('events')->where('source_key', $source)->value('event_id');
        $this->assertDatabaseHas('events', [
            'event_id' => $id, 'event_date' => '2026-11-25', 'event_end_date' => '2026-12-12',
            'registration_mode' => 'external', 'status' => 'Ongoing',
        ]);
        $organizerUrl = 'https://padlet.com/gadnasugbu/united-for-a-vaw-free-batstateu-s025s6lj3o1qn5uap3u3';
        $this->get('/events')->assertOk()->assertViewHas('eventsData', fn ($events) =>
            collect($events)->firstWhere('id', $id)['externalJoinUrl'] === $organizerUrl);
        $student = (array) DB::table('users')->where('role', 'student')->first();
        $this->withSession(['user' => $student])->postJson('/events/rsvp', ['event_id' => $id, 'action' => 'register'])->assertStatus(409);
        $this->assertDatabaseMissing('event_attendance', ['event_id' => $id]);
        $this->travelTo(Carbon::parse('2026-12-13 00:00:00', 'Asia/Manila'));
        $this->get('/events')->assertOk()->assertViewHas('eventsData', function ($events) use ($id) {
            $event = collect($events)->firstWhere('id', $id);
            return $event['status'] === 'Completed' && $event['externalJoinUrl'] === null;
        });
    }

    public function test_multi_day_ongoing_event_remains_visible_on_home_and_student_overview(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-22 10:00:00','Asia/Manila'));
        try {
            $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
            $this->get('/')->assertOk()->assertSeeText('Cultural Calendar')
                ->assertViewHas('upcomingEvents',fn($events)=>in_array('pssfns3-2026',array_column($events,'source_key'),true))
                ->assertViewHas('eventsForJs', function ($events) {
                    $event = collect($events)->first(fn ($event) => str_contains($event['title'], 'PSSFNS 3'));
                    return $event && $event['status'] === 'Ongoing' && $event['registrationMode'] === 'closed' && $event['registrationReason'];
                });
            $student=(array)DB::table('users')->where('role','student')->first();
            $this->withSession(['user'=>$student])->get('/student/dashboard')->assertOk()
                ->assertViewHas('upcomingEvents',fn($events)=>in_array('pssfns3-2026',array_column($events,'source_key'),true));
            $this->assertSame('Ongoing',DB::table('events')->where('source_key','pssfns3-2026')->value('status'));
        } finally { Carbon::setTestNow(); }
    }

    public function test_public_event_details_preserve_official_sources_and_unknown_times_and_capacity(): void
    {
        $this->artisan('artemis:import-verified-events',['--apply'=>true])->assertExitCode(0);
        $this->get('/events')->assertOk()->assertSeeText('View official source')
            ->assertViewHas('eventsData',function($events) {
                $events=array_column($events,null,'title');
                $event=$events['Third Philippine Small-Scale Fisheries National Symposium (PSSFNS 3)'];
                return $event['sourceUrl']==='https://pssfns3.batstate-u.edu.ph/'
                    && $event['time']==='' && $event['expectedAttendees']===null
                    && $event['endDate']==='October 23, 2026' && !empty($event['registrationReason']);
            });
    }

    public function test_past_upcoming_status_does_not_reopen_registration_and_multi_day_sort_uses_end_date(): void
    {
        $this->assertNotNull(EventRegistration::closedReason(['status'=>'Upcoming','event_date'=>'2026-10-20'],'2026-10-21'));
        $this->assertNull(EventRegistration::closedReason(['status'=>'Upcoming','event_date'=>'2026-10-25'],'2026-10-21'));
        $sorted=EventSchedule::ordered([
            ['event_id'=>1,'status'=>'Completed','event_date'=>'2026-10-21'],
            ['event_id'=>2,'status'=>'Ongoing','event_date'=>'2026-10-21','event_end_date'=>'2026-10-23'],
        ],'2026-10-22');
        $this->assertSame(2,$sorted[0]['event_id']);
    }
}
