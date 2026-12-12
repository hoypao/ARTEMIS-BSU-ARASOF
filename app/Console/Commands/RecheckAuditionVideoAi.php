<?php

namespace App\Console\Commands;

use App\Jobs\ReviewAuditionVideo;
use App\Services\AuditionIntelligenceService;
use App\Services\GeminiDanceVideoAnalyzer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class RecheckAuditionVideoAi extends Command
{
    protected $signature = 'artemis:recheck-audition-ai {application* : Application codes for open auditions}
        {--gemini : Run these rechecks synchronously with Gemini only}';

    protected $description = 'Recheck the advisory AI assessment for the current audition video';

    public function handle(AuditionIntelligenceService $intelligence, GeminiDanceVideoAnalyzer $gemini): int
    {
        if (!$this->option('gemini')) {
            return $this->recheck($intelligence, false);
        }

        $provider = 'artemis.audition_intelligence.video_ai_provider';
        $fallback = 'artemis.audition_intelligence.video_ai_local_fallback';
        $original = [$provider => config($provider), $fallback => config($fallback)];
        config([$provider => 'gemini', $fallback => false]);
        try {
            if (!$gemini->configured()) {
                $this->error('Gemini is unavailable. Set GEMINI_API_KEY, enable audition video AI, and check the Gemini model setting.');

                return self::FAILURE;
            }

            return $this->recheck($intelligence, true);
        } finally {
            config($original);
        }
    }

    private function recheck(AuditionIntelligenceService $intelligence, bool $geminiOnly): int
    {
        $processed = 0;
        foreach (array_unique($this->argument('application')) as $code) {
            $record = DB::table('applications as a')
                ->join('audition_intelligence_assessments as i', 'i.application_id', '=', 'a.application_id')
                ->join('application_documents as d', 'd.document_id', '=', 'i.dance_video_document_id')
                ->whereColumn('d.application_id', 'a.application_id')
                ->where('a.application_code', $code)
                ->where('a.current_stage', '<=', 3)
                ->whereIn('a.status', ['Pending', 'Under Review', 'Evaluation'])
                ->whereNotNull('i.consent_at')
                ->where('i.video_status', '<>', ReviewAuditionVideo::PENDING)
                ->whereNull('d.superseded_at')
                ->first(['a.application_id', 'a.audition_video_revision', 'i.video_findings', 'd.file_path']);
            if ($record === null || $record->video_findings === null || resolve_artemis_document_path($record->file_path) === null) {
                $this->warn("{$code}: no eligible current video for recheck.");
                continue;
            }

            $job = new ReviewAuditionVideo(
                (int) $record->application_id,
                videoRevision: (int) $record->audition_video_revision,
                previousFindingsDigest: hash('sha256', $record->video_findings)
            );
            if (!$geminiOnly) {
                Queue::connection('audition-video')->push($job);
                $this->info("{$code}: AI recheck queued.");
                $processed++;
                continue;
            }

            $this->info("{$code}: reviewing the submitted video with Gemini.");
            $job->handle($intelligence);
            $updated = DB::table('audition_intelligence_assessments')
                ->where('application_id', $record->application_id)
                ->value('video_findings');
            $findings = json_decode($updated ?? '', true) ?: [];
            if ($updated === $record->video_findings || ($findings['provider'] ?? null) !== 'gemini') {
                $this->warn("{$code}: no new Gemini rubric was saved. Check the clip evidence and Gemini API access.");
                continue;
            }

            $this->info("{$code}: Gemini advisory rubric saved.");
            $processed++;
        }

        return $processed > 0 ? self::SUCCESS : self::FAILURE;
    }
}
