<?php

namespace App\Jobs;

use App\Services\AuditionIntelligenceService;
use App\Services\AuditionScore;
use App\Services\PerformerIdentityCheck;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReviewAuditionVideo implements ShouldQueue
{
    public const PENDING = 'AI Review Pending';
    public const ERROR = AuditionScore::ERROR;

    public int $tries = 2;
    public int $timeout = 3300;
    public int $backoff = 30;
    public int $videoRevision = 1;
    public ?string $previousFindingsDigest = null;

    public function __construct(public int $applicationId, public ?string $stagedVideo = null, int $videoRevision = 1, ?string $previousFindingsDigest = null)
    {
        $this->videoRevision = $videoRevision;
        $this->previousFindingsDigest = $previousFindingsDigest;
    }

    public function handle(AuditionIntelligenceService $intelligence): void
    {
        $assessment = $this->reviewableAssessment()->first();
        if (!$assessment) {
            $this->deleteStagedVideo();
            return;
        }

        $existing = json_decode($assessment->video_findings ?? '', true) ?: [];
        $path = $this->sourcePath($assessment->dance_video_document_id);
        if ($path === null || !is_readable($path)) {
            $this->processingError($existing, 'Video unavailable. Restore the original file or request a replacement before retrying.');
            return;
        }
        $digest = hash_file('sha256', $path);
        $submittedDigest = $existing['submittedSha256'] ?? null;
        if ($digest === false || (is_string($submittedDigest) && !hash_equals($submittedDigest, $digest))) {
            $this->processingError($existing, 'The video changed after it was submitted. Verify the original evidence before scoring.');
            return;
        }
        $existing['submittedSha256'] = $digest;

        $result = $intelligence->inspectDanceVideo(
            $path, true, $existing['discipline'] ?? 'Dance', $existing['callCriteria'] ?? '',
            $existing['verifiedPerformanceStartSeconds'] ?? null
        );
        if ($digest !== hash_file('sha256', $path)) {
            $this->processingError($existing, 'The video changed during AI review. Verify the original evidence before scoring.');
            return;
        }
        if ($this->previousFindingsDigest !== null && (empty($result['findings']['rubricScores'])
            || (isset($existing['aiScore']) && !isset($result['findings']['aiScore'])))) {
            return;
        }
        if (empty($result['findings']['aiScoringStatus'])) {
            $this->processingError($existing, 'Unreadable video. Replace with a playable MP4 or MOV file.');
            return;
        }
        $findings = array_replace($existing, $result['findings']);
        if (PerformerIdentityCheck::enabled() && !empty($existing['performerIdentityReference'])
            && ($existing['discipline'] ?? '') === 'Dance') {
            $owner = DB::table('applications as a')->leftJoin('performer_profiles as p', 'p.user_id', '=', 'a.user_id')
                ->where('a.application_id', $this->applicationId)->first(['a.user_id', 'p.photo_path']);
            $photo = $owner ? PerformerIdentityCheck::consentedPhoto((int) $owner->user_id, $owner->photo_path, $existing) : null;
            $findings['performerIdentity'] = $photo
                ? app(PerformerIdentityCheck::class)->compare($path, $photo['path'], $existing['verifiedPerformanceStartSeconds'] ?? null)
                : PerformerIdentityCheck::unable('reference_changed');
            $currentPhoto = $owner ? PerformerIdentityCheck::consentedPhoto((int) $owner->user_id, $owner->photo_path, $existing) : null;
            if (!$currentPhoto) {
                $findings['performerIdentity'] = PerformerIdentityCheck::unable('reference_changed');
            }
            if (!is_readable($path) || hash_file('sha256', $path) !== $digest) {
                $this->processingError($existing, 'The video changed during AI review. Verify the original evidence before scoring.');
                return;
            }
        }
        $findings['videoDocumentId'] = (int) $assessment->dance_video_document_id;
        $findings['videoRevision'] = $this->videoRevision;
        $this->saveReview($result['status'], $findings);
    }

    public function failed(?Throwable $exception): void
    {
        $this->recordFailure('AI processing failed. Check the video and worker, then retry.');
    }

    public function recordFailure(string $message): void
    {
        $assessment = $this->reviewableAssessment()->first();
        if (!$assessment) {
            $this->deleteStagedVideo();
            return;
        }

        $existing = json_decode($assessment->video_findings ?? '', true) ?: [];
        $this->processingError($existing, $message);
    }

    private function reviewableAssessment()
    {
        $query = DB::table('audition_intelligence_assessments')
            ->where('application_id', $this->applicationId)
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('applications')
                    ->whereColumn('applications.application_id', 'audition_intelligence_assessments.application_id')
                    ->where('applications.status', '<>', 'Archived')
                    ->where('applications.audition_video_revision', $this->videoRevision);
                if ($this->previousFindingsDigest !== null) {
                    $query->where('applications.current_stage', '<=', 3)
                        ->whereIn('applications.status', ['Pending', 'Under Review', 'Evaluation']);
                }
            });
        if ($this->previousFindingsDigest === null) {
            return $query->whereNotNull('consent_at')->where('video_status', self::PENDING);
        }

        return $query->whereNotNull('consent_at')->where('video_status', '<>', self::PENDING)
            ->whereRaw('SHA2(video_findings, 256) = ?', [$this->previousFindingsDigest]);
    }

    private function sourcePath(?int $documentId): ?string
    {
        if ($this->stagedVideo !== null) {
            return Storage::disk('local')->path($this->stagedVideo);
        }

        $path = DB::table('application_documents')->where('application_id', $this->applicationId)
            ->where('document_id', $documentId)->whereNull('superseded_at')->value('file_path');

        if ($path === null) {
            return null;
        }

        return resolve_artemis_document_path($path);
    }

    private function processingError(array $findings, string $message): void
    {
        if ($this->previousFindingsDigest !== null) return;
        $findings['aiScoringStatus'] = 'Unavailable';
        $findings['processingError'] = $message;
        $findings['aiScore'] = null;
        $findings['rubricScores'] = null;
        $findings['observations'] = [];
        $findings['signals'][] = ['level' => 'unknown', 'message' => $message];
        $this->saveReview(self::ERROR, $findings);
    }

    private function saveReview(string $status, array $findings): void
    {
        $this->reviewableAssessment()->update([
            'video_status' => $status,
            'system_recommendation' => $status,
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
