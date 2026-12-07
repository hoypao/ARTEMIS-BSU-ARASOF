<?php

namespace App\Jobs;

use App\Services\AuditionIntelligenceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReviewAuditionVideo implements ShouldQueue
{
    public const PENDING = 'AI Review Pending';
    public const MANUAL_REVIEW = 'Video Verified - Human Evaluation Required';

    public int $tries = 2;
    public int $timeout = 3300;
    public int $backoff = 30;
    public int $videoRevision = 1;

    public function __construct(public int $applicationId, public ?string $stagedVideo = null, int $videoRevision = 1)
    {
        $this->videoRevision = $videoRevision;
    }

    public function handle(AuditionIntelligenceService $intelligence): void
    {
        $assessment = $this->pendingAssessment()->first();
        if (!$assessment) {
            $this->deleteStagedVideo();
            return;
        }

        $existing = json_decode($assessment->video_findings ?? '', true) ?: [];
        $path = $this->sourcePath($assessment->dance_video_document_id);
        if ($path === null || !is_readable($path)) {
            $this->useManualReview($existing, 'The video copy for AI review is unavailable. Open the submitted video to review it.');
            return;
        }

        $result = $intelligence->inspectDanceVideo($path, true, $existing['discipline'] ?? 'Dance', $existing['callCriteria'] ?? '');
        $this->saveReview($result['status'], array_replace($existing, $result['findings']));
    }

    public function failed(?Throwable $exception): void
    {
        $assessment = $this->pendingAssessment()->first();
        if (!$assessment) {
            $this->deleteStagedVideo();
            return;
        }

        $existing = json_decode($assessment->video_findings ?? '', true) ?: [];
        $this->useManualReview($existing, 'AI review could not be completed. Score the performance using the submitted video.');
    }

    private function pendingAssessment()
    {
        return DB::table('audition_intelligence_assessments')
            ->where('application_id', $this->applicationId)
            ->where('video_status', self::PENDING)
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('applications')
                    ->whereColumn('applications.application_id', 'audition_intelligence_assessments.application_id')
                    ->where('applications.audition_video_revision', $this->videoRevision);
            });
    }

    private function sourcePath(?int $documentId): ?string
    {
        if ($this->stagedVideo !== null) {
            return Storage::disk('local')->path($this->stagedVideo);
        }

        $path = DB::table('application_documents')->where('application_id', $this->applicationId)
            ->where('document_id', $documentId)->value('file_path');

        return $path === null ? null : resolve_artemis_document_path($path);
    }

    private function useManualReview(array $findings, string $message): void
    {
        $findings['aiScoringStatus'] = 'Unavailable';
        $findings['signals'][] = ['level' => 'unknown', 'message' => $message];
        $this->saveReview(self::MANUAL_REVIEW, $findings);
    }

    private function saveReview(string $status, array $findings): void
    {
        $this->pendingAssessment()->update([
            'video_status' => $status,
            'video_findings' => json_encode($findings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
        $this->deleteStagedVideo();
    }

    private function deleteStagedVideo(): void
    {
        if ($this->stagedVideo !== null && !Storage::disk('local')->delete($this->stagedVideo)) {
            throw new \RuntimeException('The temporary audition video could not be removed.');
        }
    }
}
