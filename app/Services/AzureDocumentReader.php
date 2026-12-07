<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Optional OCR only. This service never declares a document authentic. */
final class AzureDocumentReader
{
    public function extract(string $path): ?array
    {
        $settings = 'artemis.document_screening.';
        $endpoint = rtrim(trim((string) config($settings.'azure_endpoint', '')), '/');
        $key = trim((string) config($settings.'azure_key', ''));
        $model = trim((string) config($settings.'azure_model', 'prebuilt-layout'));
        if (config($settings.'ocr_provider', 'local') !== 'azure' || $key === ''
            || !preg_match('~^https://[a-z0-9-]+\.(?:cognitiveservices\.azure\.com|api\.cognitive\.microsoft\.com)$~i', $endpoint)
            || !in_array($model, ['prebuilt-read', 'prebuilt-layout'], true)
            || !is_readable($path) || filesize($path) > 10 * 1024 * 1024
            || !in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'bmp', 'tif', 'tiff'], true)) {
            return null;
        }

        try {
            $bytes = file_get_contents($path);
            if ($bytes === false || $bytes === '') return null;
            $request = fn () => Http::connectTimeout(5)->timeout(20)->withoutRedirecting()
                ->withHeaders(['Ocp-Apim-Subscription-Key' => $key]);
            $response = $request()->post($endpoint.'/documentintelligence/documentModels/'.$model.':analyze?_overload=analyzeDocument&api-version=2024-11-30', [
                'base64Source' => base64_encode($bytes),
            ]);
            if ($response->status() !== 202) return null;
            $operation = $response->header('Operation-Location');
            // Never forward the credential to a response-supplied foreign host.
            if (!is_string($operation) || !str_starts_with($operation, $endpoint.'/documentintelligence/')) return null;
            $attempts = max(1, min(20, (int) config($settings.'azure_poll_attempts', 15)));
            $delay = max(0, min(2000, (int) config($settings.'azure_poll_interval_ms', 1000)));
            $deadline = microtime(true) + 60;
            for ($i = 0; $i < $attempts && microtime(true) < $deadline; $i++) {
                if ($delay) usleep($delay * 1000);
                $result = $request()->get($operation);
                if (!$result->successful()) return null;
                $status = $result->json('status');
                if ($status === 'failed' || $status === 'canceled') return null;
                if ($status !== 'succeeded') continue;
                $text = $result->json('analyzeResult.content');
                if (!is_string($text) || trim($text) === '') return null;
                return ['text' => mb_substr($text, 0, 50000), 'engine' => 'azure-document-'.$model.'-2024-11-30'];
            }
        } catch (\Throwable) {
            // No document contents, credentials, or provider error bodies are logged.
        }
        return null;
    }
}
