<?php

namespace App\Console\Commands;

use App\Support\PolicyEventSamples;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AlignSampleEvents extends Command
{
    protected $signature = 'artemis:align-sample-events {--apply : Apply the previewed sample title and description changes}';

    protected $description = 'Align known legacy demo events with supplied Manual activity names; preserve IDs and workflow records';

    public function handle(): int
    {
        $samples = PolicyEventSamples::all();
        $events = DB::table('events')->whereIn('title', array_keys($samples))->orderBy('event_id')->get();
        $this->table(['ID', 'Current sample title', 'Document-grounded title'], $events->map(fn ($event) => [
            $event->event_id, $event->title, $samples[$event->title]['title'],
        ])->all());
        $this->warn('These are document-grounded demonstration activities, not an official dated event calendar. UAT/VALIDATION records are excluded.');

        if (!$this->option('apply') || $events->isEmpty()) {
            $this->info($events->isEmpty() ? 'No legacy sample titles remain. Nothing changed.' : 'Preview only. Use --apply to update these records.');
            return self::SUCCESS;
        }
        if (!app()->environment(['local', 'testing'])) {
            $this->error('This command only changes demonstration data in local/testing environments.');
            return self::FAILURE;
        }

        $backup = storage_path('app/private/event-title-backups/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json');
        DB::transaction(function () use ($samples, $backup): void {
            $locked = DB::table('events')->whereIn('title', array_keys($samples))->orderBy('event_id')->lockForUpdate()->get();
            File::ensureDirectoryExists(dirname($backup));
            $saved = File::put($backup, json_encode([
                'database' => DB::connection()->getDatabaseName(),
                'saved_at' => now()->toIso8601String(),
                'events' => $locked->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            if ($saved === false) {
                throw new \RuntimeException('Could not save the original event records; no titles were changed.');
            }
            foreach ($locked as $event) {
                $sample = $samples[$event->title];
                DB::table('events')->where('event_id', $event->event_id)->update([
                    'title' => $sample['title'],
                    'description' => PolicyEventSamples::description($sample),
                    'updated_at' => now(),
                ]);
            }
        });
        $this->info('Updated '.$events->count().' sample events. Dates, venues, types, flags, status, images, and linked records are unchanged.');
        $this->line('Original records saved to: '.$backup);
        return self::SUCCESS;
    }
}
