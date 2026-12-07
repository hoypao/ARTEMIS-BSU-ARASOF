<?php

namespace Tests\Feature;

use App\Services\EventStudentSupport;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventStudentSupportTest extends TestCase
{
    use \Illuminate\Foundation\Testing\DatabaseTransactions;
    public function test_public_event_details_explain_conditional_benefits_without_granting_them(): void
    {
        $eventId = DB::table('events')->value('event_id');
        DB::table('events')->where('event_id', $eventId)->update(['title' => 'Campus Arts Assembly', 'description' => 'Meet the campus performing arts groups.']);
        $before = DB::table('benefit_records')->count();
        $response = $this->get('/events');
        $response->assertOk()->assertSeeText('Why join?')
            ->assertSeeText('Benefits require verified participation, qualification and approval.')
            ->assertSeeText('Explore student benefits')
            ->assertSeeText('Stipend')->assertSeeText('PATHFit exemption')->assertSeeText('BANTOG recognition');
        preg_match('/var EVENTS = (.*);/', $response->getContent(), $matches);
        $events = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($events);
        foreach ($events as $event) {
            $this->assertCount(2, $event['studentSupport']);
            $this->assertStringContainsString('registration alone is not proof of participation', $event['studentSupport'][0]['text']);
        }
        $this->assertSame($before, DB::table('benefit_records')->count());
    }

    public function test_competition_support_requires_authorized_representation_and_faculty_coordination(): void
    {
        $support = EventStudentSupport::forEvent(['event_type' => 'Dance Competition']);
        $this->assertStringContainsString('Official student representatives', $support[1]['text']);
        $this->assertStringContainsString('approved OCA notice', $support[1]['text']);
        $this->assertStringContainsString('make-up work', $support[1]['text']);
        $orientation = EventStudentSupport::forEvent(['event_type' => 'Orientation']);
        $this->assertStringContainsString('authorized participants', $orientation[1]['text']);
        $this->assertArrayNotHasKey('eligible', $orientation[1]);
    }
    public function test_public_sample_summaries_omit_policy_references_without_changing_custom_descriptions(): void
    {
        foreach (\App\Support\PolicyEventSamples::all() as $sample) {
            $original = \App\Support\PolicyEventSamples::description($sample);
            $summary = EventStudentSupport::description($original);
            $this->assertStringNotContainsString('Article', $summary);
            $this->assertStringNotContainsString('basis:', $summary);
            $this->assertStringContainsString('Sample event: confirm the schedule with OCA.', $summary);
        }
        $custom = 'Bring your student ID and meet the organizers at 8 AM.';
        $this->assertSame($custom, EventStudentSupport::description($custom));
    }
}
