<?php

namespace App\Http\Controllers;

use App\Jobs\ReviewAuditionVideo;
use App\Services\AuditionIntelligenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpFoundation\Response;

/** The laptop uses an authenticated OCA session and the existing video queue. */
final class AuditionWorkerController extends Controller
{
    private const QUEUE = 'audition-video';

    public function session(): Response
    {
        $this->requireActiveAdmin();
        return response()->json(['csrf' => csrf_token()])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request): Response
    {
        $this->requireActiveAdmin();
        $code = $request->validate(['application' => ['required', 'string', 'max:64']])['application'];
        $row = $this->videos()->where('a.application_code', $code)->first();
        abort_unless($row, 404);
        $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
        $path = resolve_artemis_document_path($row->file_path);
        abort_unless($path, 404);
        $digest = hash_file('sha256', $path);
        abort_if(isset($existing['submittedSha256']) && $existing['submittedSha256'] !== $digest, 409);
        return $this->assign($request, $row, $existing, $digest, ['preview' => true]);
    }

    public function claim(Request $request): Response
    {
        $this->requireActiveAdmin();
        return DB::transaction(function () use ($request) {
            $job = Queue::connection(self::QUEUE)->pop();
            if (!$job) {
                return response()->noContent();
            }

            // Only decode our own server-side job, never a command supplied by a client.
            $payload = $job->payload();
            $command = $payload['data']['command'] ?? null;
            $review = is_string($command)
                ? unserialize($command, ['allowed_classes' => [ReviewAuditionVideo::class]])
                : null;
            if (!$review instanceof ReviewAuditionVideo || $review->previousFindingsDigest !== null || $review->stagedVideo !== null) {
                $job->release(300);
                return response()->noContent();
            }

            $row = $this->pending($review->applicationId, $review->videoRevision)->first();
            if (!$row) {
                // An older revision may still have a queue entry after a correction.
                $job->delete();
                return response()->noContent();
            }
            $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            $digest = $existing['submittedSha256'] ?? '';
            $path = resolve_artemis_document_path($row->file_path);
            if (!$path || !is_string($digest) || !hash_equals($digest, hash_file('sha256', $path))) {
                $review->failed(null);
                $job->delete();
                return response()->noContent();
            }

            return $this->assign($request, $row, $existing, $digest, [
                'id' => $job->getJobId(), 'attempt' => $job->attempts(),
            ]);
        });
    }

