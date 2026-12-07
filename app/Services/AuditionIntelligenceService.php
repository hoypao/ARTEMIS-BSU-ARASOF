<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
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

    public static function performanceRubric(bool $music): array
    {
        $keys = $music ? ['timing', 'technique', 'ensemble_balance', 'musicality', 'phrasing'] : self::DANCE_RUBRIC;
        return array_combine($keys, array_map(fn ($key) => ucfirst(str_replace('_', ' ', $key)), $keys));
    }

    /** Older assessments can contain scores without timestamped video evidence. */
    public static function supportedRubricSuggestions(array $findings, ?float $duration): array
    {
        $scores = $findings['rubricScores'] ?? null;
        $observations = $findings['observations'] ?? null;
        if (!is_array($scores) || !is_array($observations) || $duration === null || $duration <= 0) return [];

        $suggestions = [];
        foreach ($observations as $observation) {
            $criterion = $observation['criterion'] ?? null;
            $seconds = $observation['timestampSeconds'] ?? null;
            $evidence = $observation['evidence'] ?? null;
            if (!is_string($criterion) || !is_numeric($seconds) || $seconds < 0 || $seconds > $duration
                || !is_string($evidence) || trim($evidence) === '') continue;
            $score = $scores[$criterion] ?? null;
            if (is_numeric($score) && $score >= 0 && $score <= 20) {
                $suggestions[$criterion] = round((float) $score, 2);
            }
        }
        $music = !empty($findings['discipline']) && $findings['discipline'] !== 'Dance';
        return array_intersect_key($suggestions, self::performanceRubric($music));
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
            'status' => $text !== '' ? 'Analyzed - Human Confirmation Required' : 'Needs Human Review',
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

    public function inspectDanceVideo(string $path, bool $includeAiScore = true, string $discipline = 'Dance', string $criteria = ''): array
    {
        $duration = $this->videoDurationSeconds($path);
        if ($duration === null || $duration <= 0) {
            return [
                'status' => 'Needs Better Evidence',
                'duration' => null,
                'findings' => ['signals' => [
                    ['level' => 'risk', 'message' => 'The video duration could not be read. Upload a valid MP4 or MOV file.'],
                    ['level' => 'info', 'message' => 'Movement quality still requires trainer evaluation; no automated pass/fail was issued.'],
                ]],
            ];
        }

        $cloudSelected = (bool) config('artemis.audition_intelligence.video_ai_enabled', false)
            && config('artemis.audition_intelligence.video_ai_provider', 'ollama') === 'gemini';
        $gemini = app(GeminiDanceVideoAnalyzer::class);
        $aiScore = $includeAiScore && $cloudSelected ? $gemini->analyze($path, $duration, $discipline, $criteria) : null;
        if ($discipline === 'Dance' && $includeAiScore && $aiScore === null && $this->videoAiConfigured()) {
            $aiScore = $this->analyzeDanceVideoWithLocalModel($path, $duration);
        }
        $isCloud = ($aiScore['engine'] ?? '') === 'gemini-video-audio-v1';
        $aiConfigured = ($discipline === 'Dance' && $this->videoAiConfigured()) || $gemini->configured();
        $signals = [
            ['level' => 'pass', 'message' => 'The uploaded performance video is readable. ARTEMIS does not impose a performance-duration minimum.'],
            ['level' => 'info', 'message' => 'The trainer must confirm the applicable performance criteria before OCA records a final decision.'],
        ];
        if ($includeAiScore && $aiScore !== null) {
            $signals[] = ['level' => 'info', 'message' => $isCloud
                ? 'Gemini analyzed video and audio and produced provisional scores with timestamped evidence for trainer review.'
                : 'The local reviewer assessed visible evidence. Listen to the soundtrack before rating timing and musicality.'];
        } elseif ($includeAiScore) {
            $signals[] = ['level' => 'unknown', 'message' => $aiConfigured
                ? 'AI scoring could not be completed. The video remains available for trainer evaluation.'
                : 'AI video scoring is not configured. No score was fabricated; the trainer evaluates the video directly.'];
        }

        if ($includeAiScore && $cloudSelected && !$isCloud) {
            $signals[] = ['level' => 'unknown', 'message' => 'Gemini was not configured, unavailable, or returned insufficient evidence. '.($aiScore !== null ? 'The displayed score uses the local sampled-frame fallback.' : 'Trainer review is required.')];
        }
        if ($isCloud && !($aiScore['temporaryUploadDeleted'] ?? false)) {
            $signals[] = ['level' => 'unknown', 'message' => 'The temporary cloud upload could not be deleted immediately; provider retention applies.'];
        }

        return [
            'status' => $aiScore !== null ? 'AI Scored - Human Confirmation Required' : 'Video Verified - Human Evaluation Required',
            'duration' => round($duration, 2),
            'findings' => [
                'signals' => $signals,
                'discipline' => $discipline,
                'callCriteria' => $criteria,
                'audioEvidence' => $includeAiScore ? app(PerformanceAudioEvidence::class)->inspect($path, $duration, $discipline === 'Dance' ? '' : $criteria) : null,
                'routineChecks' => $includeAiScore && $discipline === 'Dance' ? $this->compareRoutineCues($path, $duration, $criteria) : [],
                'aiScoringStatus' => $aiScore !== null ? 'Scored' : ($aiConfigured ? 'Unavailable' : 'Not Configured'),
                'aiScore' => $aiScore['score'] ?? null,
                'rubricScores' => $aiScore['rubricScores'] ?? null,
                'summary' => $aiScore['summary'] ?? null,
                'strengths' => $aiScore['strengths'] ?? [],
                'improvements' => $aiScore['improvements'] ?? [],
                'confidence' => $aiScore['confidence'] ?? null,
                'engine' => $aiScore['engine'] ?? null,
                'modelVersion' => $aiScore['modelVersion'] ?? null,
                'frameCount' => $isCloud ? null : ($aiScore['frameCount'] ?? 0),
                'observations' => $aiScore['observations'] ?? [],
                'provider' => $isCloud ? 'gemini' : ($aiScore !== null ? 'ollama' : null),
                'limitations' => $isCloud
                    ? 'Video/audio AI scores and timestamps require trainer confirmation. Fast motion may be missed by video sampling; confidence is not calibrated accuracy.'
                    : ($discipline === 'Dance' ? 'Still frames show selected poses. The trainer checks movement between samples and musical timing.'
                        : 'Audio markers identify changes in volume. The trainer checks rhythm, pitch and ensemble balance by ear.'),
            ],
        ];
    }

    /**
     * Score chronological video frames with a locally hosted vision model.
     * The result is advisory evidence only and is never written as a trainer rating.
     */
    public function scoreDanceFrames(array $framePaths, float $duration): ?array
    {
        if (!$this->videoAiConfigured()) return null;

        $images = [];
        foreach (array_slice($framePaths, 0, 12) as $framePath) {
            $bytes = is_string($framePath) && is_file($framePath) ? @file_get_contents($framePath) : false;
            if ($bytes === false || $bytes === '') return null;
            $images[] = base64_encode($bytes);
        }
        if (!$images) return null;

        $visualCriteria = ['technique', 'coordination', 'stage_presence'];
        $schema = [
            'type' => 'object',
            'properties' => [
                'summary' => ['type' => 'string', 'minLength' => 40, 'maxLength' => 500],
                'strengths' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string', 'minLength' => 10, 'maxLength' => 180]],
                'improvements' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string', 'minLength' => 10, 'maxLength' => 180]],
                'confidence' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'rubricScores' => [
                    'type' => 'object',
                    'properties' => array_fill_keys($visualCriteria, ['type' => ['number','null'], 'minimum' => 0, 'maximum' => 20]),
                    'required' => $visualCriteria,
                ],
                'observations' => ['type' => 'array', 'maxItems' => count($images), 'items' => [
                    'type' => 'object', 'properties' => [
                        'frame' => ['type' => 'integer', 'minimum' => 1, 'maximum' => count($images)],
                        'criterion' => ['type' => 'string', 'enum' => $visualCriteria],
                        'evidence' => ['type' => 'string'],
                    ], 'required' => ['frame','criterion','evidence'],
                ]],
            ],
            'required' => ['observations', 'summary', 'strengths', 'improvements', 'confidence', 'rubricScores'],
        ];
        $prompt = 'Review these chronological sampled frames from a dance audition video lasting '.round($duration, 2).' seconds. '
            .'Score only visible technique, coordination and stage_presence (0-20 each). Use null for insufficient evidence. For every scored criterion give the image number (first image is 1) and describe exactly where the arms, hands, feet or torso are in that picture. '
            .'Reserve 20 for exceptional evidence and use varied scores when the observed qualities differ. '
            .'Express confidence as a whole-number percentage from 0 to 100. '
            .'Judge only observable movement execution, control, consistency, use of space, and performance presentation. '
            .'Do not identify the performer or infer age, gender, health, disability, ethnicity, attractiveness, personality, or emotion. '
            .'The frames have no audio or reference choreography. Avoid claims about timing, rhythm, beat alignment, transitions or matching a routine. '
            .'Write exactly one concise descriptive English sentence for the summary and 1-3 short meaningful English phrases for strengths and improvements. Never repeat sentences, return blank text, or use bare numbers as feedback. '
            .'Do not issue Pass/Fail, admission, eligibility, or final-grade decisions. A human trainer must confirm every score.';

        try {
            $response = Http::timeout(max(15, (int) config('artemis.audition_intelligence.video_ai_timeout_seconds', 120)))
                ->post(rtrim((string) config('artemis.audition_intelligence.ollama_url', 'http://127.0.0.1:11434'), '/').'/api/generate', [
                    'model' => trim((string) config('artemis.audition_intelligence.video_ai_model', '')),
                    'prompt' => $prompt,
                    'images' => $images,
                    'stream' => false,
                    'format' => $schema,
                    'options' => ['temperature' => 0, 'num_ctx' => 8192, 'num_predict' => 600],
                ]);
            if (!$response->successful()) return null;
            $parsed = json_decode((string) $response->json('response'), true);
            if (!is_array($parsed) || !is_array($parsed['rubricScores'] ?? null)) return null;

            $rubricScores = [];
            $observations = [];
            $unsupported = '/\b(rhythm\w*|timing|musicality|tempo|beat\w*|soundtrack|sync\w*|transitions?)\b/i';
            foreach (($parsed['observations'] ?? []) as $item) {
                $index = $item['frame'] ?? null;
                $criterion = $item['criterion'] ?? '';
                $evidence = $item['evidence'] ?? '';
                if (!is_int($index) || $index < 1 || $index > count($images) || !in_array($criterion, $visualCriteria, true)
                    || !is_string($evidence) || !$this->hasMeaningfulAiText($evidence, 3)
                    || preg_match($unsupported, $evidence)) continue;
                $observations[] = ['criterion' => $criterion, 'timestampSeconds' => round(($index - .5) * $duration / count($images), 3), 'evidence' => trim($evidence)];
                $value = $parsed['rubricScores'][$criterion] ?? null;
                if (is_numeric($value) && $value >= 0 && $value <= 20) $rubricScores[$criterion] = round((float) $value, 1);
            }
            if (!$rubricScores) return null;

            $summary = $this->normalizeAiSummary((string) ($parsed['summary'] ?? ''));
            $strengths = $this->cleanAiList($parsed['strengths'] ?? []);
            $improvements = $this->cleanAiList($parsed['improvements'] ?? []);
            $confidence = $parsed['confidence'] ?? null;
            if (!is_int($confidence) || $confidence < 10 || $confidence > 100
                || !$this->hasMeaningfulAiText($summary, 5) || !$strengths || !$improvements) return null;
            if (preg_match($unsupported, $summary)) $summary = 'See the timestamped visual observations for trainer verification.';
            $strengths = array_values(array_filter($strengths, fn ($text) => !preg_match($unsupported, $text)));
            $improvements = array_values(array_filter($improvements, fn ($text) => !preg_match($unsupported, $text)));

            return [
                'score' => null,
                'observations' => $observations,
                'rubricScores' => $rubricScores,
                'summary' => $summary,
                'strengths' => $strengths,
                'improvements' => $improvements,
                'confidence' => $confidence,
                'engine' => 'ollama-vision-sampled-frames-v2',
                'modelVersion' => trim((string) config('artemis.audition_intelligence.video_ai_model', '')),
                'frameCount' => count($images),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function analyzeDanceVideoWithLocalModel(string $path, float $duration): ?array
    {
        if (!$this->videoAiConfigured()) return null;
        $temporaryDirectory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'artemis-dance-ai-'.bin2hex(random_bytes(8));
        if (!@mkdir($temporaryDirectory, 0700, true) && !is_dir($temporaryDirectory)) return null;

        try {
            $frames = $this->extractDanceFrames($path, $duration, $temporaryDirectory);
            return $this->scoreDanceFrames($frames, $duration);
        } finally {
            foreach (glob($temporaryDirectory.DIRECTORY_SEPARATOR.'frame-*.jpg') ?: [] as $frame) @unlink($frame);
            @rmdir($temporaryDirectory);
        }
    }

    private function extractDanceFrames(string $path, float $duration, string $temporaryDirectory): array
    {
        $ffmpeg = trim((string) config('artemis.audition_intelligence.ffmpeg_path', ''));
        if ($ffmpeg === '') $ffmpeg = 'ffmpeg';
        $frameCount = max(4, min(12, (int) config('artemis.audition_intelligence.video_ai_frame_count', 8)));
        $frames = [];
        try {
            for ($i = 0; $i < $frameCount; $i++) {
                $output = $temporaryDirectory.DIRECTORY_SEPARATOR."frame-$i.jpg";
                $at = number_format(($i + .5) * $duration / $frameCount, 3, '.', '');
                $process = new Process([$ffmpeg, '-v','error','-ss',$at,'-i',$path,'-vf','scale=640:-2:force_original_aspect_ratio=decrease','-frames:v','1',$output]);
                $process->setTimeout(20);
                $process->run();
                if (!$process->isSuccessful() || !is_file($output)) return [];
                $frames[] = $output;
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

    private function cleanAiList(mixed $items): array
    {
        if (!is_array($items)) return [];
        $clean = [];
        foreach (array_slice($items, 0, 3) as $item) {
            $value = mb_substr(trim((string) $item), 0, 300);
            if ($this->hasMeaningfulAiText($value, 2)) $clean[] = $value;
        }
        return $clean;
    }

    private function hasMeaningfulAiText(string $value, int $minimumWords): bool
    {
        preg_match_all('/\p{L}{2,}/u', $value, $matches);
        return count($matches[0] ?? []) >= $minimumWords;
    }

    private function normalizeAiSummary(string $value): string
    {
        $value = mb_substr(trim($value), 0, 1000);
        if ($value === '' || preg_match('/[.!?]\s*$/u', $value)) return $value;
        if (preg_match('/^(.+[.!?])(?:\s+[^.!?]*)?$/us', $value, $match)) return trim($match[1]);
        return $value.'.';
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
