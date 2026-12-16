<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/** Measures visible motion against the soundtrack on the same media timeline. */
final class DanceRhythmEvidence
{
    public const METHOD = 'local-motion-audio-alignment-v3';
    public const TRACKED_METHOD = 'local-pose-audio-alignment-v5';
    public const SUPPORTED_METHODS = [
        self::TRACKED_METHOD, 'local-pose-audio-alignment-v4', 'local-pose-audio-alignment-v3', 'local-pose-audio-alignment-v2',
        'local-pose-audio-alignment-v1', self::METHOD, 'local-motion-audio-alignment-v2', 'local-motion-audio-alignment-v1',
    ];

    private const SAMPLES_PER_SECOND = 20;
    public const MAX_SECONDS = 120;
    private const WIDTH = 60;
    private const HEIGHT = 80;

    public function inspect(string $path, float $duration, array $visualObservations, ?float $verifiedStart = null): array
    {
        $times = [];
        foreach ($visualObservations as $observation) {
            if (in_array($observation['criterion'] ?? null, ['technique', 'coordination'], true)
                && is_numeric($observation['timestampSeconds'] ?? null)) {
                $times[] = (float) $observation['timestampSeconds'];
            }
        }
        if (count(array_unique($times)) < 3) return $this->unavailable('Too few verified movement samples.');

        // Analyze the interval covered by supported visual evidence, excluding setup and outro.
        $start = max(0, $verifiedStart ?? min($times));
        $end = min(max($times), $duration, ($verifiedStart ?? 0) + self::MAX_SECONDS);
        if ($end - $start < 5) return $this->unavailable('The verified dance interval is too short for beat comparison.');
        $startTick = (int) ceil($start * self::SAMPLES_PER_SECOND);
        $endTick = (int) floor($end * self::SAMPLES_PER_SECOND);
        $tracked = $this->inspectTrackedMotion($path, $startTick, $endTick);
        if ($tracked !== null) return $tracked;

        try {
            $audio = $this->decode($path, $end, [
                '-map', '0:a:0', '-af', 'aresample=8000:first_pts=0,highpass=f=35,lowpass=f=240',
                '-ac', '1', '-ar', '8000', '-f', 's16le',
            ]);
            $frames = $this->decode($path, $end, [
                '-map', '0:v:0', '-vf', 'fps=20:start_time=0,scale=60:80,format=gray',
                '-threads', '1', '-f', 'rawvideo',
            ]);
            $length = $endTick - $startTick;

            $motion = $this->movement($frames);
            $analysis = $this->scoreSignals(
                array_slice($this->onsets($audio), $startTick, $length),
                array_slice($motion['whole'], $startTick, $length),
                $startTick / self::SAMPLES_PER_SECOND
            );
            $coordination = $this->coordination(
                array_slice($motion['upper'], $startTick, $length),
                array_slice($motion['lower'], $startTick, $length),
                $startTick / self::SAMPLES_PER_SECOND
            );
            $analysis['scores'] += $coordination['scores'];
            $analysis['observations'] = array_merge($analysis['observations'], $coordination['observations']);
            return $analysis;
        } catch (\Throwable) {
            return $this->unavailable('Audio or video could not be read on a common timeline.');
        }
    }

