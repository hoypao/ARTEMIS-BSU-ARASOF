<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Read-only checks; safe for the retained presentation and UAT records. */
class ArtemisHealth extends Command
{
    protected $signature = 'artemis:health {--json : Output the checks as JSON}';

    protected $description = 'Check ARTEMIS database, build, extraction, and legacy evidence gaps without changing data';

    public function handle(): int
    {
        $checks = [];
        try {
            DB::select('SELECT 1 AS connection_ok');
            $checks[] = ['check' => 'Database connection', 'status' => 'pass', 'detail' => 'Application database is reachable.'];
            $missingDecisions = DB::table('applications as a')
                ->join('application_types as t', 't.type_id', '=', 'a.type_id')
                ->whereNotIn('t.code', ['pathfit_exemption', 'appeal_admission'])
                ->whereIn('a.status', ['Approved', 'Rejected'])
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('application_decision_records as d')->whereColumn('d.application_id', 'a.application_id'))
                ->orderBy('a.application_id')->pluck('a.application_code')->all();
            $missingHistory = DB::table('admission_appeals as a')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('admission_appeal_history as h')->whereColumn('h.appeal_id', 'a.appeal_id'))
                ->orderBy('a.appeal_id')->pluck('a.appeal_id')->all();
            $checks[] = ['check' => 'Legacy application decision records', 'status' => $missingDecisions ? 'warning' : 'pass', 'detail' => count($missingDecisions).' final OCA applications have no structured decision record. Dedicated PATHFit and historical admission workflows are excluded.', 'application_codes' => $missingDecisions];
            $checks[] = ['check' => 'Legacy appeal history', 'status' => $missingHistory ? 'warning' : 'pass', 'detail' => count($missingHistory).' appeals have no history record.', 'appeal_ids' => $missingHistory];
        } catch (\Throwable) {
            $checks[] = ['check' => 'Database/schema', 'status' => 'fail', 'detail' => 'Database connection or required workflow tables are unavailable. Check the connection and migration status.'];
        }

        $locked = is_file(base_path('package-lock.json'));
        $manifestPath = public_path('build/manifest.json');
        $manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : null;
        $built = is_array($manifest) && isset($manifest['resources/css/app.css'], $manifest['resources/js/app.js']);
        if ($built) {
            foreach ($manifest as $asset) {
                if (!isset($asset['file']) || !is_file(public_path('build/'.$asset['file']))) $built = false;
            }
        }
        $checks[] = ['check' => 'Frontend build', 'status' => $locked && $built ? 'pass' : 'fail', 'detail' => $locked && $built ? 'Dependency lock and compiled assets exist.' : 'Run npm ci and npm run build.'];
        $pdf = class_exists(\Smalot\PdfParser\Parser::class);
        $checks[] = ['check' => 'Text PDF extraction', 'status' => $pdf ? 'pass' : 'fail', 'detail' => $pdf ? 'Local PHP PDF parser is available.' : 'Run composer install with PHP 8.3.'];
        $ocr = trim((string) config('artemis.document_screening.tesseract_path', ''));
        $imageOcr = is_file($ocr);
        $pdfRenderer = trim((string) config('artemis.document_screening.pdftoppm_path', ''));
        $pdfOcr = $imageOcr && is_file($pdfRenderer);
        $checks[] = ['check' => 'Image OCR', 'status' => $imageOcr ? 'pass' : 'warning', 'detail' => $imageOcr ? 'Tesseract is configured.' : 'Image evidence requires manual review until Tesseract is configured.'];
        $checks[] = ['check' => 'Scanned PDF OCR', 'status' => $pdfOcr ? 'pass' : 'warning', 'detail' => $pdfOcr ? 'Tesseract and the PDF renderer are configured.' : 'Scanned PDFs require manual review until Tesseract and a PDF renderer are configured.'];
        $checks[] = ['check' => 'Active appeal ownership', 'status' => 'pass', 'detail' => 'OCA controls review, evaluation, decision, and release. The former TAO portal is retired.'];
        $production = app()->environment('production');
        $productionReady = !config('app.debug') && str_starts_with((string) config('app.url'), 'https://') && config('session.secure') && config('artemis.recaptcha.enabled')
            && trim((string) config('artemis.recaptcha.site_key')) !== '' && trim((string) config('artemis.recaptcha.secret_key')) !== '';
        $checks[] = ['check' => 'Environment', 'status' => $production && !$productionReady ? 'fail' : ($production ? 'pass' : 'warning'), 'detail' => $production ? ($productionReady ? 'Production flags are configured; external services still need delivery checks.' : 'Production requires debug off, HTTPS, secure cookies, and configured anti-bot protection.') : 'Local presentation environment. Production deployment has separate settings.'];

        $failed = count(array_filter($checks, fn ($check) => $check['status'] === 'fail'));
        if ($this->option('json')) {
            $this->line(json_encode(['success' => $failed === 0, 'checks' => $checks], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Check', 'Status', 'Details'], array_map(fn ($check) => [$check['check'], $check['status'], $check['detail']], $checks));
            foreach ($checks as $check) {
                if (!empty($check['application_codes'])) $this->line('Applications for source-document review: '.implode(', ', $check['application_codes']));
                if (!empty($check['appeal_ids'])) $this->line('Appeal IDs for source-document review: '.implode(', ', $check['appeal_ids']));
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
