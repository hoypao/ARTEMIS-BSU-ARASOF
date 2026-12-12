<?php

namespace App\Services;

use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Process;
use ZipArchive;

/** Prefer local extraction; optional Azure OCR handles unreadable scans. */
final class LocalEvidenceTextExtractor
{
    private const MAX_SCAN_PAGES = 5;
    private const MIN_OCR_CONFIDENCE = 65;
    private const PDF_OCR_TIMEOUT = 20;

    public function extract(string $path): array
    {
        $local = $this->extractLocally($path);
        if (trim($local['text']) !== '' || config('artemis.document_screening.ocr_provider', 'local') !== 'azure') return $local;
        $cloud = app(AzureDocumentReader::class)->extract($path);
        return $cloud ?? ($local + ['cloudOcrStatus' => 'Unavailable']);
    }

    public function extractGradeReport(string $path, ?string $extension = null): array
    {
        $extension ??= strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png'], true) || !function_exists('imagecreatetruecolor') || !is_file((string) config('artemis.document_screening.tesseract_path'))) {
            return $this->extractLocally($path, $extension);
        }

        // A small copy estimates the lighting across the sheet. Removing that
        // background helps OCR read printed numbers under shadows and creases.
        $size = @getimagesize($path);
        if (!$size || $size[0] * $size[1] > 12_000_000) {
            return $this->extractLocally($path, $extension);
        }
        $image = $extension === 'png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if (!$image) return $this->extractLocally($path, $extension);