    private function assign(Request $request, object $row, array $existing, string $digest, array $reservation): Response
    {
        $lease = bin2hex(random_bytes(16));
        $request->session()->put('audition_worker', $reservation + [
            'lease' => $lease, 'application' => (int) $row->application_id,
            'revision' => (int) $row->audition_video_revision,
            'document' => $row->document_id, 'digest' => $digest,
        ]);
        return response()->json([
            'lease' => $lease, 'document' => $row->document_id, 'digest' => $digest,
            'discipline' => $existing['discipline'] ?? 'Dance',
            'criteria' => $existing['callCriteria'] ?? '',
            'start' => $existing['verifiedPerformanceStartSeconds'] ?? null,
            'preview' => !empty($reservation['preview']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function complete(Request $request): Response
    {
        $this->requireActiveAdmin();
        $data = $request->validate([
            'lease' => ['required', 'string', 'size:32'],
            'retry' => ['sometimes', 'boolean'],
            'findings' => ['required_unless:retry,true', 'array'],
            'findings.observations' => ['array', 'max:200'],
            'findings.observations.*' => ['array'],
            'findings.rubricScores' => ['nullable', 'array', 'max:5'],
            'findings.rubricScores.*' => ['numeric', 'between:0,20'],
            'findings.danceRhythm' => ['nullable', 'array'],
            'findings.audioEvidence' => ['nullable', 'array'],
            'findings.signals' => ['array'],
            'findings.routineChecks' => ['array'],
            'findings.strengths' => ['array'],
            'findings.improvements' => ['array'],
            'findings.summary' => ['nullable', 'string', 'max:4000'],
            'findings.limitations' => ['nullable', 'string', 'max:4000'],
            'findings.engine' => ['nullable', 'string'],
            'findings.modelVersion' => ['nullable', 'string', 'max:200'],
            'findings.samplingMode' => ['nullable', 'string', 'max:100'],
            'findings.frameCount' => ['nullable', 'integer', 'min:0'],
        ]);
        $lease = $request->session()->get('audition_worker');
        abort_unless($lease && hash_equals($lease['lease'], $data['lease']), 409);

        if (!empty($lease['preview'])) {
            $row = $this->videos()->where('a.application_id', $lease['application'])
                ->where('d.document_id', $lease['document'])->first();
            abort_unless($row && (int) $row->audition_video_revision === $lease['revision'] && isset($data['findings']), 409);
            $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            [$preview] = $this->reviewResult($existing, $data['findings'], (float) $row->video_duration_seconds);
            return $this->receipt($preview);
        }

        return DB::transaction(function () use ($lease, $data) {
            $job = DB::table('jobs')->where('queue', self::QUEUE)->where('id', $lease['id'])
                ->where('attempts', $lease['attempt'])->whereNotNull('reserved_at');
            if (!(clone $job)->lockForUpdate()->first()) {
                return response()->json(['status' => 'already handled']);
            }
            $pending = $this->pending($lease['application'], $lease['revision']);
            $row = $pending->lockForUpdate()->first();
            if (!$row || (int) $row->document_id !== (int) $lease['document']) {
                $job->delete();
                return response()->json(['status' => 'superseded']);
            }

            if (!empty($data['retry']) && $lease['attempt'] < 3) {
                $job->update(['reserved_at' => null, 'available_at' => time() + 90]);
                return response()->json(['status' => 'retry scheduled']);
            }

            $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            $path = resolve_artemis_document_path($row->file_path);
            if (!empty($data['retry']) || !$path || !hash_equals($lease['digest'], hash_file('sha256', $path))
                || ($existing['submittedSha256'] ?? null) !== $lease['digest']) {
                (new ReviewAuditionVideo($lease['application'], videoRevision: $lease['revision']))->failed(null);
                $job->delete();
                return response()->json(['status' => 'manual review']);
            }

            [$findings, $status] = $this->reviewResult($existing, $data['findings'], (float) $row->video_duration_seconds);
            DB::table('audition_intelligence_assessments')->where('assessment_id', $row->assessment_id)
                ->update(['video_status' => $status, 'video_findings' => json_encode($findings, JSON_THROW_ON_ERROR),
                    'updated_at' => now()]);
            $job->delete();
            return $this->receipt($findings);
        });
    }

    private function receipt(array $findings): Response
    {
        return response()->json([
            'status' => $findings['aiScoringStatus'], 'score' => $findings['aiScore'],
            'criteria' => $findings['rubricScores'],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function requireActiveAdmin(): void
    {
        abort_unless(DB::table('users')->where('user_id', current_user()['user_id'])
            ->where('role', 'admin')->where('status', 'active')->exists(), 403);
    }

    private function pending(int $application, int $revision)
    {
        return $this->videos()->where('a.application_id', $application)->where('a.audition_video_revision', $revision)
            ->where('i.video_status', ReviewAuditionVideo::PENDING);
    }

    private function videos()
    {
        return DB::table('audition_intelligence_assessments as i')
            ->join('applications as a', 'a.application_id', '=', 'i.application_id')
            ->join('application_documents as d', 'd.document_id', '=', 'i.dance_video_document_id')
            ->whereColumn('d.application_id', 'a.application_id')
            ->whereNull('d.superseded_at')->whereNotNull('i.consent_at')
            ->select('a.application_id', 'a.audition_video_revision', 'i.assessment_id',
                'i.video_findings', 'i.video_duration_seconds', 'd.document_id', 'd.file_path');
    }

    private function reviewResult(array $existing, array $incoming, float $duration): array
    {
        // Preserve the submitted link, digest, discipline and verified start. The server
        // recomputes score coverage and the total from supported evidence only.
        $dance = ($existing['discipline'] ?? 'Dance') === 'Dance';
        abort_unless(array_key_exists('rubricScores', $incoming) && isset($incoming['observations'])
            && (!$dance || ($incoming['engine'] ?? null) === AuditionIntelligenceService::SAMPLED_DANCE_ENGINE), 422);
        $fields = [
            'signals', 'audioEvidence', 'danceRhythm', 'routineChecks', 'observations',
            'rubricScores', 'summary', 'strengths', 'improvements', 'confidence', 'engine',
            'modelVersion', 'frameCount', 'samplingMode', 'limitations',
        ];
        $findings = array_replace(Arr::except($existing, $fields), Arr::only($incoming, $fields));
        $findings['provider'] = $dance ? 'ollama' : null;
        unset($findings['aiScoringStatus']);
        $scores = $dance ? AuditionIntelligenceService::supportedRubricSuggestions($findings, $duration) : [];
        $complete = count($scores) === count(AuditionIntelligenceService::performanceRubric(false));
        $findings['rubricScores'] = $scores;
        $findings['aiScore'] = $complete ? round(array_sum($scores), 1) : null;
        $findings['aiScoringStatus'] = $complete ? 'Scored' : ($scores ? 'Partial' : 'Insufficient Evidence');
        $status = match ($findings['aiScoringStatus']) {
            'Scored' => 'AI Scored - Human Confirmation Required',
            'Partial' => 'Partial AI Suggestions - Trainer Evaluation Required',
            default => ReviewAuditionVideo::MANUAL_REVIEW,
        };
        return [$findings, $status];
    }
}
