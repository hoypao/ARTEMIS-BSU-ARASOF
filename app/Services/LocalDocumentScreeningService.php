<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class LocalDocumentScreeningService
{
    public const PERFORMER_RESUME = 'Unstructured Performer Résumé';

    public static function supports(array $document): bool
    {
        $mime = strtolower(trim((string) ($document['file_type'] ?? '')));
        $label = strtolower((string) ($document['document_type'] ?? ''));

        if (str_starts_with($mime, 'video/') || preg_match('/\b(?:audition|performance) video\b/', $label)) {
            return false;
        }

        foreach (['file_name', 'file_path'] as $field) {
            $extension = strtolower(pathinfo($document[$field] ?? '', PATHINFO_EXTENSION));
            if (in_array($extension, ['mp4', 'mov', 'webm', 'm4v'], true)) {
                return false;
            }
        }
        return true;
    }

    public function screen(array $document, array $student, \PDO $pdo): array
    {
        $path = resolve_artemis_document_path((string) $document['file_path']);
        $signals = [];
        $risk = 0;

        if ($path === null || !is_readable($path)) {
            return $this->result('Possible inconsistency detected', 100, [['level' => 'risk', 'message' => 'The stored document file is missing or unreadable.']], '', 'local-structural-v1');
        }

        $hash = hash_file('sha256', $path) ?: '';
        $signals[] = ['level' => 'info', 'message' => 'A SHA-256 fingerprint was generated for duplicate and integrity checks.'];

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM document_screenings ds JOIN application_documents ad ON ad.document_id=ds.document_id JOIN applications a ON a.application_id=ad.application_id WHERE ds.file_sha256=:hash AND a.user_id<>:uid');
        $stmt->execute(['hash' => $hash, 'uid' => $student['user_id']]);
        if ((int) $stmt->fetchColumn() > 0 && $hash !== '') {
            $risk += $document['document_type'] === self::PERFORMER_RESUME ? 100 : 55;
            $signals[] = [
                'level' => 'risk',
                'code' => 'cross_student_duplicate',
                'message' => 'The exact same file is attached to another student account.',
            ];
        } else {
            $signals[] = ['level' => 'pass', 'message' => 'No cross-student duplicate was found among previously screened documents.'];
        }

        $size = filesize($path) ?: 0;
        if ($size < 1024) {
            $risk += 30;
            $signals[] = ['level' => 'risk', 'message' => 'The file is unusually small and may be incomplete.'];
        } else {
            $signals[] = ['level' => 'pass', 'message' => 'The file has a plausible non-empty size.'];
        }

        $extraction = app(LocalEvidenceTextExtractor::class)->extract($path);
        $ocr = $extraction['text'];
        $engine = $extraction['engine'];
        if (str_starts_with($engine, 'azure-document-')) {
            $signals[] = ['level' => 'info', 'message' => 'Azure Document Intelligence extracted document text. OCR does not establish authenticity.'];
        } elseif (isset($extraction['cloudOcrStatus'])) {
            $signals[] = ['level' => 'info', 'message' => 'Cloud OCR was unavailable or the file format was unsupported; local extraction or manual verification is used.'];
        }
        if (trim($ocr) === '') {
            array_unshift($signals, [
                'level' => 'unknown',
                'code' => 'manual_document_review',
                'message' => ($extraction['manualReviewReason'] ?? 'No readable document text was available.').' Open the original file to verify it.',
            ]);
        } else {
            if (in_array($engine, ['local-ocr-v1', 'local-pdf-ocr-v1'], true)) {
                $signals[] = ['level' => 'info', 'message' => 'Local OCR read the scan. Compare the details with the original document.'];
            }
            $haystack = ' '.$this->normalizeIdentityText($ocr).' ';
            $firstName = $this->normalizeIdentityText((string) $student['first_name']);
            $lastName = $this->normalizeIdentityText((string) $student['last_name']);
            $id = $this->normalizeIdentityText((string) ($student['id_number'] ?? ''));
            $nameFound = $firstName !== '' && $lastName !== '' && str_contains($haystack, ' '.$firstName.' '.$lastName.' ');
            $idFound = $id !== '' && str_contains($haystack, ' '.$id.' ');
            if ($nameFound) {
                $signals[] = [
                    'level' => 'pass',
                    'code' => 'applicant_name_matched',
                    'message' => 'The applicant’s full name was found in the document text.',
                ];
            } elseif ($idFound) {
                $signals[] = ['level' => 'unknown', 'message' => 'The student ID matched. Check the applicant’s full name manually.'];
            } else {
                $risk += 20;
                $signals[] = [
                    'level' => 'unknown',
                    'code' => 'applicant_details_unconfirmed',
                    'message' => 'The document text could not confirm the applicant’s name or student ID. Compare the original file with the application and request a corrected copy if needed.',
                ];
            }

            $ai = $this->analyzeWithLocalModel($ocr, (string) $document['document_type']);
            if ($ai !== null) {
                $engine .= '+ollama';
                $risk += $ai['riskDelta'];
                foreach ($ai['findings'] as $finding) $signals[] = $finding;
            } else {
                $signals[] = ['level' => 'info', 'message' => 'Local AI analysis is disabled or unavailable; no AI authenticity inference was used.'];
            }
        }

        $verdict = $risk >= 50 ? 'Possible inconsistency detected' : 'Needs Manual Verification';
        return $this->result($verdict, min(100, $risk), $signals, $hash, $engine);
    }

    private function normalizeIdentityText(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower($text)) ?? '');
    }

    private function analyzeWithLocalModel(string $text, string $documentType): ?array
    {
        if (!config('artemis.document_screening.ollama_enabled', false)) return null;
        $endpoint = rtrim((string) config('artemis.document_screening.ollama_url', 'http://127.0.0.1:11434'), '/');
        $model = trim((string) config('artemis.document_screening.ollama_model', ''));
        if ($model === '') return null;
        $schema = ['type' => 'object', 'properties' => ['riskDelta' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 30], 'findings' => ['type' => 'array', 'maxItems' => 4, 'items' => ['type' => 'object', 'properties' => ['level' => ['type' => 'string', 'enum' => ['pass','unknown','risk']], 'message' => ['type' => 'string']], 'required' => ['level','message']]]], 'required' => ['riskDelta','findings']];
        $prompt = "Act only as an advisory school-document consistency screener. Do not claim authenticity or forgery. Review OCR text for internal inconsistencies, missing expected identifiers, or suspicious wording. Document type: {$documentType}. OCR text:\n".mb_substr($text, 0, 12000);
        try {
            $response = Http::timeout(45)->post($endpoint.'/api/generate', ['model' => $model, 'prompt' => $prompt, 'stream' => false, 'format' => $schema, 'options' => ['temperature' => 0]]);
            if (!$response->successful()) return null;
            $parsed = json_decode((string) $response->json('response'), true);
            if (!is_array($parsed) || !isset($parsed['riskDelta'], $parsed['findings']) || !is_array($parsed['findings'])) return null;
            return ['riskDelta' => max(0, min(30, (int) $parsed['riskDelta'])), 'findings' => array_slice(array_values(array_filter($parsed['findings'], fn ($f) => is_array($f) && isset($f['level'], $f['message']) && in_array($f['level'], ['pass','unknown','risk'], true))), 0, 4)];
        } catch (\Throwable) {
            return null;
        }
    }

    private function result(string $verdict, int $risk, array $signals, string $hash, string $engine): array
    {
        return compact('verdict', 'risk', 'signals', 'hash', 'engine');
    }
}
