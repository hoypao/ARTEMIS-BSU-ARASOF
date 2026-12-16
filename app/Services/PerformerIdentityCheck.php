<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

final class PerformerIdentityCheck
{
    public static function enabled(): bool
    {
        return (bool) config('artemis.audition_intelligence.performer_identity_enabled');
    }

    public static function offersStudentOptIn(): bool
    {
        return (bool) config('artemis.audition_intelligence.performer_identity_student_opt_in') || self::enabled();
    }

    public static function recordStudentConsent(int $userId, ?string $path, array $findings): array
    {
        $videoDigest = $findings['submittedSha256'] ?? null;
        if (!self::offersStudentOptIn() || ($findings['discipline'] ?? '') !== 'Dance'
            || !is_string($videoDigest) || !preg_match('/\A[0-9a-f]{64}\z/', $videoDigest)) {
            return $findings;
        }
        $photo = self::referencePhoto($userId, $path);
        if ($photo) {
            $findings['performerIdentityReference'] = $photo['digest'];
            $findings['performerIdentityConsentVideo'] = $videoDigest;
        }
        return $findings;
    }

    public static function studentRequested(array $findings): bool
    {
        if (($findings['discipline'] ?? '') !== 'Dance' || !is_string($findings['performerIdentityReference'] ?? null)) {
            return false;
        }
        $consentVideo = $findings['performerIdentityConsentVideo'] ?? null;
        if ($consentVideo === null) {
            return self::enabled();
        }
        $videoDigest = $findings['submittedSha256'] ?? null;
        return self::offersStudentOptIn() && is_string($consentVideo) && is_string($videoDigest)
            && hash_equals($consentVideo, $videoDigest);
    }

    public static function approvedRecheck(string $applicationCode, int $revision): bool
    {
        $approved = config('artemis.audition_intelligence.approved_performer_rechecks', []);
        return ($approved[$applicationCode] ?? null) === $revision;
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
        return self::readPhoto(public_path($prefix), public_path($storedPath));
    }

    private static function readPhoto(string $directory, string $path): ?array
    {
        $directory = realpath($directory);
        $path = realpath($path);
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

    public static function consentedPhoto(int $userId, ?string $path, array $findings, string $applicationCode = '', int $revision = 0): ?array
    {
        $approvedDigest = $findings['performerIdentityReference'] ?? null;
        if ((!self::studentRequested($findings) && !self::approvedRecheck($applicationCode, $revision))
            || ($findings['discipline'] ?? '') !== 'Dance' || !is_string($approvedDigest)) {
            return null;
        }
        $privatePath = $findings['performerIdentityReferencePath'] ?? null;
        if ($privatePath !== null) {
            $folder = self::referenceFolder($applicationCode, $revision);
            if (!$folder || !is_string($privatePath)
                || !preg_match('~\A'.preg_quote($folder, '~').'/[A-Za-z0-9]{40}\.(?:jpe?g|png|webp)\z~i', $privatePath)) {
                return null;
            }

            $disk = Storage::disk('local');
            $photo = self::readPhoto($disk->path($folder), $disk->path($privatePath));
        } else {
            $photo = self::referencePhoto($userId, $path);
        }
        return $photo && hash_equals($approvedDigest, $photo['digest']) ? $photo : null;
    }

    public static function referenceFolder(string $applicationCode, int $revision): ?string
    {
        return $revision > 0 && preg_match('/\AAPP-[A-Z0-9-]{1,60}\z/', $applicationCode)
            ? "performer-references/{$applicationCode}/{$revision}" : null;
    }

    public static function reviewSummary(int $userId, ?string $path, ?array $findings, string $applicationCode = '', int $revision = 0): ?array
    {
        $approved = self::approvedRecheck($applicationCode, $revision);
        if (!$approved && !self::studentRequested($findings ?? [])) {
            return null;
        }
        if (empty($findings['performerIdentityReference'])) {
            return $approved ? ['status' => 'pending', 'reason' => 'pending', 'samples' => 0] : null;
        }
        if (!self::consentedPhoto($userId, $path, $findings, $applicationCode, $revision)) {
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
