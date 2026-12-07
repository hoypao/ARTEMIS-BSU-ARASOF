<?php

namespace App\Http\Controllers;

use App\Services\LocalDocumentScreeningService;
use Illuminate\Http\Request;

class DocumentScreeningController extends Controller
{
    public function screen(Request $request, LocalDocumentScreeningService $service)
    {
        $documentId = (int) $request->input('document_id', 0);
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT ad.*, a.user_id, u.first_name, u.last_name, u.id_number FROM application_documents ad JOIN applications a ON a.application_id=ad.application_id JOIN users u ON u.user_id=a.user_id WHERE ad.document_id=:id');
        $stmt->execute(['id' => $documentId]);
        $document = $stmt->fetch();
        if (!$document) return response()->json(['error' => 'Document not found.'], 404);

        $result = $service->screen($document, $document, $pdo);
        $stmt = $pdo->prepare('INSERT INTO document_screenings (document_id,verdict,risk_score,signals,file_sha256,engine,screened_by) VALUES (:document,:verdict,:risk,:signals,:hash,:engine,:user) ON DUPLICATE KEY UPDATE verdict=VALUES(verdict),risk_score=VALUES(risk_score),signals=VALUES(signals),file_sha256=VALUES(file_sha256),engine=VALUES(engine),screened_by=VALUES(screened_by),screened_at=CURRENT_TIMESTAMP');
        $stmt->execute(['document' => $documentId, 'verdict' => $result['verdict'], 'risk' => $result['risk'], 'signals' => json_encode($result['signals'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'hash' => $result['hash'], 'engine' => $result['engine'], 'user' => current_user()['user_id']]);
        return response()->json(['success' => true, 'screening' => ['verdict' => $result['verdict'], 'riskScore' => $result['risk'], 'signals' => $result['signals'], 'engine' => $result['engine'], 'screenedAt' => date('Y-m-d H:i:s')]]);
    }
}
