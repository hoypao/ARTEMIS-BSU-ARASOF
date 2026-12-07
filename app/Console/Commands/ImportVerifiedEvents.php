<?php

namespace App\Console\Commands;

use App\Support\VerifiedUniversityEvents;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportVerifiedEvents extends Command
{
    protected $signature='artemis:import-verified-events {--apply : Insert missing verified dated campus events} {--source= : Import only the event with this source key}';
    protected $description='Import sourced ARASOF-Nasugbu / Pablo Borbon events without creating applicants, RSVP, or attendance';

    public function handle(): int
    {
        $events=VerifiedUniversityEvents::all();
        if ($source = $this->option('source')) {
            $events = array_filter($events, fn ($event) => $event['source_key'] === $source);
            if (!$events) {
                $this->error('No verified campus event has that source key.');
                return self::FAILURE;
            }
        }
        $this->table(['Event','Start','End','Registration'],array_map(fn ($event)=>[$event['title'],$event['event_date'],$event['event_end_date'],ucfirst($event['registration_mode'] ?? 'closed')],$events));
        if (!$this->option('apply')) { $this->info('Preview only. Dates and registration rules come from the official sources.'); return self::SUCCESS; }
        $result=DB::transaction(function () use ($events):array {
            $inserted=0;
            $reclassified=0;
            foreach ($events as $event) {
                $event['source_note'].=' Source checked '.($event['source_checked_on'] ?? VerifiedUniversityEvents::VERIFIED_ON).'.';
                unset($event['source_checked_on']);
                $status=$event['event_end_date']<now()->toDateString()?'Completed':($event['event_date']<=now()->toDateString()?'Ongoing':'Upcoming');
                // A sourced event may have been imported before its end date.
                // Keep its operating status aligned with the published schedule
                // without altering registrations, attendance, or applications.
                $reclassified+=DB::table('events')
                    ->where('source_key', $event['source_key'])
                    ->where('status', '<>', $status)
                    ->update(['status'=>$status, 'updated_at'=>now()]);
                $inserted+=DB::table('events')->insertOrIgnore($event+[
                    'status'=>$status,'registration_mode'=>'closed','event_time'=>null,'expected_attendees'=>null,
                    'created_by'=>null,'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
            return compact('inserted','reclassified');
        });
        $this->info("Inserted {$result['inserted']} sourced events; reclassified {$result['reclassified']} status record(s). No applications, registrations, attendance, or benefits were created.");
        return self::SUCCESS;
    }
}
