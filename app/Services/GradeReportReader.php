<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\UploadedFile;

final class GradeReportReader
{
    public const MANUAL_CHECK = 'Manual check';
    public const FORMAT_MATCHED = 'BatStateU format matched';
    public const PERIOD_HEADER_PATTERN = '/^\h*(FIRST\h+SEMESTER|SECOND\h+SEMESTER|SUMMER|MIDYEAR)\h+AY\h+(20\d{2})\h*[-–]\h*(20\d{2})\h*$/miu';

    public function __construct(private LocalEvidenceTextExtractor $extractor) {}

    public function read(UploadedFile $file, array $student): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (!$file->isValid() || $file->getSize() > 10 * 1024 * 1024
            || !in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)
            || !upload_content_type_ok($file->getRealPath(), $extension)) {
            throw new DomainException('Upload a valid grade report PDF, JPG, or PNG up to 10 MB.');
        }

        $document = $this->extractor->extractLocally($file->getRealPath(), $extension);
        if ($extension === 'pdf' && $document['engine'] === 'local-extraction-failed-v1') {
            throw new DomainException('This PDF could not be opened. Download a fresh copy of the report.');
        }
        $manual = ['status' => self::MANUAL_CHECK, 'periods' => []];
        // OCR can misread a digit or lose column alignment in scanned grades.
        if (in_array($document['engine'], ['local-ocr-v1', 'local-pdf-ocr-v1'], true)) {
            return $manual;
        }
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $document['text']);
        $header = mb_substr($text, 0, 2500);

        if (preg_match('/\b(?:REGISTRATION FORM|CERTIFICATE OF REGISTRATION)\b/i', $header)
            && !preg_match('/\bREPORT OF GRADES\b/i', $header)) {
            throw new DomainException('This is a registration document. Upload your Report of Grades.');
        }

        $batStateU = preg_match('/^\h*BATANGAS\h+STATE\h+UNIVERSITY\h*$/mi', $header);
        $arasof = preg_match('/\bARASOF\h*[-–]?\h*Nasugbu\h+Campus\b/iu', $header);
        $gradeTitle = preg_match('/\b(?:REPORT OF GRADES|GRADE REPORT|TRANSCRIPT OF RECORDS)\b/i', $header);
        $issuerLine = preg_match('/^\h*(?=[^\n]{5,120}$)[\pL\h.\'-]*\b(?:UNIVERSITY|COLLEGE|INSTITUTE)\b[\pL\h.\'-]*$/miu', $header);
        if ((!$batStateU && $gradeTitle && $issuerLine)
            || ($batStateU && !$arasof && preg_match('/^\h*[^\n]{3,100}\h+Campus\h*$/mi', $header))) {
            throw new DomainException('Use a grade report from BatStateU ARASOF-Nasugbu.');
        }

        $hasId = preg_match('/\bSR\h*CODE\h*:?\s*(\d{2}-\d{4,10})\b/i', $header, $id);
        if ($hasId && $id[1] !== trim((string) ($student['id_number'] ?? ''))) {
            throw new DomainException('The student number on the report does not match your ARTEMIS account.');
        }
        $hasName = preg_match('/\bFULL\h*NAME\h*:?\s*([^,\n\t]+),\h*([^\n\t]+)/i', $header, $name);
        if ($hasName && ($this->normalizeName($name[1]) !== $this->normalizeName($student['last_name'] ?? '')
            || !str_starts_with($this->normalizeName($name[2]).' ', $this->normalizeName($student['first_name'] ?? '').' '))) {
            throw new DomainException('The name on the report does not match your ARTEMIS account. Check your account details with OCA.');
        }

        if (!$batStateU || !$arasof || !$gradeTitle || !$hasId || !$hasName) {
            return $manual;
        }

        $periods = $this->readPeriods($text);

        return ['status' => self::FORMAT_MATCHED, 'periods' => $periods];
    }

    private function readPeriods(string $text): array
    {
        $blocks = preg_split(self::PERIOD_HEADER_PATTERN, $text, 31, PREG_SPLIT_DELIM_CAPTURE);
        $periods = [];
        for ($index = 1; $index + 3 < count($blocks); $index += 4) {
            [$label, $start, $end, $body] = array_slice($blocks, $index, 4);
            if ((int) $end !== (int) $start + 1) continue;

            $semester = match (strtoupper(strtok($label, " \t"))) {
                'FIRST' => '1st',
                'SECOND' => '2nd',
                default => 'Summer',
            };
            $year = $start.'-'.$end;
            $key = $year.':'.$semester;
            if (isset($periods[$key])) return [];

            preg_match('/\bTotal\h+Subjects\h*:\h*(\d{1,2})\s*GWA\h*:\h*([1-5](?:\.\d{1,4})?)\b/i', $body, $summary);
            $gwa = isset($summary[2]) && (float) $summary[2] <= 5 ? $summary[2] : null;
            $periods[$key] = [
                'academicYear' => $year,
                'semester' => $semester,
                'gwa' => $gwa,
                'courses' => $this->readCourses($body, (int) ($summary[1] ?? 0)),
            ];
        }

        return array_values($periods);
    }

    private function readCourses(string $body, int $total): array
    {
        if ($total <= 0 || $total > 30) return [];

        // Only aligned text cells are safe to import. Scans with uncertain column order stay with OCA.
        $divider = '(?:\t+| {2,})';
        $body = preg_split('/\bTotal\h+Subjects\h*:/i', $body, 2)[0];
        preg_match_all('/^\h*([A-Z][A-Z0-9 &.-]{0,15}?\h*\d{1,4}[A-Z]?)'.$divider
            .'([^\t\n]{1,180}?)'.$divider.'(\d{1,2}(?:\.\d{1,2})?)'.$divider
            .'((?:[1-5]\.\d{2}|[A-Z]{1,6})(?:\/[1-5]\.\d{2})?)(?=\h|$)[^\n]*$/mi', $body, $rows, PREG_SET_ORDER);
        if (count($rows) !== $total) return [];

        $courses = [];
        foreach ($rows as [, $code, $description, $credits, $grade]) {
            $key = strtoupper(trim(preg_replace('/\h+/', ' ', $code)));
            if (isset($courses[$key]) || (is_numeric($grade) && (float) $grade > 5)) return [];
            $courses[$key] = ['code' => $key, 'title' => trim($description), 'credits' => (float) $credits, 'grade' => strtoupper($grade)];
        }

        return array_values($courses);
    }

    private function normalizeName(string $name): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtoupper($name)));
    }
}
