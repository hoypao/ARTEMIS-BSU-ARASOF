<?php

namespace App\Services;

/** Numeric performance ratings only. OCA still owns admission and release. */
final class AuditionScore
{
    public const COMPLETE = 'AI Scored';
    public const ERROR = 'AI processing error';
    public const INCOMPLETE = 'Insufficient performance evidence';

    /** Check incoming motion evidence without reinterpreting historical results. */
    public static function finishWorkerReview(array $findings, float $duration): array
    {
        $rhythm = $findings['danceRhythm'] ?? [];
        $issues = [];
        if (($findings['discipline'] ?? 'Dance') === 'Dance' && is_array($rhythm)) {
            $pose = $rhythm['poseCoverage'] ?? null;
            if ($pose !== null && (!is_numeric($pose) || $pose < .65 || $pose > 1)) {
                unset($findings['rubricScores']['timing'], $findings['rubricScores']['musicality']);
                $issues[] = 'Full-body tracking was insufficient for beat comparison.';
            }
            $alignment = $rhythm['accentAlignment'] ?? null;
            if ($alignment !== null && isset($findings['rubricScores']['musicality'])) {
                $range = $alignment['scoreRange'] ?? [];
                $value = $findings['rubricScores']['musicality'];
                if (($alignment['stable'] ?? false) !== true || ($alignment['offsetWindowMs'] ?? null) !== 50
                    || !is_array($range) || !is_numeric($range[0] ?? null) || !is_numeric($range[1] ?? null)
                    || $range[0] < 0 || $range[1] > 20 || $range[1] - $range[0] > 2.00001
                    || $value < $range[0] || $value > $range[1]) {
                    unset($findings['rubricScores']['musicality']);
                    $issues[] = 'The Musicality score could not be verified within the 50 ms window.';
                }
            }
        }
        $result = self::finish($findings, $duration);
        if ($issues) {
            $result['processingError'] = trim(implode(' ', $issues).' '.$result['processingError']);
        }
        return $result;
    }

    /** Recompute from evidence on both sides of the worker boundary. */
    public static function finish(array $findings, float $duration): array
    {
        $scores = AuditionIntelligenceService::supportedRubricSuggestions($findings, $duration);
        $dance = ($findings['discipline'] ?? 'Dance') === 'Dance';
        $criteria = AuditionIntelligenceService::performanceRubric(!$dance);
        $issues = [];
        if (($findings['audioEvidence']['status'] ?? '') !== 'Audio available') {
            unset($scores['timing'], $scores['musicality']);
            $issues[] = 'No usable soundtrack. Submit a recording with audible music.';
        }
        $times = [];
        $example = null;
        foreach ((array) ($findings['observations'] ?? []) as $item) {
            $key = $item['criterion'] ?? null;
            $t = $item['timestampSeconds'] ?? null;
            if (!is_string($key) || !isset($scores[$key]) || !is_numeric($t) || !is_finite((float) $t) || $t < 0 || $t > $duration
                || !is_string($item['evidence'] ?? null) || trim($item['evidence']) === '') continue;
            if (!in_array($key, ['timing', 'musicality'], true)) {
                $times[] = (float) $t;
                $example ??= $criteria[$key].' at '.round($t, 2).'s — '.mb_strimwidth(trim($item['evidence']), 0, 230, '…');
            }
        }
        if (!$times || max($times) <= min($times)) {
            $scores = [];
            $issues[] = 'Distinct movement samples are missing. Check framing and video playback.';
        }
        $complete = count($scores) === count($criteria);
        $findings['rubricScores'] = $scores;
        $findings['aiScore'] = $complete ? round(array_sum($scores), 2) : null;
        $findings['aiScoringStatus'] = $complete ? 'Scored' : ($scores ? 'Partial' : 'Insufficient Evidence');
        $findings['summary'] = $example ?? 'No supported movement observation.';
        if (!$complete) {
            $issues[] = 'Missing evidence for '.implode(', ', array_diff_key($criteria, $scores)).'. No total issued.';
        }
        $findings['processingError'] = $issues ? implode(' ', $issues) : null;
        return $findings;
    }

    public static function label(array $findings): string
    {
        return match ($findings['aiScoringStatus'] ?? '') {
            'Scored' => self::COMPLETE,
            'Partial', 'Insufficient Evidence' => self::INCOMPLETE,
            'Pending' => \App\Jobs\ReviewAuditionVideo::PENDING,
            default => self::ERROR,
        };
    }

    /** Only new, revision-bound dance assessments may satisfy the automatic scoring gate. */
    public static function automaticRating(array $f, float $duration, int $revision, int $document): ?float
    {
        if ($document < 1 || $revision < 1 || ($f['videoRevision'] ?? null) !== $revision
            || ($f['videoDocumentId'] ?? null) !== $document || ($f['discipline'] ?? '') !== 'Dance'
            || ($f['aiScoringStatus'] ?? null) !== 'Scored' || !is_numeric($f['aiScore'] ?? null)
            || !is_string($f['submittedSha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $f['submittedSha256'])
            || !in_array($f['engine'] ?? '', [AuditionIntelligenceService::SAMPLED_DANCE_ENGINE, 'gemini-video-audio-v1'], true)
            || !is_array($f['observations'] ?? null)) return null;
        $total = self::finish($f, $duration)['aiScore'];
        return $total !== null && $total === (float) $f['aiScore'] ? $total : null;
    }
}
