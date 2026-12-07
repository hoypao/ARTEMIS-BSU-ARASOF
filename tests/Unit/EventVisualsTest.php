<?php

namespace Tests\Unit;

use App\Services\EventVisuals;
use Tests\TestCase;

class EventVisualsTest extends TestCase
{
    public function test_custom_event_photos_are_preserved(): void
    {
        $visual = EventVisuals::forEvent(['title' => 'Campus assembly', 'event_type' => 'Orientation', 'image_path' => '/uploads/events/custom.jpg']);
        $this->assertSame('/uploads/events/custom.jpg', $visual['image']);
        $this->assertSame('', $visual['credit']);
    }

    public function test_sample_event_uses_a_distinct_local_photo_with_clear_credit(): void
    {
        $event = ['title' => 'RPAG Orientation', 'event_type' => 'Orientation', 'image_path' => 'https://images.unsplash.com/old-stage', 'description' => 'Updated sample schedule: 2026-10-29.'];
        $visual = EventVisuals::forEvent($event);
        $this->assertStringEndsWith('/assets/images/events/art-talk.jpg', $visual['image']);
        $this->assertStringContainsString('Representative image', $visual['credit']);
        $this->assertStringContainsString('batstate-u.edu.ph', $visual['source']);
    }
}