        $sizeLimit = min(1, 1800 / max($size[0], $size[1]));
        $image = imagescale($image, max(1, (int) round($size[0] * $sizeLimit)), -1);
        if (!$image) return $this->extractLocally($path, $extension);
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        $width = imagesx($image);
        $height = imagesy($image);
        $background = imagecreatetruecolor(max(1, (int) ceil($width / 12)), max(1, (int) ceil($height / 12)));
        imagecopyresampled($background, $image, 0, 0, 0, 0, imagesx($background), imagesy($background), $width, $height);
        imagefilter($background, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($background, IMG_FILTER_GAUSSIAN_BLUR);
        $background = imagescale($background, $width, $height, IMG_BILINEAR_FIXED);
        if (!$background) return $this->extractLocally($path, $extension);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $ink = (imagecolorat($background, $x, $y) & 255) - (imagecolorat($image, $x, $y) & 255);
                imagesetpixel($image, $x, $y, $ink > 31 ? 0 : 0xFFFFFF);
            }
        }
        $temporary = tempnam(sys_get_temp_dir(), 'artemis-grade-');
        if ($temporary === false) return $this->extractLocally($path, $extension);

        try {
            if (imagepng($image, $temporary)) {
                $result = $this->readScan($temporary);
                if ($result['text'] !== '') return $result;
            }
        } finally {
            unlink($temporary);
        }

        return $this->extractLocally($path, $extension);
    }

    public function extractLocally(string $path, ?string $extension = null): array
    {
        if (!is_readable($path) || filesize($path) > 10 * 1024 * 1024) {
            return ['text' => '', 'engine' => 'local-unreadable-v1'];
        }

        $ext = $extension ?? strtolower(pathinfo($path, PATHINFO_EXTENSION));
        try {
            if ($ext === 'pdf') {
                $binary = trim((string) config('artemis.audition_intelligence.pdftotext_path', ''));
                if ($binary !== '' && is_file($binary)) {
                    $text = $this->run([$binary, '-layout', $path, '-']);
                    if ($text !== null && trim($text) !== '') return $this->result($text, 'local-pdftotext-v1');
                }
                $config = new Config();
                $config->setRetainImageContent(false);
                $config->setDecodeMemoryLimit(16 * 1024 * 1024);
                $text = (new Parser([], $config))->parseFile($path)->getText();
                return trim($text) !== ''
                    ? $this->result($text, 'local-php-pdf-v1')
                    : $this->readScannedPdf($path);
            }
            if ($ext === 'docx') {
                $zip = new ZipArchive();
                if ($zip->open($path) === true) {
                    try {
                        $stat = $zip->statName('word/document.xml');
                        $xml = $stat && $stat['size'] <= 5 * 1024 * 1024 ? $zip->getFromName('word/document.xml') : false;
                        if (is_string($xml)) {
                            $xml = str_replace(['</w:p>', '</w:tr>', '<w:tab/>'], ["\n", "\n", "\t"], $xml);
                            return $this->result(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8'), 'local-docx-v1');
                        }
                    } finally {
                        $zip->close();
                    }
                }
            }
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return $this->readScan($path);
            }
        } catch (\Throwable) {
            // Invalid, encrypted, or unsupported evidence remains a human review task.
            return ['text' => '', 'engine' => 'local-extraction-failed-v1'];
        }

        return ['text' => '', 'engine' => 'local-structural-v1'];
    }

    private function readScannedPdf(string $path): array
    {
        $renderer = trim((string) config('artemis.document_screening.pdftoppm_path', ''));
        $ocr = trim((string) config('artemis.document_screening.tesseract_path', ''));
        if (!is_file($renderer) || !is_file($ocr)) {
            return $this->manualReview('Local OCR for scanned PDFs is unavailable.', 'local-ocr-unavailable-v1');
        }

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'artemis-ocr-'.bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700)) {
            return $this->manualReview('The PDF could not be prepared for OCR.', 'local-ocr-unavailable-v1');
        }

        try {
            $deadline = hrtime(true) + self::PDF_OCR_TIMEOUT * 1_000_000_000;
            $rendered = $this->run([$renderer, '-l', (string) (self::MAX_SCAN_PAGES + 1), '-scale-to', '2000', '-gray', '-png', $path, $directory.DIRECTORY_SEPARATOR.'page']);
            $pages = glob($directory.DIRECTORY_SEPARATOR.'page-*.png') ?: [];
            if (count($pages) > self::MAX_SCAN_PAGES) {
                return $this->manualReview('This scan exceeds the five-page OCR limit.', 'local-ocr-page-limit-v1');
            }
            if ($rendered === null || $pages === []) {
                return $this->manualReview('The PDF pages could not be read for OCR.', 'local-ocr-unavailable-v1');
            }

            $text = [];
            foreach ($pages as $index => $page) {
                $remaining = ($deadline - hrtime(true)) / 1_000_000_000;
                if ($remaining <= 0) {
                    return $this->manualReview('The scan took too long to process.', 'local-ocr-unavailable-v1');
                }
                $result = $this->readScan($page, min(8, $remaining));
                if (isset($result['manualReviewReason'])) {
                    $pageNumber = $index + 1;
                    return $this->manualReview("Page {$pageNumber} needs checking. ".$result['manualReviewReason'], $result['engine']);
                }
                $text[] = $result['text'];
            }

            return $this->result(implode("\n\n", $text), 'local-pdf-ocr-v1');
        } finally {
            foreach (glob($directory.DIRECTORY_SEPARATOR.'page-*.png') ?: [] as $page) {
                unlink($page);
            }
            rmdir($directory);
        }
    }

    private function readScan(string $path, float $timeout = 8): array
    {
        $binary = trim((string) config('artemis.document_screening.tesseract_path', ''));
        $tsv = is_file($binary) ? $this->run([$binary, $path, 'stdout', '-l', 'eng', 'tsv'], $timeout) : null;
        if ($tsv === null) {
            return $this->manualReview('Local OCR could not process this scan.', 'local-ocr-unavailable-v1');
        }

        $lines = [];
        $confidence = 0.0;
        $words = 0;
        foreach (explode("\n", $tsv) as $row) {
            $fields = explode("\t", rtrim($row, "\r"), 12);
            if (count($fields) !== 12 || $fields[0] !== '5' || $fields[11] === '' || (float) $fields[10] < 0) {
                continue;
            }

            $line = implode(':', array_slice($fields, 1, 4));
            $lines[$line][] = $fields[11];
            $confidence += (float) $fields[10];
            $words++;
        }

        if ($words === 0 || $confidence / $words < self::MIN_OCR_CONFIDENCE) {
            return $this->manualReview('The scan was too unclear for reliable text recognition.', 'local-ocr-low-confidence-v1');
        }

        return $this->result(implode("\n", array_map(fn ($line) => implode(' ', $line), $lines)), 'local-ocr-v1');
    }

    private function manualReview(string $reason, string $engine): array
    {
        return ['text' => '', 'engine' => $engine, 'manualReviewReason' => $reason];
    }

    private function run(array $arguments, float $timeout = 15): ?string
    {
        try {
            $process = new Process($arguments);
            $process->setTimeout($timeout);
            $process->run();
            return $process->isSuccessful() ? $process->getOutput() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function result(string $text, string $engine): array
    {
        return ['text' => mb_substr($text, 0, 50000), 'engine' => $engine];
    }
}
