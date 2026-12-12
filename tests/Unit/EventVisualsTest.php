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

    public function test_missing_event_uploads_have_local_covers(): void
    {
        $events = [
            'artemis-defense-vocal-practice-2026' => 'rpag-music-voice-training.webp',
            'strasuc-caf-closing-pb-2022' => 'strasuc-caf-2022.webp',
            'paskong-red-spartans-pb-2019' => 'paskong-red-spartans-2019.webp',
            'defense-preview-folk-dance-2026' => 'kapeng-barako-dance-batstateu-lipa.jpg',
            'defense-preview-stage-workshop-2026' => 'art-talk.jpg',
        ];

        foreach ($events as $key => $filename) {
            $visual = EventVisuals::forEvent(['source_key' => $key, 'image_path' => null]);
            $this->assertStringEndsWith('/assets/images/events/' . $filename, $visual['image']);
            $this->assertFileExists(public_path('assets/images/events/' . $filename));
            $this->assertNotEmpty($visual['credit']);
        }
    }
}
