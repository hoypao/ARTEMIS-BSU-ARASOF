<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

final class PerformerIdentityCheck
{
    public static function enabled(): bool
    {
        return (bool) config('artemis.audition_intelligence.performer_identity_enabled');
    }

    /** A legacy static photo must be linked to this student alone. */
    public static function referencePhoto(int $userId, ?string $storedPath): ?array
    {
        if ($storedPath && self::isLegacyPhoto($storedPath)) {
            $profiles = DB::table('performer_profiles')->where('photo_path', $storedPath);
            if ((clone $profiles)->count() !== 1 || !$profiles->where('user_id', $userId)->exists()) {
                return null;
            }
            return self::profilePhoto($userId, $storedPath, allowLegacy: true);
        }
        return self::profilePhoto($userId, $storedPath);
    }

    public static function profilePhoto(int $userId, ?string $storedPath, bool $allowLegacy = false): ?array
    {
        $prefix = $storedPath && $allowLegacy && self::isLegacyPhoto($storedPath)
            ? 'assets/images/' : "uploads/profile_photos/{$userId}/";
        if (!$storedPath || !preg_match('~\A'.preg_quote($prefix, '~').'[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\.(?:jpe?g|png|webp)\z~i', $storedPath)) {
            return null;
        }
        $directory = realpath(public_path($prefix));
        $path = realpath(public_path($storedPath));
        if (!$directory || !$path || dirname($path) !== $directory || !is_file($path) || !is_readable($path)) {
            return null;
        }
        $size = filesize($path);
        $image = $size && $size <= 5 * 1024 * 1024 ? @getimagesize($path) : false;
        if (!$image || $image[0] * $image[1] > 36_000_000
            || !in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        $digest = hash_file('sha256', $path);
        return $digest ? ['path' => $path, 'digest' => $digest] : null;
    }

    public static function consentedPhoto(int $userId, ?string $path, array $findings): ?array
    {
        $approvedDigest = $findings['performerIdentityReference'] ?? null;
        if (!self::enabled() || ($findings['discipline'] ?? '') !== 'Dance' || !is_string($approvedDigest)) {
            return null;
        }
        $photo = self::referencePhoto($userId, $path);
        return $photo && hash_equals($approvedDigest, $photo['digest']) ? $photo : null;
    }

    public static function reviewSummary(int $userId, ?string $path, ?array $findings): ?array
    {
        if (!self::enabled() || empty($findings['performerIdentityReference'])) {
            return null;
        }
        if (!self::consentedPhoto($userId, $path, $findings)) {
            return self::unable('reference_changed');
        }
        if (!isset($findings['performerIdentity']) && ($findings['aiScoringStatus'] ?? '') === 'Pending') {
            return ['status' => 'pending', 'reason' => 'pending', 'samples' => 0];
        }
        return self::normalize($findings['performerIdentity'] ?? null);
    }

    public function available(): bool
    {
        return is_file($this->python()) && is_file(base_path('scripts/performer-identity.py'))
            && is_file($this->runtime().'/face_detection_yunet_2023mar.onnx')
            && is_file($this->runtime().'/face_recognition_sface_2021dec.onnx')
            && is_file($this->runtime().'/pose_landmarker_full.task');
    }

    public function compare(string $video, string $photo, ?float $start): array
    {
        if (!$this->available()) {
            return self::unable('worker_unavailable');
        }
        try {
            $process = new Process([
                $this->python(), base_path('scripts/performer-identity.py'), $video, $photo, $this->runtime(),
                (string) ($start ?? -1),
            ], timeout: 120);
            $process->mustRun();
            return self::normalize(json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR));
        } catch (Throwable) {
            return self::unable('worker_unavailable');
        }
    }

    /** Only the non-biometric outcome and sample count enter the assessment. */
    public static function normalize(mixed $value): array
    {
        if (!is_array($value) || !is_int($value['samples'] ?? null) || $value['samples'] < 0 || $value['samples'] > 13) {
            return self::unable('worker_unavailable');
        }
        $reason = $value['reason'] ?? '';
        $samples = $value['samples'];
        $status = match ($reason) {
            'consistent' => $samples >= 5 ? 'likely_match' : null,
            'different' => $samples >= 5 ? 'possible_mismatch' : null,
            'insufficient_frames', 'reference_unclear', 'mixed_evidence', 'worker_unavailable', 'reference_changed' => 'unable',
            default => null,
        };
        return $status && $status === ($value['status'] ?? null)
            ? ['status' => $status, 'reason' => $reason, 'samples' => $samples]
            : self::unable('worker_unavailable');
    }

    public static function unable(string $reason): array
    {
        return ['status' => 'unable', 'reason' => $reason, 'samples' => 0];
    }

    private static function isLegacyPhoto(string $path): bool
    {
        return preg_match('~\Aassets/images/[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp)\z~i', $path) === 1
            && !preg_match('~(?:default|placeholder|avatar|blank|logo|crest)~i', basename($path));
    }

    private function runtime(): string
    {
        return storage_path('app/artemis-dance-ai');
    }

    private function python(): string
    {
        return $this->runtime().(DIRECTORY_SEPARATOR === '\\' ? '/runtime/Scripts/python.exe' : '/runtime/bin/python');
    }
}
