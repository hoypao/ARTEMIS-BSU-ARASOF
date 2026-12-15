<?php

namespace App\Http\Controllers;

use App\Services\AuditionIntelligenceService;
use App\Services\LocalDocumentScreeningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentScreeningController extends Controller
{
    public const PERFORMER_RESUME = LocalDocumentScreeningService::PERFORMER_RESUME;
    public const SUPPLEMENTAL_DOCUMENT = 'Corrected / Supplemental Document';

    public function screen(Request $request, LocalDocumentScreeningService $service)
    {
        $documentId = (int) $request->input('document_id', 0);
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT ad.*, a.user_id, u.first_name, u.last_name, u.id_number FROM application_documents ad JOIN applications a ON a.application_id=ad.application_id JOIN users u ON u.user_id=a.user_id WHERE ad.document_id=:id AND a.status <> \'Archived\'');
        $stmt->execute(['id' => $documentId]);
        $document = $stmt->fetch();
        if (!$document) return response()->json(['error' => 'Document not found.'], 404);

        if (!$service::supports($document)) {
            return response()->json(['error' => 'Video attachments are reviewed in the performance assessment.'], 422);
        }

        $result = $service->screen($document, $document, $pdo);
        return response()->json(['success' => true, 'screening' => $this->saveScreening($documentId, $result)]);
    }

    public function useCorrectedResume(int $documentId, AuditionIntelligenceService $intelligence, LocalDocumentScreeningService $service)
    {
        $document = DB::table('application_documents as d')
            ->join('applications as a', 'a.application_id', '=', 'd.application_id')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->join('users as u', 'u.user_id', '=', 'a.user_id')
            ->where('d.document_id', $documentId)
            ->where('t.code', 'audition_recruitment')
            ->where('a.status', '<>', 'Archived')
            ->whereNull('d.superseded_at')
            ->first(['d.application_id', 'd.file_path', 'd.document_type', 'd.file_type', 'a.user_id', 'u.first_name', 'u.last_name', 'u.id_number']);

        abort_unless($document, 404);
        abort_unless($document->document_type === self::SUPPLEMENTAL_DOCUMENT && $service::supports((array) $document), 422, 'Choose the corrected résumé from the supplemental files.');

        $path = resolve_artemis_document_path($document->file_path);
        abort_unless($path && upload_content_type_ok($path, $document->file_type), 422, 'The corrected document could not be read.');
        $screening = $service->screen([
            'file_path' => $document->file_path,
            'document_type' => self::PERFORMER_RESUME,
        ], (array) $document, getDB());

        $assessment = DB::table('audition_intelligence_assessments')->where('application_id', $document->application_id);
        $resume = null;
        if ((clone $assessment)->whereNotNull('consent_at')->exists()) {
            $categories = DB::table('talent_categories')->orderBy('name')->get(['category_id', 'name'])->map(fn ($row) => (array) $row)->all();
            $resume = $intelligence->analyzeResume($path, $categories);
        }

        return DB::transaction(function () use ($document, $documentId, $assessment, $resume, $screening) {
            $application = DB::table('applications')->where('application_id', $document->application_id)->lockForUpdate()->first(['status', 'current_stage']);
            abort_unless($application, 404);
            abort_if($application->status === 'Archived', 409, 'Archived applications are read-only.');
            $active = DB::table('application_documents')->where('application_id', $document->application_id)->whereNull('superseded_at');
            $candidate = (clone $active)->where('document_id', $documentId)->lockForUpdate()->first();
            abort_unless($candidate && $candidate->document_type === self::SUPPLEMENTAL_DOCUMENT && $candidate->file_path === $document->file_path, 409, 'The document changed. Refresh the application before trying again.');

            $previous = (clone $active)->where('document_type', self::PERFORMER_RESUME)->lockForUpdate()->pluck('document_id');
            abort_if($previous->isEmpty(), 409, 'There is no active performer résumé to replace.');
            DB::table('application_documents')->whereIn('document_id', $previous)->update(['superseded_at' => now()]);
            (clone $active)->where('document_id', $documentId)->update(['document_type' => self::PERFORMER_RESUME]);

            if ($resume !== null) {
                $assessment->whereNotNull('consent_at')->update([
                    'resume_document_id' => $documentId,
                    'resume_status' => $resume['status'],
                    'resume_findings' => json_encode($resume['findings'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
                    'confidence' => $resume['confidence'],
                ]);
            }
            DB::table('application_status_history')->insert([
                'application_id' => $document->application_id,
                'stage' => $application->current_stage,
                'status' => $application->status,
                'remarks' => 'OCA set the corrected performer résumé as the active copy. The previous copy is retained in the document history.',
                'changed_by' => current_user()['user_id'],
            ]);

            return response()->json([
                'type' => self::PERFORMER_RESUME,
                'supersededIds' => $previous,
                'screening' => $this->saveScreening($documentId, $screening),
                'resumeStatus' => $resume['status'] ?? null,
                'resumeFindings' => $resume['findings'] ?? null,
            ]);
        });
    }

    private function saveScreening(int $documentId, array $result): array
    {
        $screenedAt = now()->toDateTimeString();
        DB::table('document_screenings')->upsert([[
            'document_id' => $documentId,
            'verdict' => $result['verdict'],
            'risk_score' => $result['risk'],
            'signals' => json_encode($result['signals'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'file_sha256' => $result['hash'],
            'engine' => $result['engine'],
            'screened_by' => current_user()['user_id'],
            'screened_at' => $screenedAt,
        ]], ['document_id'], ['verdict', 'risk_score', 'signals', 'file_sha256', 'engine', 'screened_by', 'screened_at']);

        return [
            'verdict' => $result['verdict'],
            'riskScore' => $result['risk'],
            'signals' => $result['signals'],
            'engine' => $result['engine'],
            'screenedAt' => $screenedAt,
        ];
    }
}
