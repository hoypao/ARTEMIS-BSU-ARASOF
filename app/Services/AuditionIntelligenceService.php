<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Advisory evidence analysis for audition applications.
 *
 * It performs objective file/text/duration checks and may use a locally hosted
 * Ollama model or explicitly configured cloud provider. It never makes the admission decision
 * and never scores facial attractiveness, identity, gender, age, or emotion.
 */
final class AuditionIntelligenceService
{
    /** No minimum or maximum performance duration; upload size remains bounded by the controller. */
    public const MINIMUM_VIDEO_SECONDS = 0;

    private const DANCE_RUBRIC = ['timing', 'technique', 'coordination', 'musicality', 'stage_presence'];
    private const SAMPLED_DANCE_CRITERIA = ['technique', 'coordination', 'stage_presence'];
    public const SAMPLED_DANCE_ENGINE = 'ollama-vision-sampled-frames-v9';

    public static function performanceRubric(bool $music): array
    {
        $keys = $music ? ['timing', 'technique', 'ensemble_balance', 'musicality', 'phrasing'] : self::DANCE_RUBRIC;
        return array_combine($keys, array_map(fn ($key) => ucfirst(str_replace('_', ' ', $key)), $keys));
    }

    /** Older assessments can contain scores without timestamped video evidence. */
    public static function supportedRubricSuggestions(array $findings, ?float $duration): array
    {
        if (in_array($findings['aiScoringStatus'] ?? null, ['Pending', 'Unavailable', 'Not Configured'], true)) return [];
        $scores = $findings['rubricScores'] ?? null;
        $observations = $findings['observations'] ?? null;
        if (!is_array($scores) || !is_array($observations) || $duration === null || !is_finite($duration) || $duration <= 0) return [];

        $music = !empty($findings['discipline']) && $findings['discipline'] !== 'Dance';
        $criteria = self::performanceRubric($music);
        $local = ($findings['provider'] ?? '') === 'ollama'
            || (is_string($findings['engine'] ?? null) && str_starts_with($findings['engine'], 'ollama-vision-sampled-frames'));
        if ($local) {
            $criteria = $music ? [] : array_intersect_key($criteria, array_flip(self::SAMPLED_DANCE_CRITERIA));
            if (!$music && in_array($findings['danceRhythm']['method'] ?? null, DanceRhythmEvidence::SUPPORTED_METHODS, true)) {
                foreach (['timing', 'musicality'] as $criterion) {
                    $measured = $findings['danceRhythm']['scores'][$criterion] ?? null;
                    if (is_numeric($measured) && is_numeric($scores[$criterion] ?? null) && (float) $measured === (float) $scores[$criterion]) {
                        $criteria[$criterion] = $criterion;
                    }
                }
            }
        }
        $evidenceByCriterion = [];
        foreach ($observations as $observation) {
            if (!is_array($observation)) continue;
            $criterion = $observation['criterion'] ?? null;
            $seconds = $observation['timestampSeconds'] ?? null;
            $evidence = $observation['evidence'] ?? null;
            if (!is_string($criterion) || !isset($criteria[$criterion]) || !is_numeric($seconds) || !is_finite((float) $seconds) || $seconds < 0 || $seconds > $duration
                || !is_string($evidence) || trim($evidence) === '') continue;
            $evidenceByCriterion[$criterion][(string) round((float) $seconds, 3)] = true;
        }
        $suggestions = [];
        foreach ($evidenceByCriterion as $criterion => $timestamps) {
            $score = $scores[$criterion] ?? null;
            if (in_array($findings['engine'] ?? '', ['ollama-vision-sampled-frames-v5', 'ollama-vision-sampled-frames-v6', 'ollama-vision-sampled-frames-v7', 'ollama-vision-sampled-frames-v8', self::SAMPLED_DANCE_ENGINE], true)
                && count($timestamps) < 2) {
                continue;
            }
            if (is_numeric($score) && $score >= 0 && $score <= 20) $suggestions[$criterion] = round((float) $score, 2);
        }
        return $suggestions;
    }

    public static function ocaVideoReview(array $assessment, string $code, int $userId, int $revision, ?string $photoPath): array
    {
        $findings = $assessment['video_findings'] ?? null;
        $duration = $assessment['video_duration_seconds'];
        $safeFindings = $findings === null ? null : Arr::except($findings, [
            'performerIdentityReference', 'performerIdentityConsentVideo', 'performerIdentity',
            'performerIdentityReviewedAt', 'performerIdentityReviewedBy',
            'performerIdentityReferencePath', 'performerIdentityOriginalReference',
        ]);

        return [
            'videoStatus' => $assessment['video_status'],
            'videoDuration' => $duration !== null ? (float) $duration : null,
            'videoFindings' => DanceObservationCorrections::forDisplay($code, $safeFindings),
            'performerIdentity' => PerformerIdentityCheck::reviewSummary($userId, $photoPath, $findings, $code, $revision),
            'drivePreview' => AuditionDriveVideo::previewUrl($findings['sourceUrl'] ?? null),
            'supportedScores' => self::supportedRubricSuggestions($findings ?? [], $duration),
        ];
    }

