<?php

namespace Tests\Unit;

use App\Services\EventRegistration;
use App\Services\PublicFeedVisibility;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EventRegistrationWindowTest extends TestCase
{
    public function test_only_rescheduled_activities_are_available_for_hosted_practice(): void
    {
        $this->app->instance('env', 'production');
        $this->travelTo(Carbon::parse('2026-12-20 23:59:59', 'Asia/Manila'));
        $event = ['status' => 'Ongoing', 'registration_mode' => 'closed', 'event_end_date' => '2026-12-20'];
        foreach (EventRegistration::DEFENSE_SAMPLE_SOURCES as $source) {
            $event['source_key'] = $source;
            $this->assertTrue(PublicFeedVisibility::event($event));
            $this->assertTrue(EventRegistration::canPractice($event));
            $this->assertNotNull(EventRegistration::closedReason($event));
            $this->assertFalse(EventRegistration::canPractice(['status' => 'Cancelled'] + $event));
            $this->assertFalse(EventRegistration::canPractice(['publish_at' => '2026-12-21 00:00:00'] + $event));
        }
        $this->assertFalse(EventRegistration::canPractice(['source_key' => 'unrelated'] + $event));
        $this->assertFalse(EventRegistration::canPractice(['source_key' => EventRegistration::BANTOG_PRACTICE_SOURCE, 'status' => 'Completed'] + $event, true));
        $this->travelTo(Carbon::parse('2026-12-21 00:00:00', 'Asia/Manila'));
        $this->assertFalse(PublicFeedVisibility::event($event));
        $this->assertFalse(EventRegistration::canPractice($event));
    }

    public function test_extended_hosted_practice_stays_open_until_midnight_in_manila(): void
    {
        $this->app->instance('env', 'production');
        $event = [
            'status' => 'Ongoing',
            'registration_mode' => 'closed',
            'source_key' => EventRegistration::DEFENSE_SAMPLE_SOURCES[0],
            'event_end_date' => '2026-12-25',
        ];

        $this->travelTo(Carbon::parse('2026-12-25 23:59:59', 'Asia/Manila'));
        $this->assertTrue(EventRegistration::canPractice($event));
        $this->assertSame('2026-12-25', EventRegistration::registrationDeadline($event));
        $this->assertFalse(EventRegistration::canPractice(['event_end_date' => '2026-12-20'] + $event));

        $this->travelTo(Carbon::parse('2026-12-26 00:00:00', 'Asia/Manila'));
        $this->assertFalse(EventRegistration::canPractice($event));
        $this->assertFalse(PublicFeedVisibility::event($event));
    }

    public function test_open_arts_day_deadline_does_not_affect_other_internal_events(): void
    {
        $event = ['status' => 'Upcoming', 'registration_mode' => 'internal', 'event_date' => '2026-12-21', 'event_time' => '14:00:00'];
        $openArts = ['source_key' => 'artemis-open-arts-day-2026'] + $event;
        $this->travelTo(Carbon::parse('2026-12-20 23:59:59', 'Asia/Manila'));
        $this->assertNull(EventRegistration::closedReason($openArts));
        $this->travelTo(Carbon::parse('2026-12-21 00:00:00', 'Asia/Manila'));
        $this->assertNotNull(EventRegistration::closedReason($openArts));
        $this->assertNull(EventRegistration::closedReason($event));

        $rescheduled = ['event_date' => '2026-12-26'] + $openArts;
        $this->travelTo(Carbon::parse('2026-12-25 23:59:59', 'Asia/Manila'));
        $this->assertNull(EventRegistration::closedReason($rescheduled));

        $this->travelTo(Carbon::parse('2026-12-26 00:00:00', 'Asia/Manila'));
        $this->assertNotNull(EventRegistration::closedReason($rescheduled));
        $this->assertNull(EventRegistration::closedReason(['source_key' => 'unrelated'] + $rescheduled));
    }
}
