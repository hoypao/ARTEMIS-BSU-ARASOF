<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\UploadedFile;

final class GradeReportReader
{
    public const MANUAL_CHECK = 'Manual check';
    public const FORMAT_MATCHED = 'BatStateU format matched';

    public const FLAGGED = 'Discrepancies found';
    public const GWA_PATTERN = '/\bGWA\b\h*\)?\h*[:;|.]?\s*([1-5](?:[.,]\d{1,4})?)\b(?![.,]\d)/iu';

    public const PERIOD_HEADER_PATTERN = '/^\h*(FIRST\h+SEMESTER|SECOND\h+SEMESTER|SUMMER|MIDYEAR)\h+AY\h+(20\d{2})\h*[-–]\h*(20\d{2})\h*$/miu';

    public function __construct(
        private LocalEvidenceTextExtractor $extractor,
        private GradeReportAiReviewer $reviewer,
    ) {}

    public function read(UploadedFile $file, array $student): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (!$file->isValid() || $file->getSize() > 10 * 1024 * 1024
            || !in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)
            || !upload_content_type_ok($file->getRealPath(), $extension)) {
            throw new DomainException('Upload a valid grade report PDF, JPG, or PNG up to 10 MB.');
        }

        $document = $this->extractor->extractGradeReport($file->getRealPath(), $extension);
        if ($extension === 'pdf' && $document['engine'] === 'local-extraction-failed-v1') {
            throw new DomainException('This PDF could not be opened. Download a fresh copy of the report.');
        }

        $scanned = in_array($document['engine'], ['local-ocr-v1', 'local-pdf-ocr-v1'], true);
        $manual = [
            'status' => self::MANUAL_CHECK,
            'periods' => [],
            'message' => 'Some details could not be read reliably. Try a clearer copy or enter the semester details for OCA review.',
        ];
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $document['text']);
        $header = preg_split(self::PERIOD_HEADER_PATTERN, mb_substr($text, 0, 2500), 2)[0];
        $header = preg_split('/\b(?:[CG]OURSE\h+CODE|TOTAL\h+SUBJECTS)\b/i', $header, 2)[0];
        $studentCopy = preg_match('/\bSTUDENT(?:[’\x27]?S)?\h+COPY\h+OF\h+GRADES\b/iu', $header);
        $gradeTitle = $studentCopy || preg_match('/\b(?:REPORT OF GRADES|GRADE REPORT|TRANSCRIPT OF RECORDS)\b/i', $header);

        if (preg_match('/\b(?:REGISTRATION FORM|CERTIFICATE OF REGISTRATION)\b/i', $header) && !$gradeTitle) {
            throw new DomainException('This is a registration document. Upload your Report of Grades.');
        }

        $batStateU = preg_match('/\bBATANGAS\h+STATE\h+UNIVERSITY\b/i', $header);
        $arasof = preg_match('/\bARASOF\h*[-–]?\h*Nasugbu\h+Campus\b/iu', $header);
        if ($scanned && !$arasof && preg_match('/\bARASOF\h*[-–]?\h*([A-Z]{6,8})\h+Campus\b/iu', $header, $campus)) {
            $arasof = levenshtein(strtolower($campus[1]), 'nasugbu') <= 1;
        }
        $firstLines = implode("\n", array_slice(preg_split('/\R/u', trim($header), -1, PREG_SPLIT_NO_EMPTY), 0, 6));
        $issuerLine = preg_match('/^\h*(?=[^\n]{5,120}$)[\pL\h.\'-]*\b(?:UNIVERSITY|COLLEGE|INSTITUTE)\b[\pL\h.\'-]*$/miu', $firstLines);
        if ((!$batStateU && $gradeTitle && $issuerLine)
            || ($batStateU && !$arasof && preg_match('/^\h*[^\n]{3,100}\h+Campus\h*$/mi', $firstLines))) {
            throw new DomainException('Use a grade report from BatStateU ARASOF-Nasugbu.');
        }

        $hasId = preg_match('/\bSR\h*CODE\h*[:;]?\h*(\d{2}-\d{4,10})\b/i', $header, $id);
        $studentNumber = trim((string) ($student['id_number'] ?? ''));
        $hasName = preg_match('/\bFULL\h*NAME\h*[:;]?\h*([^,\n\t:;]+),\h*([^\n\t]+)/i', $header, $name);
        $firstName = $this->normalizeName($student['first_name'] ?? '');
        $lastName = $this->normalizeName($student['last_name'] ?? '');
        $canCompareName = $hasName && $firstName !== '' && $lastName !== '';
        $nameMatches = $canCompareName && $this->normalizeName($name[1]) === $lastName
            && str_starts_with($this->normalizeName($name[2]).' ', $firstName.' ');
        if ($hasId && $studentNumber !== '' && $id[1] !== $studentNumber) {
            if ($scanned && $nameMatches) {
                $manual['message'] = 'The student number read from the photo could not be matched. Upload a clearer copy or send it to OCA for identity review.';
                return $manual;
            }
            throw new DomainException('The student number on the report does not match your ARTEMIS account.');
        }
        if ($canCompareName && !$nameMatches) {
            if ($scanned) {
                $manual['message'] = 'The name read from the photo could not be matched. Upload a clearer copy or send it to OCA for identity review.';
                return $manual;
            }
            throw new DomainException('The name on the report does not match your ARTEMIS account. Check your account details with OCA.');
        }

        if (!$batStateU || !$arasof || !$gradeTitle || !$hasId || $studentNumber === '' || !$nameMatches) {
            return $manual;
        }

        $periods = $this->readPeriods($text);
        $photo = in_array($extension, ['jpg', 'jpeg', 'png'], true) ? $file->getRealPath() : null;
        if (!$periods && $studentCopy && ($period = $this->readStudentCopy($text, $header, $photo))) {
            $periods[] = $period;
        }
        if (!$periods) return $manual;

        $hasFlags = collect($periods)->contains(fn (array $period) => !empty($period['checks']));
        return ['status' => $hasFlags ? self::FLAGGED : self::FORMAT_MATCHED, 'periods' => $periods];
    }

    private function readStudentCopy(string $text, string $header, ?string $photo): ?array
    {
        if (!preg_match('/\bACADEMIC\h+YEAR\h*[:;]?\h*(20\d{2})\h*[-–]\h*(20\d{2})\b/i', $header, $year)
            || (int) $year[2] !== (int) $year[1] + 1
            || !preg_match('/\bSEMESTER\h*[:;]?\h*(FIRST|SECOND|SUMMER|MIDYEAR|1ST|2ND)\b/i', $header, $semester)) {
            return null;
        }

        $text = preg_replace('/\h*\|\h*/u', ' ', $text);
        preg_match('/\bTotal\h+(?:no\.?\h+of\h+)?[CG]ourses?\b\h*[:.]?\s*(\d{1,2})\b/i', $text, $courseCount);
        preg_match('/\bTotal\h+(?:no\.?\h+of\h+)?Units\b\h*[:.]?\s*(\d{1,3}(?:\.\d{1,2})?)\b/i', $text, $unitCount);
        preg_match(self::GWA_PATTERN, $text, $summary);
        $gwa = str_replace(',', '.', $summary[1] ?? '');
        $gwa = $gwa !== '' && (float) $gwa <= 5 ? $gwa : null;
        $courses = $this->readCopyCourses($text);
        $total = (int) ($courseCount[1] ?? 0);
        $printedUnits = (float) ($unitCount[1] ?? 0);
        $checks = [];
        $visionImported = false;
        if ($photo && $total >= 1 && $total <= 30 && count($courses) !== $total && $gwa !== null && $printedUnits > 0) {
            $courses = $this->reconcilePhotoCourses($this->reviewer->readPhotoCourses($photo), $text, $total, $printedUnits, $gwa);
            $visionImported = (bool) $courses;
        }

        if ($total < 1 || $total > 30 || count($courses) !== $total) {
            $courses = [];
            $checks[] = 'The full course table could not be read reliably. Compare the grades with the original file.';
        } elseif ($printedUnits > 0 && abs(array_sum(array_column($courses, 'credits')) - $printedUnits) > 0.01) {
            $checks[] = 'The course units do not add up to the total units printed on the report.';
        }

        // Special marks can change the units included in an official average.
        if ($courses && $gwa !== null && collect($courses)->every(fn (array $course) => $course['credits'] > 0 && is_numeric($course['grade']))) {
            if (!$this->averageMatches($courses, $gwa)) {
                $checks[] = 'The printed GWA differs from the average calculated from the listed grades and units.';
            }
        }

        return [
            'academicYear' => $year[1].'-'.$year[2],
            'semester' => match (strtoupper($semester[1])) {
                'FIRST', '1ST' => '1st',
                'SECOND', '2ND' => '2nd',
                default => 'Summer',
            },
            'gwa' => $gwa,
            'courses' => $courses,
            'checks' => $checks,
            'visionImported' => $visionImported,
        ];
    }

    private function reconcilePhotoCourses(array $rows, string $ocr, int $total, float $units, string $gwa): array
    {
        if (count($rows) !== $total) return [];

        $courses = [];
        $corroborated = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['code'] ?? null) || !is_string($row['title'] ?? null)
                || !is_numeric($row['units'] ?? null) || !is_string($row['grade'] ?? null)) return [];

            $code = strtoupper(trim(preg_replace('/\h+/', ' ', $row['code'])));
            $title = trim($row['title']);
            $credits = (float) $row['units'];
            $grade = str_replace(',', '.', trim($row['grade']));
            if (!preg_match('/^[A-Z][A-Z0-9&.-]{0,10} ?\d{1,4}[A-Z]?$/D', $code) || isset($courses[$code])
                || mb_strlen($title) < 2 || mb_strlen($title) > 150 || preg_match('/[\r\n]/', $title)
                || $credits <= 0 || $credits > 30 || !preg_match('/^[1-5]\.\d{2}$/D', $grade) || (float) $grade > 5) return [];

            $codePattern = str_replace(' ', '\h*', preg_quote($code, '/'));
            $gradePattern = str_replace('\.', '[.,]', preg_quote($grade, '/'));
            if (preg_match('/\b'.$codePattern.'\b[^\n]{2,180}\h+'.$gradePattern.'(?!\d)/i', $ocr)) $corroborated++;
            $courses[$code] = ['code' => $code, 'title' => $title, 'credits' => $credits, 'grade' => $grade];
        }

        // Require independent OCR row matches as well as the printed totals.
        if ($corroborated < min(2, $total) || abs(array_sum(array_column($courses, 'credits')) - $units) > 0.01
            || !$this->averageMatches($courses, $gwa)) return [];

        return array_values($courses);
    }

    private function averageMatches(array $courses, string $gwa): bool
    {
        $units = array_sum(array_column($courses, 'credits'));
        $weighted = array_sum(array_map(fn (array $course) => $course['credits'] * (float) $course['grade'], $courses)) / $units;
        $precision = max(0, strlen(strstr($gwa, '.') ?: '') - 1);

        return abs(round($weighted, $precision) - (float) $gwa) <= 0.00001;
    }

    private function readCopyCourses(string $text): array
    {
        $table = preg_split('/\b(?:NOTHING\h+FOLLOWS|TOTAL\h+(?:NO\.?\h+OF\h+)?[CG]OURSES?)\b/i', $text, 2)[0];
        $grade = '(?:[1-5][.,]\d{2}|INC|DRP|DROPPED|WITHDRAWN|PASSED|FAILED|PASS|FAIL)(?:\/[1-5][.,]\d{2})?';
        preg_match_all('/^\h*(?:\d{1,2}[.)]?\h+)?([A-Z][A-Z0-9&.-]{0,10}\h*\d{1,4}[A-Z]?)\h+([^\n]{2,150}?)\h+(\d{1,2}(?:\.\d{1,2})?)\h+('.$grade.')(?=[\h),;]|$)[^\n]*$/mi', $table, $rows, PREG_SET_ORDER);
        $courses = [];
        foreach ($rows as [, $code, $description, $credits, $value]) {
            $code = strtoupper(trim(preg_replace('/\h+/', ' ', $code)));
            $value = strtoupper(str_replace(',', '.', $value));
            if (isset($courses[$code]) || (is_numeric($value) && (float) $value > 5)) return [];
            $courses[$code] = ['code' => $code, 'title' => trim($description), 'credits' => (float) $credits, 'grade' => $value];
        }

        return array_values($courses);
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