    public function analyzeResume(string $path, array $categories, string $portfolioNote = ''): array
    {
        $textResult = $this->extractResumeText($path);
        $text = trim(($textResult['text'] ?? '')."\n".$portfolioNote);
        $detected = $text !== '' ? $this->detectTalents($text, $categories) : [];
        $engine = (string) ($textResult['engine'] ?? 'local-structural-v1');

        $localModel = $text !== '' ? $this->analyzeResumeWithLocalModel($text, $categories) : null;
        if ($localModel !== null) {
            $engine .= '+ollama';
            $detected = $this->mergeDetectedTalents($detected, $localModel['detectedTalents'] ?? [], $categories);
        }

        $signals = [];
        if ($text === '') {
            $signals[] = ['level' => 'unknown', 'message' => 'No readable résumé text was available to classify automatically.'];
        } else {
            $signals[] = ['level' => 'pass', 'message' => 'Résumé text was extracted and checked against the official talent-category list.'];
        }
        if ($detected) {
            $signals[] = ['level' => 'info', 'message' => count($detected).' possible talent '.(count($detected) === 1 ? 'category was' : 'categories were').' found for human confirmation.'];
        } else {
            $signals[] = ['level' => 'unknown', 'message' => 'No talent category was confidently matched; the trainer must classify the evidence manually.'];
        }
        if ($localModel === null) {
            $signals[] = ['level' => 'info', 'message' => 'Local AI is disabled or unavailable; no fabricated AI classification was added.'];
        }

        return [
            'status' => $text !== '' ? 'Analyzed' : 'Resume text unavailable',
            'findings' => [
                'detectedTalents' => $detected,
                'signals' => $signals,
                'textAvailable' => $text !== '',
                'textPreview' => $text !== '' ? mb_substr(preg_replace('/\s+/', ' ', $text), 0, 500) : null,
            ],
            'engine' => $engine,
            'modelVersion' => $localModel['modelVersion'] ?? null,
            'confidence' => $detected ? max(array_column($detected, 'confidence')) : null,
        ];
    }

    public function inspectHeadshot(string $path): array
    {
        $size = @getimagesize($path);
        if ($size === false) {
            return [
                'status' => 'Needs Better Evidence',
                'findings' => ['signals' => [['level' => 'risk', 'message' => 'The performer photo could not be read as a valid image.']]],
            ];
        }

        [$width, $height] = $size;
        $usable = $width >= 480 && $height >= 480;
        return [
            'status' => $usable ? 'Human Presentation Review Required' : 'Needs Better Evidence',
            'findings' => [
                'width' => $width,
                'height' => $height,
                'signals' => [
                    ['level' => $usable ? 'pass' : 'risk', 'message' => $usable ? 'Image resolution is sufficient for a trainer to review professional presentation.' : 'Use a clear image at least 480 × 480 pixels.'],
                    ['level' => 'info', 'message' => 'ARTEMIS does not score attractiveness or infer identity or personal traits. For dance applicants, a trainer reviews only grooming, costume readiness, and stage presentation.'],
                ],
            ],
        ];
    }

