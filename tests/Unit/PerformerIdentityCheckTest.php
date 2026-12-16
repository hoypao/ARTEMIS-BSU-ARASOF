<?php

namespace Tests\Unit;

use App\Services\AuditionIntelligenceService;
use App\Services\PerformerIdentityCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PerformerIdentityCheckTest extends TestCase
{
    public function test_a_clear_advisory_result_retains_only_the_status_reason_and_count(): void
    {
        $this->assertSame([
            'status' => 'likely_match', 'reason' => 'consistent', 'samples' => 7,
        ], PerformerIdentityCheck::normalize([
            'status' => 'likely_match', 'reason' => 'consistent', 'samples' => 7, 'face_vector' => [0.912],
        ]));
        $this->assertSame('unable', PerformerIdentityCheck::normalize([
            'status' => 'possible_mismatch', 'reason' => 'different', 'samples' => 2,
        ])['status']);
        $this->assertSame('unable', PerformerIdentityCheck::normalize([
            'status' => 'likely_match', 'reason' => 'mixed_evidence', 'samples' => 6,
        ])['status']);
    }

    public function test_oca_live_review_uses_the_saved_video_state_without_exposing_face_metadata(): void
    {
        $assessment = [
            'video_status' => 'AI Review Pending',
            'video_duration_seconds' => '18.03',
            'video_findings' => [
                'discipline' => 'Dance', 'aiScoringStatus' => 'Pending',
                'performerIdentityReference' => 'private-photo-hash',
                'performerIdentityConsentVideo' => 'private-consent-hash',
                'performerIdentity' => ['status' => 'pending'],
                'performerIdentityReviewedBy' => 4,
                'performerIdentityReferencePath' => 'performer-references/private',
                'performerIdentityOriginalReference' => 'original-photo-hash',
            ],
        ];
        $review = AuditionIntelligenceService::ocaVideoReview($assessment, 'APP-2026-999', 12, 1, null);

        $this->assertSame('AI Review Pending', $review['videoStatus']);
        $this->assertSame(18.03, $review['videoDuration']);
        $this->assertSame(['discipline' => 'Dance', 'aiScoringStatus' => 'Pending'], $review['videoFindings']);
        $this->assertSame([], $review['supportedScores']);
        $this->assertNull($review['performerIdentity']);
    }

    public function test_a_private_reference_is_bound_to_the_consented_video_and_revision(): void
    {
        config(['artemis.audition_intelligence.performer_identity_student_opt_in' => true]);
        $disk = Storage::fake('local');
        $path = 'performer-references/APP-2026-044/1/'.str_repeat('a', 40).'.png';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jEccAAAAASUVORK5CYII=');
        $disk->put($path, $png);
        $findings = [
            'discipline' => 'Dance',
            'submittedSha256' => str_repeat('b', 64),
            'performerIdentityConsentVideo' => str_repeat('b', 64),
            'performerIdentityReferencePath' => $path,
            'performerIdentityReference' => hash('sha256', $png),
        ];

        $this->assertSame($findings['performerIdentityReference'],
            PerformerIdentityCheck::consentedPhoto(8, null, $findings, 'APP-2026-044', 1)['digest']);
        $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, null, $findings, 'APP-2026-044', 2));
        $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, null, $findings, 'APP-2026-043', 1));
        $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, null,
            array_replace($findings, ['submittedSha256' => str_repeat('c', 64)]), 'APP-2026-044', 1));

        $disk->put($path, $png."\n");
        $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, null, $findings, 'APP-2026-044', 1));
    }

    public function test_a_shared_legacy_image_is_not_an_identity_reference(): void
    {
        $query = Mockery::mock();
        DB::shouldReceive('table')->once()->with('performer_profiles')->andReturn($query);
        $query->shouldReceive('where')->once()->with('photo_path', 'assets/images/legacy.png')->andReturnSelf();
        $query->shouldReceive('count')->once()->andReturn(2);
        $this->assertNull(PerformerIdentityCheck::referencePhoto(8, 'assets/images/legacy.png'));
    }

    public function test_comparison_is_bound_to_the_student_upload_and_opted_in_snapshot(): void
    {
        $public = sys_get_temp_dir().'/artemis-face-test-'.Str::uuid();
        $folder = $public.'/uploads/profile_photos/8';
        mkdir($folder, 0700, true);
        $file = $folder.'/reference.png';
        // A synthetic image is sufficient to test the path, format and byte identity.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jEccAAAAASUVORK5CYII=');
        file_put_contents($file, $png);
        try {
            $this->app->usePublicPath($public);
            $path = 'uploads/profile_photos/8/reference.png';
            $photo = PerformerIdentityCheck::profilePhoto(8, $path);
            $this->assertNotNull($photo);
            $this->assertNull(PerformerIdentityCheck::profilePhoto(9, $path));
            $this->assertNull(PerformerIdentityCheck::profilePhoto(8, 'assets/images/avatar.png'));
            $findings = ['discipline' => 'Dance', 'performerIdentityReference' => $photo['digest']];
            config([
                'artemis.audition_intelligence.performer_identity_enabled' => false,
                'artemis.audition_intelligence.performer_identity_student_opt_in' => true,
                'artemis.audition_intelligence.approved_performer_rechecks' => ['APP-2026-042' => 1],
            ]);
            $original = ['discipline' => 'Dance', 'submittedSha256' => str_repeat('a', 64)];
            $optedIn = PerformerIdentityCheck::recordStudentConsent(8, $path, $original);
            $this->assertFalse(PerformerIdentityCheck::studentRequested($original));
            $this->assertFalse(PerformerIdentityCheck::studentRequested($findings));
            $this->assertSame($photo, PerformerIdentityCheck::consentedPhoto(8, $path, $optedIn));
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, array_replace($optedIn, ['submittedSha256' => str_repeat('b', 64)])));
            $this->assertSame($photo, PerformerIdentityCheck::consentedPhoto(8, $path, $findings, 'APP-2026-042', 1));
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, $findings, 'APP-2026-042', 2));
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, $findings, 'APP-2026-041', 1));
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, $findings));
            config(['artemis.audition_intelligence.performer_identity_enabled' => true]);
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, ['discipline' => 'Dance']));
            $this->assertSame($photo, PerformerIdentityCheck::consentedPhoto(8, $path, $findings));
            $this->assertSame('pending', PerformerIdentityCheck::reviewSummary(8, $path, $findings + ['aiScoringStatus' => 'Pending'])['status']);
            file_put_contents($file, $png."\n");
            $this->assertNull(PerformerIdentityCheck::consentedPhoto(8, $path, $findings));
            $this->assertSame('reference_changed', PerformerIdentityCheck::reviewSummary(8, $path, $findings)['reason']);
        } finally {
            unlink($file);
            rmdir($folder);
            rmdir(dirname($folder));
            rmdir($public.'/uploads');
            rmdir($public);
        }
    }
}
