<?php

namespace Tests\Feature;

use App\Support\PolicyEventSamples;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PolicyEventSamplesTest extends TestCase
{
    use DatabaseTransactions;

    private function legacyEvent(): object
    {
        $event = DB::table('events')->orderBy('event_id')->first();
        $this->assertNotNull($event);
        DB::table('events')->where('event_id', $event->event_id)->update([
            'title' => 'BANTOG: Cultural Excellence Awards Night',
            'description' => 'Original sample description.',
        ]);
        return DB::table('events')->where('event_id', $event->event_id)->first();
    }

    public function test_preview_does_not_change_data(): void
    {
        $event = $this->legacyEvent();
        $this->artisan('artemis:align-sample-events')->assertExitCode(0);
        $this->assertEquals($event, DB::table('events')->where('event_id', $event->event_id)->first());
    }

    public function test_alignment_preserves_workflow_fields_and_is_idempotent(): void
    {
        $event = $this->legacyEvent();
        $attendance = DB::table('event_attendance')->orderBy('attendance_id')->get()->toArray();
        // A local artifact is backed up in real runs; keep this test's writes isolated.
        File::shouldReceive('ensureDirectoryExists')->once();
        File::shouldReceive('put')->once()->withArgs(function ($path, $contents) use ($event) {
            $backup = json_decode($contents, true);
            $this->assertSame(DB::connection()->getDatabaseName(), $backup['database']);
            $this->assertStringContainsString('event-title-backups', $path);
            $row = collect($backup['events'])->firstWhere('event_id', $event->event_id);
            $this->assertSame($event->title, $row['title']);
            return true;
        })->andReturn(100);

        $this->artisan('artemis:align-sample-events', ['--apply' => true])->assertExitCode(0);
        $after = DB::table('events')->where('event_id', $event->event_id)->first();
        $sample = PolicyEventSamples::all()[$event->title];
        $this->assertSame($sample['title'], $after->title);
        $this->assertStringContainsString('Sample schedule', $after->description);
        foreach ((array) $event as $column => $value) {
            if (!in_array($column, ['title', 'description', 'updated_at'], true)) {
                $this->assertEquals($value, $after->$column, $column.' must not change.');
            }
        }
        $this->assertEquals($attendance, DB::table('event_attendance')->orderBy('attendance_id')->get()->toArray());
        $this->artisan('artemis:align-sample-events', ['--apply' => true])->assertExitCode(0);
        $this->assertEquals($after, DB::table('events')->where('event_id', $event->event_id)->first());
    }
}