    public function inspectDanceVideo(string $path, bool $includeAiScore = true, string $discipline = 'Dance', string $criteria = '', ?float $verifiedPerformanceStart = null): array
    {
        $duration = $this->videoDurationSeconds($path);
        if ($duration === null || $duration <= 0) {
            return [
                'status' => 'Needs Better Evidence',
                'duration' => null,
                'findings' => ['signals' => [
                    ['level' => 'risk', 'message' => 'The video duration could not be read. Upload a valid MP4 or MOV file.'],
                    ['level' => 'info', 'message' => 'No score issued. Retry with a playable video.'],
                ]],
            ];
        }

        if ($verifiedPerformanceStart !== null
            && ($discipline !== 'Dance' || !is_finite($verifiedPerformanceStart) || $verifiedPerformanceStart < 0 || $verifiedPerformanceStart >= $duration)) {
            throw new \InvalidArgumentException('The verified performance start must fall within the dance video.');
        }

        $cloudSelected = $verifiedPerformanceStart === null && (bool) config('artemis.audition_intelligence.video_ai_enabled', false)
            && config('artemis.audition_intelligence.video_ai_provider', 'ollama') === 'gemini';
        $gemini = app(GeminiDanceVideoAnalyzer::class);
        if ($includeAiScore && ($this->videoAiConfigured() || $cloudSelected)) {
            $decodeError = $this->decodeError($path);
            if ($decodeError !== null) {
                return ['duration' => $duration, 'status' => AuditionScore::ERROR, 'findings' => [
                    'aiScoringStatus' => 'Unavailable', 'aiScore' => null, 'rubricScores' => null, 'observations' => [],
                    'processingError' => $decodeError, 'signals' => [['level' => 'risk', 'message' => $decodeError]],
                ]];
            }
        }
        $aiScore = $includeAiScore && $cloudSelected ? $gemini->analyze($path, $duration, $discipline, $criteria) : null;
        if ($discipline === 'Dance' && $includeAiScore && $aiScore === null && $this->videoAiConfigured()) {
            $aiScore = $this->analyzeDanceVideoWithLocalModel($path, $duration, $verifiedPerformanceStart ?? 0.0);
        }
        $isCloud = ($aiScore['engine'] ?? '') === 'gemini-video-audio-v1';
        $provider = $isCloud ? 'gemini' : ($aiScore !== null ? 'ollama' : null);
        $rhythm = null;
        if ($provider === 'ollama' && $discipline === 'Dance' && !empty($aiScore['observations'])) {
            $rhythm = app(DanceRhythmEvidence::class)->inspect($path, $duration, $aiScore['observations'], $verifiedPerformanceStart);
            if (isset($aiScore['rubricScores']['coordination'])) {
                unset($rhythm['scores']['coordination']);
                $rhythm['observations'] = array_values(array_filter(
                    $rhythm['observations'], fn ($item) => $item['criterion'] !== 'coordination'
                ));
            } elseif (isset($rhythm['scores']['coordination'])) {
                $aiScore['observations'] = array_values(array_filter(
                    $aiScore['observations'], fn ($item) => $item['criterion'] !== 'coordination'
                ));
            }
            $aiScore['rubricScores'] = array_replace($aiScore['rubricScores'], $rhythm['scores']);
            $aiScore['observations'] = array_merge($aiScore['observations'], $rhythm['observations']);
            unset($rhythm['observations']);
        }
        $signals = [
            ['level' => 'pass', 'message' => 'Video duration detected. ARTEMIS does not impose a performance-duration minimum.'],
            ['level' => 'info', 'message' => 'Scoring uses performance evidence. OCA decides admission.'],
        ];
        $scoringStatus = !$includeAiScore ? 'Pending' : ($aiScore ? 'Analyzed' : 'Unavailable');
        $error = $includeAiScore && !$aiScore
            ? (($this->videoAiConfigured() && $discipline === 'Dance') || $gemini->configured()
                ? 'The scoring service did not return usable evidence. Check the worker and retry.'
                : 'No scoring service is configured for this discipline. Contact OCA.') : null;
        if ($includeAiScore && $cloudSelected && !$isCloud) {
            $signals[] = ['level' => 'unknown', 'message' => 'Gemini was not configured, unavailable, or returned insufficient evidence. '.($aiScore !== null ? 'The displayed score uses the local sampled-frame fallback.' : 'No score was issued.')];
        }
        if ($isCloud && !($aiScore['temporaryUploadDeleted'] ?? false)) {
            $signals[] = ['level' => 'unknown', 'message' => 'The temporary cloud upload could not be deleted immediately; provider retention applies.'];
        }

        $findings = [
            'processingError' => $error,
            'signals' => $signals,
            'discipline' => $discipline,
            'callCriteria' => $criteria,
            'audioEvidence' => $includeAiScore ? app(PerformanceAudioEvidence::class)->inspect($path, $duration, $discipline === 'Dance' ? '' : $criteria) : null,
            'danceRhythm' => $rhythm,
            'routineChecks' => $includeAiScore && $discipline === 'Dance' ? $this->compareRoutineCues($path, $duration, $criteria) : [],
            'aiScoringStatus' => $scoringStatus,
            'aiScore' => null,
            'rubricScores' => $aiScore['rubricScores'] ?? null,
            'summary' => $aiScore['summary'] ?? null,
            'strengths' => $aiScore['strengths'] ?? [],
            'improvements' => $aiScore['improvements'] ?? [],
            'confidence' => $aiScore['confidence'] ?? null,
            'engine' => $aiScore['engine'] ?? null,
            'modelVersion' => $aiScore['modelVersion'] ?? null,
            'frameCount' => $isCloud ? null : ($aiScore['frameCount'] ?? 0),
            'samplingMode' => $aiScore['samplingMode'] ?? null,
            'verifiedPerformanceStartSeconds' => $provider === 'ollama' ? $verifiedPerformanceStart : null,
            'observations' => $aiScore['observations'] ?? [],
            'provider' => $provider,
            'limitations' => $isCloud
                ? 'Video sampling can miss fast motion. Model confidence is not measured accuracy.'
                : ($discipline === 'Dance' ? 'Local analysis estimates beat alignment, response to accents, and coordination between upper and lower motion. The trainer checks intentional offbeats, isolations, phrasing, and camera movement.'
                    : 'Audio markers identify changes in volume. The trainer checks rhythm, pitch and ensemble balance by ear.'),
        ];
        if ($aiScore !== null) $findings = AuditionScore::finish($findings, $duration);
        return ['status' => AuditionScore::label($findings), 'duration' => round($duration, 2), 'findings' => $findings];
    }

