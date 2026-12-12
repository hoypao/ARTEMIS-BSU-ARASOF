<?php

namespace Tests\Unit;

use App\Services\AuditionDriveVideo;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class AuditionDriveVideoTest extends TestCase
{
    private const ENDPOINT = 'https://drive.usercontent.google.com/download';
    private const LINK = 'https://drive.google.com/file/d/ArtemisTestClip/view?resourcekey=0-resource';

    public function test_preview_uses_only_the_shared_drive_file_and_its_resource_key(): void
    {
        $this->assertSame(
            'https://drive.google.com/file/d/ArtemisTestClip/preview?resourcekey=0-resource',
            AuditionDriveVideo::previewUrl(self::LINK.'&usp=sharing')
        );
        $this->assertNull(AuditionDriveVideo::previewUrl('https://drive.google.com/drive/folders/abc'));
        $this->assertNull(AuditionDriveVideo::previewUrl('https://drive.google.com.example/file/d/abc/view'));
    }

    public function test_downloads_the_shared_video_and_preserves_its_resource_key(): void
    {
        $video = pack('Na4a4Na4', 20, 'ftyp', 'mp42', 0, 'mp42');
        Http::preventStrayRequests();
        Http::fake([self::ENDPOINT.'*' => Http::response($video, 200, ['Content-Type' => 'video/mp4'])]);

        $result = app(AuditionDriveVideo::class)->download(self::LINK, 100);
        try {
            $this->assertSame('mp4', $result['extension']);
            $this->assertSame($video, stream_get_contents($result['stream']));
            Http::assertSent(fn ($request) => str_contains($request->url(), 'id=ArtemisTestClip')
                && str_contains($request->url(), 'resourcekey=0-resource'));
        } finally {
            fclose($result['stream']);
        }
        $this->assertFileDoesNotExist($result['path']);
    }

    public function test_rejects_a_drive_sign_in_page_without_following_it(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::ENDPOINT.'*' => Http::response('', 302, ['Location' => 'https://accounts.google.com/'])]);
        $this->expectExceptionMessage('Use a link that allows downloads without signing in');

        app(AuditionDriveVideo::class)->download(self::LINK, 100);
    }

    public function test_enforces_the_byte_limit_even_without_a_content_length_header(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::ENDPOINT.'*' => Http::response(str_repeat('x', 100), 200, ['Content-Type' => 'video/mp4'])]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds the 100 MB limit');

        app(AuditionDriveVideo::class)->download(self::LINK, 99);
    }
}
