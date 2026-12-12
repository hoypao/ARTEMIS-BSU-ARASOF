<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class AuditionDriveVideo
{
    private const DOWNLOAD_URL = 'https://drive.usercontent.google.com/download';

    public static function previewUrl(mixed $link): ?string
    {
        $file = is_string($link) ? self::sharedFile($link) : null;
        if ($file === null) {
            return null;
        }

        return 'https://drive.google.com/file/d/'.$file['id'].'/preview'
            .(isset($file['resourcekey']) ? '?resourcekey='.$file['resourcekey'] : '');
    }

    /** @return array{id: string, resourcekey?: string}|null */
    private static function sharedFile(string $link): ?array
    {
        if (!preg_match('~\Ahttps://drive\.google\.com/file/d/([A-Za-z0-9_-]+)/view(?:\?([A-Za-z0-9_=&%-]{1,300}))?\z~D', $link, $match)) {
            return null;
        }

        $file = ['id' => $match[1]];
        parse_str($match[2] ?? '', $sharing);
        if (is_string($sharing['resourcekey'] ?? null) && preg_match('/\A[A-Za-z0-9_-]+\z/', $sharing['resourcekey'])) {
            $file['resourcekey'] = $sharing['resourcekey'];
        }

        return $file;
    }

    /** @return array{stream: resource, path: string, extension: string} */
    public function download(string $link, int $maxBytes): array
    {
        $sharedFile = self::sharedFile($link);
        if ($sharedFile === null) {
            throw new RuntimeException('Use the Google Drive file link for the submitted video.');
        }

        $query = $sharedFile + ['export' => 'download', 'confirm' => 't'];
        $unavailable = 'ARTEMIS could not download the Drive video. Use a link that allows downloads without signing in, or attach the video file.';
        $tooLarge = 'The Drive video exceeds the 100 MB limit.';
        try {
            $response = Http::connectTimeout(5)->timeout(30)
                ->withOptions(['stream' => true, 'read_timeout' => 8, 'allow_redirects' => false])
                ->get(self::DOWNLOAD_URL, $query);
        } catch (\Throwable $exception) {
            throw new RuntimeException($unavailable, previous: $exception);
        }

        $body = $response->toPsrResponse()->getBody();
        $file = null;
        try {
            if (!$response->ok() || preg_match('~^(?:text/|application/(?:json|xml))~i', $response->header('Content-Type'))) {
                throw new RuntimeException($unavailable);
            }
            if ((int) $response->header('Content-Length') > $maxBytes) {
                throw new RuntimeException($tooLarge);
            }

            $file = tmpfile();
            if ($file === false) throw new RuntimeException($unavailable);
            $bytes = 0;
            $deadline = microtime(true) + 30;
            while (!$body->eof()) {
                try {
                    $chunk = $body->read(65536);
                } catch (\RuntimeException $exception) {
                    throw new RuntimeException($unavailable, previous: $exception);
                }
                if (microtime(true) > $deadline || $chunk === '') throw new RuntimeException($unavailable);
                $bytes += strlen($chunk);
                if ($bytes > $maxBytes) throw new RuntimeException($tooLarge);
                if (fwrite($file, $chunk) !== strlen($chunk)) throw new RuntimeException($unavailable);
            }

            $path = stream_get_meta_data($file)['uri'];
            $extension = match ((new \finfo(FILEINFO_MIME_TYPE))->file($path)) {
                'video/mp4' => 'mp4',
                'video/quicktime' => 'mov',
                default => throw new RuntimeException('The Drive link must point to a valid MP4 or MOV video.'),
            };
            rewind($file);

            return ['stream' => $file, 'path' => $path, 'extension' => $extension];
        } catch (\Throwable $exception) {
            if (is_resource($file)) fclose($file);
            throw $exception;
        } finally {
            $body->close();
        }
    }
}