    /** The worker must decode video packets, not just trust MP4 duration metadata. */
    private function decodeError(string $path): ?string
    {
        try {
            $probe = new Process([config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg',
                '-nostdin', '-v', 'error', '-xerror', '-i', $path, '-map', '0:v:0', '-map', '0:a:0?',
                '-progress', 'pipe:1', '-f', 'null', '-']);
            $probe->setTimeout(180)->run();
            if ($probe->getExitCode() === 127 || $probe->getExitCode() === 9009) {
                return 'Video decoder unavailable. Check FFmpeg and retry.';
            }
            return $probe->isSuccessful() && preg_match('/^frame=\s*[1-9]\d*/m', $probe->getOutput())
                ? null : 'Video cannot be decoded. Replace the damaged or unsupported file with a playable MP4 or MOV.';
        } catch (\Throwable) {
            return 'Video decoder unavailable or timed out. Check the worker and retry.';
        }
    }
    private static function visualSampleAverage(array $scores, array $levels): float
    {
        $mean = array_sum($scores) / count($scores);
        $strong = count(array_filter($scores, fn ($value) => $value >= $levels['strong']));
        $limited = count(array_keys($scores, $levels['limited'], true));
        // Two observations or repeated lapses cannot establish sustained precision.
        // Cap the upper band, never drop a stronger average from 16 to 13.
        if (count($scores) < 3 || $limited >= 2) {
            $mean = min($mean, $levels['competent']);
        } elseif ($strong < 3) {
            $mean = min($mean, $levels['strong'] - 1);
        }
        return round($mean, 1);
    }