    private function inspectTrackedMotion(string $path, int $start, int $end): ?array
    {
        $runtime = storage_path('app/artemis-dance-ai');
        $python = $runtime.(DIRECTORY_SEPARATOR === '\\' ? '/runtime/Scripts/python.exe' : '/runtime/bin/python');
        $model = $runtime.'/pose_landmarker_full.task';
        if (!is_file($python) || !is_readable($model)) return null;

        try {
            $process = new Process([
                $python, base_path('scripts/dance-rhythm-evidence.py'),
                config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg', $path,
                (string) $start, (string) $end, $model,
            ]);
            $signals = json_decode($process->setTimeout(180)->mustRun()->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\RuntimeException|\JsonException) {
            return null;
        }

        if (count($signals['beats']) >= 8 && $signals['poseCoverage'] < .65) {
            return $this->unavailable('Too little of the dancer’s full-body movement could be tracked.', self::TRACKED_METHOD);
        }

        $result = $this->scoreTrackedSignals(
            $signals['beats'], $signals['motion'], $start / self::SAMPLES_PER_SECOND,
            $signals['subdivisions'] ?? [], $signals['details'] ?? [],
        );
        $result['poseCoverage'] = $signals['poseCoverage'];

        return $result;
    }

    /** Beat positions and body motion use the same 50 ms timeline. Beat positions can be fractional. */
    public function scoreTrackedSignals(
        array $beats, array $motion, float $startSeconds, array $subdivisions = [], array $details = [],
    ): array
    {
        if (count($beats) < 8) {
            return $this->unavailable('The soundtrack beat could not be verified across audio bands.', self::TRACKED_METHOD);
        }
        $positions = array_column($beats, 0);
        $intervals = [];
        for ($i = 1; $i < count($positions); $i++) {
            $intervals[] = $positions[$i] - $positions[$i - 1];
        }
        sort($intervals, SORT_NUMERIC);
        $period = $intervals[intdiv(count($intervals), 2)];
        if ($period <= 5) return $this->unavailable('The beat interval is too short for reliable motion alignment.', self::TRACKED_METHOD);

        $anchors = array_merge($beats, $subdivisions);
        usort($anchors, fn ($left, $right) => $left[0] <=> $right[0]);
        $strengths = array_column($beats, 1);
        sort($strengths, SORT_NUMERIC);
        $pulse = [
            'period' => $period,
            'beatPositions' => array_column($anchors, 0),
            'beatCount' => count($beats),
            'detectedBeats' => $anchors,
            'accentThreshold' => $strengths[intdiv(count($strengths), 2)],
            'subdivisions' => $subdivisions ? 2 : 1,
        ];

        return $this->scorePulse($pulse, $motion, $startSeconds, self::TRACKED_METHOD, $details);
    }

    /** Inputs are audio onset strengths and foreground motion at 20 samples per second. */
    public function scoreSignals(array $onsets, array $motion, float $startSeconds): array
    {
        $count = min(count($onsets), count($motion));
        $onsets = array_slice($onsets, 0, $count);
        $motion = array_slice($motion, 0, $count);
        if ($count < 100 || max($onsets) < .025) return $this->unavailable('No usable soundtrack pulse in the review interval.');

        $pulse = $this->findPulse($onsets);
        if ($pulse === null) return $this->unavailable('The soundtrack did not have a stable enough pulse.');
        return $this->scorePulse($pulse, $motion, $startSeconds, self::METHOD);
    }

    private function scorePulse(array $pulse, array $motion, float $startSeconds, string $method, array $details = []): array
    {
        $tracked = $method === self::TRACKED_METHOD;
        $beatPositions = $pulse['beatPositions'] ?? null;
        $motionPeaks = $this->movementPeaks($motion, $tracked ? .012 : .3);
        if ($beatPositions !== null) {
            $firstBeat = $beatPositions[0];
            $lastBeat = $beatPositions[array_key_last($beatPositions)];
            $motionPeaks = array_values(array_filter($motionPeaks, fn ($peak) => $peak - .5 >= $firstBeat && $peak - .5 <= $lastBeat));
        }
        if (count($motionPeaks) < 5) return $this->unavailable('Too few movement events for comparison.', $method);

        $offsets = [];
        $observations = [];
        // Measured subdivisions may appear under only some beats. Keep Timing
        // on the soundtrack tempo scale as the nearest supported anchor changes.
        $step = $pulse['period'] / ($tracked ? 1 : $pulse['subdivisions']);
        // Frame differences represent the interval between frames. Both streams
        // are sampled in 50 ms blocks, so offsets within one block are indistinguishable.
        $uncertainty = 1;
        foreach ($motionPeaks as $index => $peak) {
            if ($beatPositions !== null) {
                $offsets[$index] = min(array_map(fn ($beat) => abs($peak - .5 - $beat), $beatPositions));
                continue;
            }
            $position = ($peak - .5 - $pulse['phase']) / $step;
            $offsets[$index] = abs($position - round($position)) * $step;
        }
        $penalties = array_map(fn ($distance) => min($step / 2 - $uncertainty, max(0, $distance - $uncertainty)), $offsets);
        $timing = round(20 * (1 - array_sum($penalties) / count($offsets) / ($step / 2 - $uncertainty)), 1);
        asort($offsets, SORT_NUMERIC);
        $rankedPeaks = array_keys($offsets);
        $last = count($rankedPeaks) - 1;
        foreach ([$rankedPeaks[(int) floor($last / 4)], $rankedPeaks[(int) ceil(3 * $last / 4)]] as $index) {
            $peak = $motionPeaks[$index];
            $observations[] = [
                'criterion' => 'timing',
                'timestampSeconds' => round($startSeconds + ($peak - .5) / self::SAMPLES_PER_SECOND, 3),
                'evidence' => sprintf('A movement peak falls about %d ms from the nearest %s.',
                    round($offsets[$index] * 1000 / self::SAMPLES_PER_SECOND),
                    $pulse['subdivisions'] === 2 ? 'soundtrack beat or supported subdivision' : 'soundtrack beat'),
            ];
        }

        $accent = $tracked
            ? $this->trackedAccentResponse($pulse, $motion, $details)
            : $this->accentResponse($pulse['matchedOnsets'], $motionPeaks, $pulse['period']);
        $scores = ['timing' => $timing];
        if ($accent !== null && $accent['stable']) {
            $scores['musicality'] = $accent['score'];
            asort($accent['weights'], SORT_NUMERIC);
            foreach ([array_key_last($accent['weights']), array_key_first($accent['weights'])] as $beat) {
                $weight = $accent['weights'][$beat];
                $tick = $tracked ? $accent['positions'][$beat] : $beat;
                $evidence = $tracked
                    ? $accent['evidence'][$beat]
                    : ($weight > 0
                        ? sprintf('A visible movement peak is about %d ms from this audible accent.', round($accent['offsets'][$beat] * 1000 / self::SAMPLES_PER_SECOND))
                        : 'No distinct movement peak was detected near this audible accent.');
                $observations[] = [
                    'criterion' => 'musicality',
                    'timestampSeconds' => round($startSeconds + $tick / self::SAMPLES_PER_SECOND, 3),
                    'evidence' => $evidence,
                ];
            }
        }
        return [
            'method' => $method,
            'status' => isset($scores['musicality']) ? 'Beat and accent alignment measured' : 'Beat alignment measured',
            'tempoBpm' => (int) round(60 * self::SAMPLES_PER_SECOND / $pulse['period']),
            'beatCount' => $pulse['beatCount'] ?? count($pulse['matchedOnsets']),
            'subdivisions' => $pulse['subdivisions'],
            'motionEventCount' => count($motionPeaks),
            'alignedMotionCount' => count(array_filter($offsets, fn ($offset) => $offset <= $uncertainty)),
            'accentAlignment' => $accent === null ? null : [
                'stable' => $accent['stable'],
                'offsetWindowMs' => 50,
                'scoreRange' => $accent['range'],
            ],
            'scores' => $scores,
            'observations' => $observations,
        ];
    }

    private function trackedAccentResponse(array $pulse, array $motion, array $details): ?array
    {
        $beats = $pulse['detectedBeats'];
        $period = $pulse['period'];
        $lastSample = count($motion) - 1.5;
        $windows = [];
        // Use the midpoints between actual beats so each movement sample belongs
        // to one beat and a missing beat cannot stretch an accent window.
        for ($i = 1, $last = count($beats) - 1; $i < $last; $i++) {
            [$beat, $strength] = $beats[$i];
            $before = ($beat - $beats[$i - 1][0]) / 2;
            $after = ($beats[$i + 1][0] - $beat) / 2;
            if ($strength <= 0 || $strength < $pulse['accentThreshold'] || min($before, $after) <= 0
                || max($before, $after) > .75 * $period
                || $beat - $before - 1 < -.5 || $beat + $after + 1 > $lastSample) {
                continue;
            }
            $windows[] = [$beat, $strength, $before, $after];
        }
        if (count($windows) < 4) return null;

        $ranked = $motion;
        sort($ranked, SORT_NUMERIC);
        $last = count($ranked) - 1;
        $floor = max(.012, $ranked[intdiv($last, 2)]);
        $reference = max(.001, $ranked[(int) floor(.90 * $last)] - $floor);
        $activity = array_map(fn ($speed) => min(1, max(0, ($speed - $floor) / $reference)), $motion);
        // Average over the same +/- one frame uncertainty used for timing.
        // This symmetric filter suppresses high-frequency pose jitter.
        $raw = $activity;
        for ($i = 1; $i < $last; $i++) {
            $activity[$i] = ($raw[$i - 1] + $raw[$i] + $raw[$i + 1]) / 3;
        }
        $strengthTotal = array_sum(array_column($windows, 1));
        $centralWeights = $evidence = $scores = [];

        foreach ([-1, -.5, 0, .5, 1] as $shift) {
            $totalX = $totalY = $totalActivity = $coveredStrength = $localFocus = 0.0;
            $alignedActivity = $detailActivity = 0.0;
            foreach ($windows as $index => [$beat, $strength, $before, $after]) {
                $center = $beat + .5 - $shift;
                $x = $y = $motionTotal = 0.0;
                $aligned = $gesture = 0.0;
                // A frame difference spans a 50 ms interval. Split it at beat
                // boundaries so a small shift cannot move the entire sample.
                $left = $center - $before;
                $right = $center + $after;
                for ($sample = (int) floor($left + .5); $sample - .5 < $right; $sample++) {
                    $from = max($sample - .5, $left);
                    $to = min($sample + .5, $right);
                    $length = $to - $from;
                    if ($length <= 0) continue;
                    $offset = ($from + $to) / 2 - $center;
                    $halfWindow = $offset < 0 ? $before : $after;
                    // Integrate over the frame, including a partial frame at
                    // each edge. Constant motion over a full cycle cancels.
                    $energy = $activity[$sample] * $length;
                    $parts = $from < $center && $to > $center
                        ? [[$from, $center, $before], [$center, $to, $after]]
                        : [[$from, $to, $halfWindow]];
                    foreach ($parts as [$a, $b, $width]) {
                        $scale = M_PI / $width;
                        $lo = ($a - $center) * $scale;
                        $hi = ($b - $center) * $scale;
                        $x += $activity[$sample] * (sin($hi) - sin($lo)) / $scale;
                        $y += $activity[$sample] * (cos($lo) - cos($hi)) / $scale;
                    }
                    $motionTotal += $energy;
                    $distance = max(0, abs($offset) - 1) / max(1.5, $halfWindow);
                    $aligned += $energy * max(0, 1 - $distance ** 2);
                    $near = max(0, min($to, $center + 1) - max($from, $center - 1));
                    $gesture = max($gesture, $near * min(1, ($details[$sample] ?? 0) / .075) * (1 - $activity[$sample]));
                }
                $coverage = min(1, $motionTotal + $gesture);
                $coveredStrength += $strength * $coverage;
                $totalX += $strength * $x;
                $totalY += $strength * $y;
                $totalActivity += $strength * $motionTotal;
                $alignedActivity += $strength * $aligned;
                $detailActivity += $strength * $gesture;
                $response = $coverage * $this->accentFocus($x, $y, $motionTotal, $period);
                $localFocus += $strength * $response;
                if ($shift === 0) {
                    $centralWeights[$index] = $response;
                    $phase = atan2($y, $x) / M_PI;
                    $lagMs = (int) round($phase * ($phase < 0 ? $before : $after) * 1000 / self::SAMPLES_PER_SECOND);
                    $evidence[$index] = hypot($x, $y) < 1e-6
                        ? 'There is no concentrated movement response around this audible accent.'
                        : sprintf('Tracked movement was centered about %d ms %s this audible accent.', abs($lagMs), $lagMs < 0 ? 'before' : 'after');
                }
            }
            $focus = $this->accentFocus($totalX, $totalY, $totalActivity, $period);
            $accentMatch = ($alignedActivity + $detailActivity) / max(.001, $totalActivity + $detailActivity);
            // Both repeated phrasing and movement close to the music matter.
            // A lead on one accent and a lag on another can cancel in the
            // phrase average. Include individual responses on the same scale.
            $individual = $coveredStrength > 0 ? $localFocus / $coveredStrength : 0;
            $concentration = ($focus + $individual) / 2;
            // The harmonic mean discounts diffuse activity that happens to
            // cover every beat but has little concentration around the accents.
            $match = 2 * $concentration * $accentMatch / max(.000001, $concentration + $accentMatch);
            $scores[] = 20 * ($coveredStrength / $strengthTotal) * $match;
        }

        $low = min($scores);
        $high = max($scores);
        return [
            'stable' => $high - $low <= 2,
            'range' => [round($low, 1), round($high, 1)],
            'score' => round(array_sum($scores) / count($scores), 1),
            'weights' => $centralWeights,
            'positions' => array_column($windows, 0),
            'evidence' => $evidence,
        ];
    }

    private function accentFocus(float $x, float $y, float $activity, float $period): float
    {
        if ($activity <= 0) return 0;
        // Movement spread across the beat cancels out. The remaining direction
        // indicates how close the repeated movement falls to the audible accent.
        $concentration = min(1, hypot($x, $y) / $activity);
        $tolerance = 1 / $period;
        $lag = abs(atan2($y, $x) / (2 * M_PI));
        $distance = max(0, $lag - $tolerance) / (.5 - $tolerance);

        return $concentration * max(0, 1 - $distance ** 2);
    }

    private function accentResponse(array $beats, array $motionPeaks, float $period): array
    {
        // Score how often actual soundtrack accents have a nearby movement change.
        // Motion size does not have to follow audio loudness. Allow a short
        // expressive lead or lag before tapering the response out to half a beat.
        $radius = min(5, $period / 2);
        $fullWeightWithin = 2.5;
        $accentTicks = array_keys($beats);
        sort($accentTicks, SORT_NUMERIC);
        $strengthTotal = array_sum($beats);
        $scores = [];
        $centralWeights = $centralOffsets = [];
        foreach ([-1, 0, 1] as $shift) {
            $nearest = [];
            $index = 0;
            foreach ($motionPeaks as $peak) {
                $position = $peak - .5 + $shift;
                // Each movement peak may support only its closest audible accent.
                while (isset($accentTicks[$index + 1])
                    && abs($accentTicks[$index + 1] - $position) < abs($accentTicks[$index] - $position)) {
                    $index++;
                }
                $tick = $accentTicks[$index];
                $offset = abs($tick - $position);
                $nearest[$tick] = min($offset, $nearest[$tick] ?? $radius);
            }

            $weightedResponse = 0.0;
            $weights = [];
            foreach ($beats as $tick => $strength) {
                $offset = $nearest[$tick] ?? $radius;
                $fraction = min(1, max(0, ($offset - $fullWeightWithin) / ($radius - $fullWeightWithin)));
                $weights[$tick] = (1 + cos(M_PI * $fraction)) / 2;
                $weightedResponse += $strength * $weights[$tick];
            }
            $scores[] = 20 * $weightedResponse / $strengthTotal;
            if ($shift === 0) {
                $centralWeights = $weights;
                $centralOffsets = $nearest;
            }
        }

        // A one-sample clock shift should not materially change the suggestion.
        $low = min($scores);
        $high = max($scores);
        return [
            'stable' => $high - $low <= 2,
            'range' => [round($low, 1), round($high, 1)],
            'score' => round(array_sum($scores) / count($scores), 1),
            'weights' => $centralWeights,
            'offsets' => $centralOffsets,
        ];
    }

    private function findPulse(array $onsets): ?array
    {
        $events = [];
        $threshold = max(.04, .16 * max($onsets));
        for ($tick = 2, $end = count($onsets) - 2; $tick < $end; $tick++) {
            $strength = $onsets[$tick];
            if ($strength >= $threshold && $strength > $onsets[$tick - 1]
                && $strength >= max(array_slice($onsets, $tick - 2, 5))) {
                $events[$tick] = $strength;
            }
        }
        if (count($events) < 8) return null;

        $energy = array_sum($events);
        $best = null;
        $bestFit = 0.0;
        // Check fractional periods to avoid cumulative drift. A half-beat grid
        // needs repeated audio events at both positions, independent of the dance.
        for ($tenths = 70; $tenths <= 180; $tenths++) {
            $period = $tenths / 10;
            foreach ([1, 2] as $subdivisions) {
                $step = $period / $subdivisions;
                $radians = 2 * M_PI / $step;
                $x = $y = 0.0;
                foreach ($events as $tick => $strength) {
                    $x += $strength * cos($tick * $radians);
                    $y += $strength * sin($tick * $radians);
                }
                $concentration = hypot($x, $y) / $energy;
                if ($concentration < .6) continue;
                $phase = atan2($y, $x) / $radians;
                $matched = $slots = $even = $odd = [];
                foreach ($events as $tick => $strength) {
                    $slot = (int) round(($tick - $phase) / $step);
                    if (abs($tick - $phase - $slot * $step) > 1.1) continue;
                    if (isset($slots[$slot]) && $events[$slots[$slot]] >= $strength) continue;
                    $slots[$slot] = $tick;
                    if ($slot % 2 === 0) $even[$slot] = true;
                    else $odd[$slot] = true;
                }
                foreach ($slots as $tick) $matched[$tick] = $events[$tick];
                if (count($matched) < 8 || ($subdivisions === 2 && min(count($even), count($odd)) < 3)) continue;
                $coverage = array_sum($matched) / $energy;
                if ($coverage < .65) continue;
                $fit = .65 * $concentration + .35 * $coverage - ($subdivisions === 2 ? .045 : 0);
                if ($fit <= $bestFit) continue;
                $bestFit = $fit;
                $best = ['period' => $period, 'phase' => $phase, 'subdivisions' => $subdivisions, 'matchedOnsets' => $matched];
            }
        }

        return $best;
    }

    private function coordination(array $upper, array $lower, float $startSeconds): array
    {
        $upperPeaks = $this->movementPeaks($upper);
        $lowerPeaks = $this->movementPeaks($lower);
        if (count($upperPeaks) < 5 || count($lowerPeaks) < 5) return ['scores' => [], 'observations' => []];

        // Symmetric matching avoids rewarding repeated peaks from a single region.
        $upperFound = array_filter($upperPeaks, fn ($tick) => min(array_map(fn ($other) => abs($tick - $other), $lowerPeaks)) <= 3);
        $lowerFound = array_filter($lowerPeaks, fn ($tick) => min(array_map(fn ($other) => abs($tick - $other), $upperPeaks)) <= 3);
        // Synchronized motion can support the competent level. Stronger scores need visual evidence.
        $score = round(6.5 * (count($upperFound) / count($upperPeaks) + count($lowerFound) / count($lowerPeaks)), 1);
        $observations = [];
        foreach ([$upperPeaks[0], $upperPeaks[array_key_last($upperPeaks)]] as $tick) {
            $distance = min(array_map(fn ($other) => abs($tick - $other), $lowerPeaks));
            $observations[] = [
                'criterion' => 'coordination',
                'timestampSeconds' => round($startSeconds + $tick / self::SAMPLES_PER_SECOND, 3),
                'evidence' => sprintf('Motion peaks in the upper and lower video regions were about %d ms apart. The trainer checks intentional isolations and offsets.', $distance * 50),
            ];
        }

        return ['scores' => ['coordination' => $score], 'observations' => $observations];
    }

    private function movementPeaks(array $motion, float $minimum = .3): array
    {
        if (count($motion) < 5) return [];
        $ranked = $motion;
        sort($ranked, SORT_NUMERIC);
        $floor = max($minimum, $ranked[(int) floor(.75 * (count($motion) - 1))]);
        $peaks = [];
        for ($i = 2, $end = count($motion) - 2; $i < $end; $i++) {
            if ($motion[$i] > $floor && $motion[$i] > $motion[$i - 1]
                && $motion[$i] >= max(array_slice($motion, $i - 2, 5))) {
                // Median filtering often produces a flat peak spanning two frames.
                // Use its midpoint, retaining half ticks instead of truncating array keys.
                $left = $i;
                while ($i + 1 < count($motion) && $motion[$i + 1] === $motion[$left]) $i++;
                if ($i < $end && $motion[$i] > $motion[$i + 1] && $motion[$i] >= $motion[$i + 2]) {
                    $peaks[] = ($left + $i) / 2;
                }
            }
        }
        return $peaks;
    }

    private function decode(string $path, float $seconds, array $options): string
    {
        $binary = config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg';
        $limit = number_format($seconds, 3, '.', '');
        $process = new Process([$binary, '-nostdin', '-v', 'error', '-i', $path, '-t', $limit, ...$options, 'pipe:1']);

        return $process->setTimeout(45)->mustRun()->getOutput();
    }

    private function onsets(string $bytes): array
    {
        $levels = [0.0];
        $previous = 0.0;
        // A 50 ms block contains 400 signed samples at 8 kHz.
        for ($offset = 0, $end = strlen($bytes); $offset + 800 <= $end; $offset += 800) {
            $energy = 0.0;
            foreach (unpack('v*', substr($bytes, $offset, 800)) as $sample) {
                if ($sample >= 32768) $sample -= 65536;
                $energy += $sample * $sample;
            }
            $level = log1p(24 * sqrt($energy / 400) / 32768);
            $levels[] = max(0, $level - $previous);
            $previous = $level;
        }
        return array_slice($levels, 1);
    }

    private function movement(string $bytes): array
    {
        $frameSize = self::WIDTH * self::HEIGHT;
        $motion = ['whole' => [0.0], 'upper' => [0.0], 'lower' => [0.0]];
        $upper = $lower = $edges = [];
        for ($y = 15; $y < self::HEIGHT - 4; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                $index = $y * self::WIDTH + $x;
                if ($x >= 10 && $x < 50) {
                    if ($y < 44) {
                        $upper[] = $index;
                    } else {
                        $lower[] = $index;
                    }
                }
                if ($x < 8 || $x >= 52) $edges[] = $index;
            }
        }
        for ($offset = $frameSize, $end = strlen($bytes); $offset + $frameSize <= $end; $offset += $frameSize) {
            $difference = fn ($index) => abs(ord($bytes[$offset + $index]) - ord($bytes[$offset - $frameSize + $index]));
            $background = array_sum(array_map($difference, $edges)) / count($edges);
            $upperChange = array_sum(array_map($difference, $upper));
            $lowerChange = array_sum(array_map($difference, $lower));
            $foreground = ($upperChange + $lowerChange) / (count($upper) + count($lower));
            // Large edge changes suggest a cut or camera move, rather than localized motion.
            $motion['whole'][] = $background < 9 ? max(0, $foreground - $background) : 0.0;
            $motion['upper'][] = $background < 9 ? max(0, $upperChange / count($upper) - $background) : 0.0;
            $motion['lower'][] = $background < 9 ? max(0, $lowerChange / count($lower) - $background) : 0.0;
        }
        return $motion;
    }

    private function unavailable(string $reason, string $method = self::METHOD): array
    {
        return ['method' => $method, 'status' => $reason, 'scores' => [], 'observations' => []];
    }
}
