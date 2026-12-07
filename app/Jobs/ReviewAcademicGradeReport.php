<?php

namespace App\Jobs;

use App\Services\GradeReportAiReviewer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ReviewAcademicGradeReport implements ShouldQueue
{
    public const QUEUE = 'academic-grade';

    public int $tries = 2;
    public int $timeout = 100;

    public function __construct(public int $reportId, public string $path) {}

    public function handle(GradeReportAiReviewer $reviewer): void
    {
        $report = $this->pending()->first();
        if (!$report) return;

        $path = resolve_artemis_document_path($report->grade_document_path);
        $digest = $path === null || !is_readable($path) ? false : hash_file('sha256', $path);
        if (!$digest || !hash_equals($report->grade_document_sha256, $digest)) {
            $this->save(['status' => 'manual', 'reason' => 'The stored file is missing or changed. Return the report for a fresh copy.']);
            return;
        }

        $differentAccount = DB::table('academic_monitoring_reports')
            ->where('grade_document_sha256', $digest)->where('user_id', '<>', $report->user_id)->exists();
        $import = json_decode($report->grade_import ?? '', true) ?: [];
        $result = $reviewer->review($path, [
            'academicYear' => $report->academic_year,
            'semester' => $report->semester,
            'importedSubjects' => count($import['courses'] ?? []),
            'importedGwa' => $import['gwa'] ?? null,
        ]);
        $this->save($result + ['crossAccountMatch' => $differentAccount]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->save(['status' => 'manual', 'reason' => 'AI screening could not finish. Review the original report.']);
    }

    private function save(array $result): void
    {
        $this->pending()->update([
            'grade_ai_status' => $result['status'],
            'grade_ai_findings' => json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }

    private function pending(): Builder
    {
        return DB::table('academic_monitoring_reports')->where('report_id', $this->reportId)
            ->where('grade_document_path', $this->path)->where('grade_ai_status', 'pending');
    }
}