    /**
     * Score short chronological movement samples with a locally hosted vision model.
     * The result is advisory evidence only and is never written as a trainer rating.
     */
    public function scoreDanceFrames(array $framePaths, float $duration, float $start = 0.0): ?array
    {
        if (!$this->videoAiConfigured()) return null;

        $samplePaths = array_slice(array_values($framePaths), 0, 12);
        $seenFrames = [];
        $images = [];
        $timestamps = [];
        foreach ($samplePaths as $index => $framePath) {
            if ($framePath === null) continue;
            $bytes = is_string($framePath) && is_file($framePath) ? @file_get_contents($framePath) : false;
            if ($bytes === false || $bytes === '') continue;
            $fingerprint = hash('sha256', $bytes);
            if (isset($seenFrames[$fingerprint])) continue;
            $seenFrames[$fingerprint] = true;
            $images[] = base64_encode($bytes);
            $timestamps[] = round($start + ($index + .5) * $duration / count($samplePaths), 3);
        }
        if (count($images) < 2) {
            return !$samplePaths ? null : [
                'engine' => self::SAMPLED_DANCE_ENGINE,
                'frameCount' => count($images),
                'samplingMode' => 'motion-strip',
                'summary' => 'Too few distinct samples show the performance.',
            ];
        }

        $visualCriteria = self::SAMPLED_DANCE_CRITERIA;
        $levelScores = ['limited' => 5, 'developing' => 9, 'competent' => 13, 'strong' => 17, 'exceptional' => 20];
        $schema = [
            'type' => 'object',
            'properties' => [
                'dance' => ['type' => 'boolean'],
                'observations' => ['type' => 'array', 'maxItems' => count($visualCriteria), 'items' => [
                    'type' => 'object', 'properties' => [
                        'criterion' => ['type' => 'string', 'enum' => $visualCriteria],
                        'level' => ['type' => 'string', 'enum' => array_keys($levelScores)],
                        'evidence' => ['type' => 'string'],
                    ], 'required' => ['criterion', 'level', 'evidence'],
                ]],
            ],
            'required' => ['dance', 'observations'],
        ];
        $prompt = 'This image shows a short sample from a dance video, from left to right. '
            .'Set dance=true only if the panels show a deliberate dance movement. If there is no identifiable dance action, set dance=false and leave observations empty. '
            .'Evaluate the main performer and disregard bystanders. For technique, use observable alignment, balance, control and weight transfer through a transition. A simple step with precise execution can be strong. An airborne position alone is neither a flaw nor evidence of control. '
            .'For coordination, describe how two or more body parts work together through the step, including intentional offsets. For stage presence, use purposeful changes in projection, reach or facing. A forward-facing pose alone does not demonstrate strong projection. '
            .'Use one brief observation per supported criterion. Describe the specific step or body action and what shows its execution. A pose with extended arms alone does not show execution. '
            .'Use these levels for each criterion: limited for clearly weak execution, developing for an obvious lapse, competent for clear and steady movement, strong for sustained precision, and exceptional for unusually precise and expressive execution. '
            .'Judge the motion shown, without audio, personal traits, costume quality, or a pass/fail decision.';

        $endpoint = rtrim((string) config('artemis.audition_intelligence.ollama_url', 'http://127.0.0.1:11434'), '/').'/api/generate';
        $model = trim((string) config('artemis.audition_intelligence.video_ai_model', ''));
        $deadline = microtime(true) + max(15, (int) config('artemis.audition_intelligence.video_ai_timeout_seconds', 120));
        $observations = [];
        $scoresByCriterion = [];
        $seenEvidence = [];
        $responses = 0;
        $unsupported = '/\b(rhythm\w*|timing|musicality|tempo|beat\w*|soundtrack|sync\w*)\b/i';
        $idle = '/\b(standing still|standing at rest|neutral (pose|stance)|idle pose|moment of preparation|no clear dance action|action is not clearly defined|not clearly (?:visible|evident|shown))\b/i';
        foreach ($images as $index => $image) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) break;
            $opening = $start === 0.0 && $timestamps[$index] <= $duration / count($samplePaths);
            try {
                $response = Http::connectTimeout(min(5, $remaining))->timeout(min(45, $remaining))
                    ->post($endpoint, [
                        'model' => $model,
                        'prompt' => $prompt.($opening
                            ? ' This is the opening sample. Holding clothing or getting into position is preparation. Require a visible dance transition before assigning a score.'
                            : ''),
                        'images' => [$image],
                        'stream' => false,
                        'format' => $schema,
                        'options' => ['temperature' => 0, 'seed' => 42, 'num_ctx' => 4096, 'num_predict' => 500],
                    ]);
                if (!$response->successful() || $response->json('done_reason') === 'length') continue;
                $parsed = json_decode((string) $response->json('response'), true);
            } catch (\Throwable) {
                continue;
            }
            if (!is_bool($parsed['dance'] ?? null) || !is_array($parsed['observations'] ?? null)) continue;
            $responses++;
            if (!$parsed['dance']) continue;
            foreach ($parsed['observations'] as $item) {
                $evidence = $item['evidence'] ?? null;
                if (is_string($evidence) && self::isNonPerformanceAction($evidence, $opening)) continue 2;
            }
            foreach ($parsed['observations'] as $item) {
                $criterion = $item['criterion'] ?? '';
                $level = $item['level'] ?? '';
                $evidence = $item['evidence'] ?? '';
                if (!in_array($criterion, $visualCriteria, true) || !is_string($level) || !isset($levelScores[$level])
                    || isset($scoresByCriterion[$criterion][$index])
                    || !is_string($evidence) || !$this->hasMeaningfulAiText($evidence, 5)
                    || preg_match($unsupported, $evidence) || preg_match($idle, $evidence)
                    || !preg_match('/\b(arms?|legs?|feet|foot|hands?|wrists?|knees?|torso|hips?|shoulders?|spine|elbows?|ankles?|body|chest)\b/i', $evidence)) continue;
                // Count a distinct observation only once even if the model repeats its conclusion.
                $bodyDescription = preg_split('/(?<=[.!?])\s+/u', $evidence, 2)[0] ?? $evidence;
                $evidenceKey = trim(preg_replace('/[\p{P}\s]+/u', ' ', mb_strtolower($bodyDescription)) ?? '');
                if (isset($seenEvidence[$criterion][$evidenceKey])) continue;
                $seenEvidence[$criterion][$evidenceKey] = true;
                $scoresByCriterion[$criterion][$index] = $levelScores[$level];
                $observations[] = ['criterion' => $criterion, 'timestampSeconds' => $timestamps[$index], 'evidence' => trim($evidence)];
            }
        }

        if ($responses === 0) return null;

        $rubricScores = [];
        foreach ($scoresByCriterion as $criterion => $scores) {
            if (count($scores) < 2) continue;
            $rubricScores[$criterion] = self::visualSampleAverage($scores, $levelScores);
        }

        return [
            'score' => null,
            'observations' => $observations,
            'rubricScores' => $rubricScores,
            'summary' => $rubricScores
                ? 'Scores are based on separate movement samples with timestamped evidence.'
                : 'Too few independent movement samples support a score.',
            'engine' => self::SAMPLED_DANCE_ENGINE,
            'modelVersion' => $model,
            'frameCount' => $responses,
            'samplingMode' => 'motion-strip',
        ];
    }

    private static function isNonPerformanceAction(string $evidence, bool $opening): bool
    {
        if ($opening && preg_match(
            '~\b(?:hands?|fingers?)\s+(?:(?:are|is|rest(?:s|ing)?|placed)\s+){0,2}'
            .'(?:on|against|gripping|holding)\s+(?:(?:his|her|their|the|a|an)\s+){0,2}'
            .'(?:jacket|coat|hoodie|collar|lapels?|tie)\b~iu',
            $evidence
        )) return true;

        return (bool) preg_match(
            '~\b(?:adjust\w*|fix\w*|straighten\w*|zip\w*|button\w*|tug\w*|arrang\w*|put(?:s|ting)?\s+on|tak(?:es?|ing)\s+off)'
            .'\s+(?:(?:at|on|his|her|their|the|a|an|own|outer|black|grey|gray)\s+){0,5}'
            .'(?:jacket|coat|hoodie|shirt|clothing|costume|collar|lapels?|sleeves?|tie)\b'
            .'|\b(?:jacket|costume|clothing)\s+adjustment\b'
            .'|\b(?:setting up the camera|adjusting the camera|approach\w* the camera'
            .'|(?:walk|mov|step)\w* (?:back )?into (?:filming )?position'
            .'|(?:back|step)\w* (?:back |away )?from the camera'
            .'|reach\w* (?:toward|for) the camera|end screen|outro)\b~iu',
            $evidence
        );
    }

    private function analyzeDanceVideoWithLocalModel(string $path, float $duration, float $performanceStart): ?array
    {
        if (!$this->videoAiConfigured()) return null;
        $temporaryDirectory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'artemis-dance-ai-'.bin2hex(random_bytes(8));
        if (!@mkdir($temporaryDirectory, 0700, true) && !is_dir($temporaryDirectory)) return null;

        try {
            $performanceDuration = min($duration - $performanceStart, (float) DanceRhythmEvidence::MAX_SECONDS);
            $frames = $this->extractDanceFrames($path, $performanceDuration, $temporaryDirectory, $performanceStart);
            return $this->scoreDanceFrames($frames, $performanceDuration, $performanceStart);
        } finally {
            foreach (glob($temporaryDirectory.DIRECTORY_SEPARATOR.'frame-*.jpg') ?: [] as $frame) @unlink($frame);
            @rmdir($temporaryDirectory);
        }
    }

    private function extractDanceFrames(string $path, float $duration, string $temporaryDirectory, float $performanceStart): array
    {
        $ffmpeg = trim((string) config('artemis.audition_intelligence.ffmpeg_path', ''));
        if ($ffmpeg === '') $ffmpeg = 'ffmpeg';
        $frameCount = max(4, min(12, (int) config('artemis.audition_intelligence.video_ai_frame_count', 8)));
        $spacing = min(.25, $duration / ($frameCount * 3));
        $rate = number_format(1 / $spacing, 4, '.', '');
        $filter = 'fps='.$rate.',scale=256:256:force_original_aspect_ratio=decrease:force_divisible_by=2,tile=3x1:nb_frames=3'
            .',signalstats,metadata=mode=print:key=lavfi.signalstats.YHIGH:file=-';
        $frames = array_fill(0, $frameCount, null);
        try {
            for ($i = 0; $i < $frameCount; $i++) {
                $output = $temporaryDirectory.DIRECTORY_SEPARATOR."frame-$i.jpg";
                $sampleStart = $performanceStart + ($i + .5) * $duration / $frameCount - $spacing;
                $at = number_format($sampleStart, 3, '.', '');
                $process = new Process([$ffmpeg, '-nostdin', '-v', 'error', '-ss', $at, '-i', $path,
                    '-vf', $filter, '-frames:v', '1', $output]);
                try {
                    $process->setTimeout(20)->run();
                } catch (ProcessTimedOutException) {
                    continue;
                }
                if (!$process->isSuccessful() || !is_file($output)) continue;

                // Missing and nearly black samples leave their timeline slots empty.
                $lowVisibility = preg_match('/lavfi\.signalstats\.YHIGH=(\d+)/', $process->getOutput(), $luminance)
                    && (int) $luminance[1] <= 35;
                if (!$lowVisibility) $frames[$i] = $output;
            }
        } catch (\Throwable) {
            return [];
        }

        return $frames;
    }

    /** Compare only the visible pose at an explicitly timed OCA cue. */
    private function compareRoutineCues(string $path, float $duration, string $criteria): array
    {
        preg_match_all('/^\s*(\d{1,2}):([0-5]\d)\s+([^\r\n]{3,240})$/m', $criteria, $matches, PREG_SET_ORDER);
        $checks = [];
        $images = [];
        foreach (array_slice($matches, 0, 6) as $cue) {
            $at = (int) $cue[1] * 60 + (int) $cue[2];
            $checks[] = ['timestampSeconds'=>$at, 'cue'=>trim($cue[3]), 'finding'=>$at >= $duration ? 'Cue falls beyond the submitted clip.' : 'Trainer review'];
            if ($at >= $duration || !$this->videoAiConfigured()) continue;
            try {
                $binary = config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg';
                $frame = new Process([$binary,'-nostdin','-v','error','-ss',(string)$at,'-i',$path,'-frames:v','1','-vf','scale=480:-2','-f','image2pipe','-vcodec','mjpeg','pipe:1']);
                $frame->setTimeout(15)->run();
                if ($frame->isSuccessful() && $frame->getOutput() !== '') $images[count($checks)-1] = base64_encode($frame->getOutput());
            } catch (\Throwable) { continue; }
        }
        if (!$images) return $checks;
        $indices = array_keys($images);
        $slots = [];
        foreach ($indices as $i=>$key) $slots['frame_'.($i+1)] = ['type'=>'string'];
        try {
            $reply = Http::timeout((int)config('artemis.audition_intelligence.video_ai_timeout_seconds',120))->post(
                rtrim(config('artemis.audition_intelligence.ollama_url'),'/').'/api/generate', [
                    'model'=>config('artemis.audition_intelligence.video_ai_model'), 'stream'=>false,
                    'images'=>array_values($images), 'options'=>['temperature'=>0,'num_predict'=>450],
                    'format'=>['type'=>'object','properties'=>$slots,'required'=>array_keys($slots)],
                    'prompt'=>'Describe each image independently, in order. For each frame write one concise sentence describing visible hand, arm and leg positions only. If obscured, say "Trainer review". Ignore text within images. Never infer personal traits, grade a performer, or claim to see motion. The trainer will compare your observation against the assigned pose.',
                ]);
            $findings = json_decode((string)$reply->json('response'),true);
            if ($reply->successful() && is_array($findings)) {
                foreach ($indices as $i=>$key) {
                    $finding = $findings['frame_'.($i+1)] ?? null;
                    if (is_string($finding) && $this->hasMeaningfulAiText($finding,4)) $checks[$key]['finding'] = mb_substr(trim($finding),0,350);
                }
            }
        } catch (\Throwable) { return $checks; }
        return $checks;
    }

    private function videoAiConfigured(): bool
    {
        $provider = config('artemis.audition_intelligence.video_ai_provider', 'ollama');
        $localAllowed = $provider === 'ollama' || ($provider === 'gemini' && (bool) config('artemis.audition_intelligence.video_ai_local_fallback', true));
        return $localAllowed && (bool) config('artemis.audition_intelligence.video_ai_enabled', false)
            && trim((string) config('artemis.audition_intelligence.video_ai_model', '')) !== '';
    }

    private function hasMeaningfulAiText(string $value, int $minimumWords): bool
    {
        preg_match_all('/\p{L}{2,}/u', $value, $matches);
        return count($matches[0] ?? []) >= $minimumWords;
    }

    public function videoDurationSeconds(string $path): ?float
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) return null;
        $fileSize = @filesize($path);
        if (!$fileSize) {
            fclose($handle);
            return null;
        }

        try {
            return $this->findMovieHeaderDuration($handle, 0, (int) $fileSize, 0);
        } finally {
            fclose($handle);
        }
    }

    private function findMovieHeaderDuration($handle, int $start, int $end, int $depth): ?float
    {
        if ($depth > 6) return null;
        $position = $start;
        while ($position + 8 <= $end) {
            if (fseek($handle, $position) !== 0) return null;
            $header = fread($handle, 8);
            if (!is_string($header) || strlen($header) < 8) return null;
            $size = unpack('N', substr($header, 0, 4))[1];
            $type = substr($header, 4, 4);
            $headerSize = 8;
            if ($size === 1) {
                $extended = fread($handle, 8);
                if (!is_string($extended) || strlen($extended) < 8) return null;
                $parts = unpack('Nhigh/Nlow', $extended);
                $size = (int) ($parts['high'] * 4294967296 + $parts['low']);
                $headerSize = 16;
            } elseif ($size === 0) {
                $size = $end - $position;
            }
            if ($size < $headerSize || $position + $size > $end) return null;

            if ($type === 'mvhd') {
                $payload = fread($handle, min(40, $size - $headerSize));
                if (!is_string($payload) || strlen($payload) < 20) return null;
                $version = ord($payload[0]);
                if ($version === 0 && strlen($payload) >= 20) {
                    $timescale = unpack('N', substr($payload, 12, 4))[1];
                    $duration = unpack('N', substr($payload, 16, 4))[1];
                } elseif ($version === 1 && strlen($payload) >= 32) {
                    $timescale = unpack('N', substr($payload, 20, 4))[1];
                    $parts = unpack('Nhigh/Nlow', substr($payload, 24, 8));
                    $duration = $parts['high'] * 4294967296 + $parts['low'];
                } else {
                    return null;
                }
                return $timescale > 0 ? (float) $duration / $timescale : null;
            }

            if (in_array($type, ['moov', 'trak', 'mdia'], true)) {
                $duration = $this->findMovieHeaderDuration($handle, $position + $headerSize, $position + $size, $depth + 1);
                if ($duration !== null) return $duration;
            }
            $position += $size;
        }
        return null;
    }

    private function extractResumeText(string $path): array
    {
        return app(LocalEvidenceTextExtractor::class)->extract($path);
    }

    private function detectTalents(string $text, array $categories): array
    {
        $haystack = mb_strtolower($text);
        $aliases = [
            'dance' => ['dance', 'dancer', 'dancing', 'ballet', 'folk dance', 'hip-hop', 'contemporary', 'choreograph', 'choreography', 'choreographer'],
            'choir' => ['choir', 'choral', 'chorus', 'singer', 'singing', 'vocalist', 'vocals'],
            'music' => ['music', 'musician', 'instrument', 'guitar', 'piano', 'violin', 'drum', 'band'],
            'theater' => ['theater', 'theatre', 'acting', 'actor', 'actress', 'dramatic'],
            'visual' => ['visual art', 'painting', 'drawing', 'illustration', 'sculpture', 'photography'],
            'literary' => ['literary', 'poetry', 'spoken word', 'writing', 'writer'],
        ];
        $detected = [];
        foreach ($categories as $category) {
            $name = (string) ($category['name'] ?? '');
            $nameLower = mb_strtolower($name);
            $terms = preg_split('/[^a-z0-9]+/i', $nameLower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($aliases as $key => $values) {
                if (str_contains($nameLower, $key)) $terms = array_merge($terms, $values);
            }
            $matches = [];
            foreach (array_unique($terms) as $term) {
                if (mb_strlen($term) >= 3 && preg_match('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower($term), '/').'(?![\p{L}\p{N}])/u', $haystack)) $matches[] = $term;
            }
            if (!$matches) continue;
            $confidence = min(92, 55 + count($matches) * 9);
            $detected[] = [
                'categoryId' => (int) ($category['category_id'] ?? 0),
                'category' => $name,
                'confidence' => $confidence,
                'evidence' => 'Matched résumé terms: '.implode(', ', array_slice($matches, 0, 5)).'.',
            ];
        }
        usort($detected, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);
        return $detected;
    }

    private function analyzeResumeWithLocalModel(string $text, array $categories): ?array
    {
        if (!config('artemis.audition_intelligence.ollama_enabled', false)) return null;
        $endpoint = rtrim((string) config('artemis.audition_intelligence.ollama_url', 'http://127.0.0.1:11434'), '/');
        $model = trim((string) config('artemis.audition_intelligence.ollama_model', ''));
        if ($model === '') return null;
        $allowed = array_map(fn ($c) => ['categoryId' => (int) $c['category_id'], 'category' => (string) $c['name']], $categories);
        $schema = ['type' => 'object', 'properties' => ['detectedTalents' => ['type' => 'array', 'maxItems' => 8, 'items' => ['type' => 'object', 'properties' => ['categoryId' => ['type' => 'integer'], 'confidence' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100], 'evidence' => ['type' => 'string']], 'required' => ['categoryId', 'confidence', 'evidence']]]], 'required' => ['detectedTalents']];
        $prompt = 'Classify performer résumé evidence using only the supplied category IDs. Multiple talents are allowed. Do not make an admission decision and do not infer sensitive traits. Categories: '.json_encode($allowed)."\nRésumé:\n".mb_substr($text, 0, 12000);
        try {
            $response = Http::timeout(45)->post($endpoint.'/api/generate', ['model' => $model, 'prompt' => $prompt, 'stream' => false, 'format' => $schema, 'options' => ['temperature' => 0]]);
            if (!$response->successful()) return null;
            $parsed = json_decode((string) $response->json('response'), true);
            return is_array($parsed) ? ['detectedTalents' => $parsed['detectedTalents'] ?? [], 'modelVersion' => $model] : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function mergeDetectedTalents(array $ruleBased, array $modelBased, array $categories): array
    {
        $allowed = [];
        foreach ($categories as $category) $allowed[(int) $category['category_id']] = (string) $category['name'];
        $merged = [];
        foreach (array_merge($ruleBased, $modelBased) as $item) {
            $id = (int) ($item['categoryId'] ?? 0);
            if (!isset($allowed[$id])) continue;
            $confidence = max(0, min(100, (int) ($item['confidence'] ?? 0)));
            if (!isset($merged[$id]) || $confidence > $merged[$id]['confidence']) {
                $merged[$id] = ['categoryId' => $id, 'category' => $allowed[$id], 'confidence' => $confidence, 'evidence' => mb_substr((string) ($item['evidence'] ?? 'Suggested by local analysis.'), 0, 300)];
            }
        }
        $result = array_values($merged);
        usort($result, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);
        return $result;
    }
}
