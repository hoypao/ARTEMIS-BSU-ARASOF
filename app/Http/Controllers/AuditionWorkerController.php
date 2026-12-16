<?php

namespace App\Http\Controllers;

use App\Jobs\ReviewAuditionVideo;
use App\Services\AuditionIntelligenceService;
use App\Services\AuditionScore;
use App\Services\PerformerIdentityCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Throwable;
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
        $options = $request->validate([
            'application' => ['required', 'string', 'max:64'],
            'performer_only' => ['sometimes', 'boolean'],
            'performer_recheck' => ['sometimes', 'boolean'],
            'performer_identity_ready' => ['sometimes', 'boolean'],
        ]);
        $code = $options['application'];
        $row = $this->videos()->where('a.application_code', $code)->first();
        abort_unless($row, 404);
        $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
        $path = resolve_artemis_document_path($row->file_path);
        abort_unless($path, 404);
        $digest = hash_file('sha256', $path);
        abort_if(isset($existing['submittedSha256']) && $existing['submittedSha256'] !== $digest, 409);
        if (!empty($options['performer_only'])) {
            $recheck = !empty($options['performer_recheck']);
            $photo = $this->approvedPerformerReference($row, $existing, $recheck);
            abort_unless($photo && ($existing['submittedSha256'] ?? null) === $digest, 409);
            $previous = $existing['performerIdentity'] ?? null;
            if ($recheck) {
                abort_unless($this->canRecheckPerformer($previous)
                    && ($existing['performerIdentityReference'] ?? null) === $photo['digest'], 409);
            } else {
                abort_if($previous !== null, 409, 'A performer identity result is already recorded.');
            }
            return $this->assign($request, $row, $existing, $digest, [
                'performer_only' => true, 'performer_reference' => $photo['digest'], 'expires' => time() + 300,
                'previous_performer_result' => $previous,
            ]);
        }
        return $this->assign($request, $row, $existing, $digest, [
            'preview' => true, 'expires' => time() + 1200,
        ]);
    }

    /** OCA can retry an unsuccessful run only against the same active submission. */
    public function retry(Request $request): Response
    {
        $this->requireActiveAdmin();
        $data = $request->validate([
            'application_id' => 'required|integer|min:1',
            'video_revision' => 'required|integer|min:1',
        ]);
        return DB::transaction(function () use ($data) {
            $row = $this->videos()->join('users as student', 'student.user_id', '=', 'a.user_id')
                ->whereNull('student.graduation_archived_at')
                ->where('a.application_id', $data['application_id'])
                ->where('a.audition_video_revision', $data['video_revision'])
                ->whereIn('a.status', ['Pending', 'Under Review', 'Evaluation'])->where('a.current_stage', '<=', 3)
                ->whereNotIn('i.video_status', [ReviewAuditionVideo::PENDING, AuditionScore::COMPLETE])
                ->lockForUpdate()->first();
            if (!$row) return response()->json(['message' => 'This video is no longer eligible for a retry. Refresh the record.'], 409);
            $f = json_decode($row->video_findings ?? '', true);
            $path = resolve_artemis_document_path($row->file_path);
            if (!is_array($f) || ($f['aiScoringStatus'] ?? '') === 'Scored'
                || !is_string($f['submittedSha256'] ?? null) || !$path || !is_readable($path)
                || !hash_equals($f['submittedSha256'], hash_file('sha256', $path))) {
                return response()->json(['message' => 'The original unscored file could not be verified. Check the submission or request a replacement.'], 422);
            }
            $f['aiScoringStatus'] = 'Pending';
            $f['processingError'] = null;
            DB::table('audition_intelligence_assessments')->where('assessment_id', $row->assessment_id)
                ->update(['video_status' => ReviewAuditionVideo::PENDING, 'system_recommendation' => ReviewAuditionVideo::PENDING,
                    'video_findings' => json_encode($f, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            Queue::connection(self::QUEUE)->push(new ReviewAuditionVideo((int) $row->application_id,
                videoRevision: (int) $row->audition_video_revision));
            return response()->json(['message' => 'Scoring queued. Refresh after the worker finishes.'], 202);
        });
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
                $review->recordFailure('The original video is missing or has changed. Check the submitted file before retrying.');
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
        $consentedPreview = ($existing['submittedSha256'] ?? null) === $digest
            && PerformerIdentityCheck::studentRequested($existing);
        $checkIdentity = $request->boolean('performer_identity_ready')
            && (empty($reservation['preview']) || $consentedPreview);
        $referenceDigest = $reservation['performer_reference']
            ?? ($checkIdentity ? ($this->identityReference($row, $existing)['digest'] ?? null) : null);
        $request->session()->put('audition_worker', $reservation + [
            'lease' => $lease, 'application' => (int) $row->application_id,
            'revision' => (int) $row->audition_video_revision,
            'document' => $row->document_id, 'digest' => $digest,
            'performer_reference' => $referenceDigest,
        ]);
        return response()->json([
            'lease' => $lease, 'document' => $row->document_id, 'digest' => $digest,
            'discipline' => $existing['discipline'] ?? 'Dance',
            'criteria' => $existing['callCriteria'] ?? '',
            'start' => $existing['verifiedPerformanceStartSeconds'] ?? null,
            'preview' => !empty($reservation['preview']),
            'performer_only' => !empty($reservation['performer_only']),
            'performer_recheck' => isset($reservation['previous_performer_result']),
            'performer_reference' => $referenceDigest,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function performerReference(Request $request, string $token): Response
    {
        $this->requireActiveAdmin();
        $lease = $request->session()->get('audition_worker');
        abort_unless(is_string($lease['lease'] ?? null) && hash_equals($lease['lease'], $token)
            && !empty($lease['performer_reference']), 404);
        $performerOnly = !empty($lease['performer_only']);
        $preview = !empty($lease['preview']);
        $existingSubmission = $performerOnly || $preview;
        abort_if($existingSubmission && ($lease['expires'] ?? 0) < time(), 404);
        $query = $existingSubmission ? $this->identityOnlyVideo($lease) : $this->pending($lease['application'], $lease['revision']);
        $row = $query->where('d.document_id', $lease['document'])->first();
        abort_unless($row, 404);
        $findings = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
        abort_if($preview && (!PerformerIdentityCheck::studentRequested($findings)
            || ($findings['submittedSha256'] ?? null) !== $lease['digest']), 404);
        $reference = $performerOnly
            ? $this->approvedPerformerReference($row, $findings, isset($lease['previous_performer_result']))
            : $this->identityReference($row, $findings);
        abort_unless($reference && hash_equals($lease['performer_reference'], $reference['digest']), 404);

        return response()->file($reference['path'], ['Cache-Control' => 'private, no-store']);
    }

    public function reviewPerformerReference(int $application): Response
    {
        $this->requireActiveAdmin();
        $row = $this->videos()->where('a.application_id', $application)->first();
        abort_unless($row, 404);
        $photo = $this->identityReference($row, json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR));
        abort_unless($photo, 404);

        return response()->file($photo['path'], ['Cache-Control' => 'private, no-store']);
    }

    /** Apply an authorized alternate photo and its local check to the existing video only. */
    public function replacePerformerReference(Request $request): Response
    {
        $this->requireActiveAdmin();
        $data = $request->validate([
            'lease' => ['required', 'string', 'size:32'],
            'consent_confirmed' => ['accepted'],
            'reference_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'reference_sha256' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'performer_identity' => ['required', 'array:status,reason,samples'],
            'performer_identity.status' => ['required', 'in:likely_match,possible_mismatch,unable'],
            'performer_identity.reason' => ['required', 'string', 'max:50'],
            'performer_identity.samples' => ['required', 'integer', 'between:0,13'],
        ]);
        $lease = $request->session()->get('audition_worker');
        abort_unless(!empty($lease['preview']) && ($lease['expires'] ?? 0) >= time()
            && hash_equals($lease['lease'], $data['lease']), 409);
        $photo = $request->file('reference_photo');
        $digest = $data['reference_sha256'];
        abort_unless(hash_equals($digest, (string) hash_file('sha256', $photo->getPathname())), 422);
        $result = PerformerIdentityCheck::normalize([
            ...$data['performer_identity'], 'samples' => (int) $data['performer_identity']['samples'],
        ]);
        abort_if(in_array($result['reason'], ['worker_unavailable', 'reference_changed'], true), 422);

        $disk = Storage::disk('local');
        $storedPath = null;
        try {
            DB::transaction(function () use ($lease, $photo, $digest, $result, $disk, &$storedPath) {
                $row = $this->identityOnlyVideo($lease)->where('d.document_id', $lease['document'])
                    ->where('a.current_stage', '<=', 3)
                    ->whereIn('a.status', ['Pending', 'Under Review', 'Evaluation'])
                    ->lockForUpdate()->first();
                abort_unless($row, 409);
                $revision = (int) $row->audition_video_revision;
                $approved = config('artemis.audition_intelligence.approved_performer_reference_replacements', []);
                $folder = PerformerIdentityCheck::referenceFolder($row->application_code, $revision);
                abort_unless($folder && ($approved[$row->application_code] ?? null) === $revision, 403);

                $findings = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
                $video = resolve_artemis_document_path($row->file_path);
                abort_unless(PerformerIdentityCheck::studentRequested($findings)
                    && ($findings['performerIdentityConsentVideo'] ?? null) === $lease['digest']
                    && empty($findings['performerIdentityReferencePath'])
                    && ($findings['performerIdentity']['status'] ?? null) === 'unable'
                    && ($findings['aiScoringStatus'] ?? null) !== 'Pending'
                    && $video && hash_equals($lease['digest'], (string) hash_file('sha256', $video)), 409);
                abort_if(hash_equals($findings['performerIdentityReference'], $digest), 422);

                $storedPath = $disk->putFile($folder, $photo, 'private');
                abort_unless(is_string($storedPath), 500);
                $findings['performerIdentityOriginalReference'] = $findings['performerIdentityReference'];
                $findings['performerIdentityReferencePath'] = $storedPath;
                $findings['performerIdentityReference'] = $digest;
                $findings['performerIdentity'] = $result;
                $findings['performerIdentityReviewedAt'] = now()->toIso8601String();
                $findings['performerIdentityReviewedBy'] = (int) current_user()['user_id'];
                abort_unless(PerformerIdentityCheck::consentedPhoto(
                    (int) $row->user_id, null, $findings, $row->application_code, $revision,
                ), 422);

                DB::table('audition_intelligence_assessments')->where('assessment_id', $row->assessment_id)
                    ->update(['video_findings' => json_encode($findings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            });
        } catch (Throwable $error) {
            if (is_string($storedPath)) $disk->delete($storedPath);
            throw $error;
        }

        $request->session()->forget('audition_worker');
        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    private function identityReference(object $row, array $findings): ?array
    {
        if (!is_string($findings['performerIdentityReference'] ?? null)
            || (!PerformerIdentityCheck::studentRequested($findings)
                && !PerformerIdentityCheck::approvedRecheck($row->application_code, (int) $row->audition_video_revision))) {
            return null;
        }
        $photo = DB::table('performer_profiles')->where('user_id', $row->user_id)->value('photo_path');
        return PerformerIdentityCheck::consentedPhoto((int) $row->user_id, $photo, $findings,
            $row->application_code, (int) $row->audition_video_revision);
    }

    private function approvedPerformerReference(object $row, array $findings, bool $recheck): ?array
    {
        if ($recheck && PerformerIdentityCheck::studentRequested($findings)
            && (int) $row->current_stage <= 3
            && in_array($row->application_status, ['Pending', 'Under Review', 'Evaluation'], true)
            && ($findings['aiScoringStatus'] ?? null) !== 'Pending') {
            return $this->identityReference($row, $findings);
        }

        if (!PerformerIdentityCheck::approvedRecheck($row->application_code, (int) $row->audition_video_revision)
            || (int) $row->current_stage !== 3 || $row->application_status !== 'Evaluation'
            || ($findings['discipline'] ?? '') !== 'Dance') {
            return null;
        }
        $path = DB::table('performer_profiles')->where('user_id', $row->user_id)->value('photo_path');
        return PerformerIdentityCheck::referencePhoto((int) $row->user_id, $path);
    }

    private function identityOnlyVideo(array $lease)
    {
        return $this->videos()->join('users as applicant', 'applicant.user_id', '=', 'a.user_id')
            ->whereNull('applicant.graduation_archived_at')
            ->where('a.application_id', $lease['application'])
            ->where('a.audition_video_revision', $lease['revision']);
    }

    private function canRecheckPerformer(mixed $previous): bool
    {
        $result = PerformerIdentityCheck::normalize($previous);
        return ($result['reason'] === 'insufficient_frames' && $result['samples'] < 5)
            || (is_array($previous) && ($previous['reason'] ?? null) === 'worker_unavailable'
                && $previous === $result);
    }

    private function completePerformerCheck(Request $request, array $lease): Response
    {
        $data = $request->validate([
            'lease' => ['required', 'string', 'size:32'],
            'performer_identity' => ['required', 'array:status,reason,samples'],
            'performer_identity.status' => ['required', 'in:likely_match,possible_mismatch,unable'],
            'performer_identity.reason' => ['required', 'string', 'max:50'],
            'performer_identity.samples' => ['required', 'integer', 'between:0,13'],
        ]);
        abort_unless(hash_equals($lease['lease'], $data['lease']) && ($lease['expires'] ?? 0) >= time(), 409);

        $response = DB::transaction(function () use ($lease, $data) {
            $row = $this->identityOnlyVideo($lease)->where('d.document_id', $lease['document'])->lockForUpdate()->first();
            abort_unless($row, 409);
            $findings = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            $previous = $lease['previous_performer_result'] ?? null;
            abort_unless(($findings['performerIdentity'] ?? null) === $previous, 409, 'The performer result changed.');
            if ($previous !== null) {
                abort_unless($this->canRecheckPerformer($previous)
                    && ($findings['performerIdentityReference'] ?? null) === $lease['performer_reference'], 409);
            }
            $photo = $this->approvedPerformerReference($row, $findings, $previous !== null);
            $path = resolve_artemis_document_path($row->file_path);
            abort_unless($photo && hash_equals($lease['performer_reference'], $photo['digest'])
                && ($findings['submittedSha256'] ?? null) === $lease['digest']
                && $path && hash_equals($lease['digest'], (string) hash_file('sha256', $path)), 409);

            $result = PerformerIdentityCheck::normalize([
                ...$data['performer_identity'], 'samples' => (int) $data['performer_identity']['samples'],
            ]);
            abort_if($previous !== null && $result['status'] === 'unable'
                && ($result['reason'] !== 'mixed_evidence' || $result['samples'] <= $previous['samples']),
                422, 'The recheck did not add sufficient evidence.');
            $findings['performerIdentityReference'] = $photo['digest'];
            $findings['performerIdentity'] = $result;
            $findings['performerIdentityReviewedAt'] = now()->toIso8601String();
            $findings['performerIdentityReviewedBy'] = (int) current_user()['user_id'];
            DB::table('audition_intelligence_assessments')->where('assessment_id', $row->assessment_id)
                ->update(['video_findings' => json_encode($findings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);

            return response()->json($findings['performerIdentity'])->header('Cache-Control', 'private, no-store');
        });
        $request->session()->forget('audition_worker');
        return $response;
    }

    public function complete(Request $request): Response
    {
        $this->requireActiveAdmin();
        $lease = $request->session()->get('audition_worker');
        if (!empty($lease['performer_only'])) {
            return $this->completePerformerCheck($request, $lease);
        }
        $data = $request->validate([
            'lease' => ['required', 'string', 'size:32'],
            'retry' => ['sometimes', 'boolean'],
            'reason' => ['sometimes', 'in:unreadable,unavailable,download'],
            'findings' => ['required_unless:retry,true', 'array'],
            'findings.observations' => ['array', 'max:200'],
            'findings.observations.*' => ['array'],
            'findings.observations.*.timestampSeconds' => ['required', 'numeric', 'min:0'],
            'findings.observations.*.criterion' => ['required', 'string', 'max:60'],
            'findings.observations.*.evidence' => ['required', 'string', 'max:2000'],
            'findings.audioEvidence' => ['nullable', 'array'],
            'findings.danceRhythm' => ['nullable', 'array'],
            'findings.rubricScores' => ['nullable', 'array', 'max:5'],
            'findings.rubricScores.*' => ['numeric', 'between:0,20'],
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
            'performer_identity' => ['sometimes', 'array:status,reason,samples'],
        ]);
        abort_unless($lease && hash_equals($lease['lease'], $data['lease']), 409);

        if (!empty($lease['preview'])) {
            $row = $this->videos()->where('a.application_id', $lease['application'])
                ->where('d.document_id', $lease['document'])->first();
            abort_unless($row && (int) $row->audition_video_revision === $lease['revision'] && isset($data['findings']), 409);
            $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            $identity = null;
            if (!empty($lease['performer_reference'])) {
                abort_unless(($lease['expires'] ?? 0) >= time()
                    && ($existing['submittedSha256'] ?? null) === $lease['digest']
                    && PerformerIdentityCheck::studentRequested($existing), 409);
                $reference = $this->identityReference($row, $existing);
                abort_unless($reference && hash_equals($lease['performer_reference'], $reference['digest']), 409);
                $identity = PerformerIdentityCheck::normalize($data['performer_identity'] ?? null);
            }
            [$preview] = $this->reviewResult($existing, $data['findings'], (float) $row->video_duration_seconds);
            $request->session()->forget('audition_worker');
            return $this->receipt($preview, $identity);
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

            if (!empty($data['retry']) && ($data['reason'] ?? '') !== 'unreadable' && $lease['attempt'] < 3) {
                $job->update(['reserved_at' => null, 'available_at' => time() + 90]);
                return response()->json(['status' => 'retry scheduled']);
            }

            $existing = json_decode($row->video_findings, true, flags: JSON_THROW_ON_ERROR);
            $path = resolve_artemis_document_path($row->file_path);
            if (!empty($data['retry']) || !$path || !hash_equals($lease['digest'], hash_file('sha256', $path))
                || ($existing['submittedSha256'] ?? null) !== $lease['digest']) {
                $message = match ($data['reason'] ?? '') {
                    'unreadable' => 'The video could not be decoded. Request a playable MP4 or MOV replacement.',
                    'unavailable' => 'The worker could not score this video. Check FFmpeg and the local model, then retry.',
                    default => 'Could not verify or download the submitted video. Check the original file and retry.',
                };
                (new ReviewAuditionVideo($lease['application'], videoRevision: $lease['revision']))->recordFailure($message);
                $job->delete();
                return response()->json(['status' => 'processing error']);
            }

            [$findings, $status] = $this->reviewResult($existing, $data['findings'], (float) $row->video_duration_seconds);
            if (!empty($lease['performer_reference']) && PerformerIdentityCheck::studentRequested($existing)) {
                $reference = $this->identityReference($row, $existing);
                $findings['performerIdentity'] = $reference && hash_equals($lease['performer_reference'], $reference['digest'])
                    ? PerformerIdentityCheck::normalize($data['performer_identity'] ?? null)
                    : PerformerIdentityCheck::unable('reference_changed');
            }
            $findings['videoDocumentId'] = (int) $row->document_id;
            $findings['videoRevision'] = (int) $row->audition_video_revision;
            DB::table('audition_intelligence_assessments')->where('assessment_id', $row->assessment_id)
                ->update(['video_status' => $status, 'system_recommendation' => $status, 'video_findings' => json_encode($findings, JSON_THROW_ON_ERROR),
                    'updated_at' => now()]);
            $job->delete();
            return $this->receipt($findings);
        });
    }

    private function receipt(array $findings, ?array $identity = null): Response
    {
        $receipt = [
            'status' => $findings['aiScoringStatus'], 'score' => $findings['aiScore'],
            'criteria' => $findings['rubricScores'],
        ];
        if ($identity !== null) $receipt['performer_identity'] = $identity;
        return response()->json($receipt)->header('Cache-Control', 'private, no-store');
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
            ->where('a.status', '<>', 'Archived')
            ->whereColumn('d.application_id', 'a.application_id')
            ->whereNull('d.superseded_at')->whereNotNull('i.consent_at')
            ->select('a.application_id', 'a.application_code', 'a.user_id', 'a.current_stage',
                'a.status as application_status', 'a.audition_video_revision', 'i.assessment_id',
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
        if (!$dance) {
            $findings['aiScoringStatus'] = 'Unavailable';
            $findings['processingError'] = 'The local vision worker does not support this discipline.';
            $findings['rubricScores'] = [];
            $findings['aiScore'] = null;
        } else {
            $findings = AuditionScore::finishWorkerReview($findings, $duration);
        }
        return [$findings, AuditionScore::label($findings)];
    }
}
