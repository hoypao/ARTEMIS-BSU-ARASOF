<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function export(Request $request)
    {
        $type = (string) $request->query('type', 'applications');
        $pdo = getDB();
        $reports = [
            'applications' => "SELECT a.application_code,u.id_number,CONCAT(u.first_name,' ',u.last_name) student,t.name application_type,a.status,a.submitted_at,a.decided_at,a.remarks FROM applications a JOIN users u ON u.user_id=a.user_id JOIN application_types t ON t.type_id=a.type_id ORDER BY a.submitted_at DESC",
            'events' => 'SELECT title,event_type,event_date,location,expected_attendees,status,requires_travel,competition_result FROM events ORDER BY event_date DESC',
            'announcements' => 'SELECT title,tag,audience,is_urgent,content,created_at FROM announcements ORDER BY created_at DESC',
            'trainers' => 'SELECT trainer_name,discipline,total_score,recommended_level,recommended_salary_grade,hourly_rate,hours_rendered,computed_honorarium,created_at FROM trainer_evaluations ORDER BY created_at DESC',
            'trainer_engagements' => "SELECT CONCAT(u.first_name,' ',u.last_name) trainer,e.contract_reference,e.service_mode,e.service_place,e.start_date,e.end_date,e.training_plan,e.external_consent_reference,e.dtr_iawaar_reference,e.performance_review_reference,e.approval_reference,e.status,e.termination_note FROM trainer_service_engagements e JOIN users u ON u.user_id=e.trainer_user_id ORDER BY e.start_date DESC",
            'partnerships' => 'SELECT name,org_type,contact_person,contact_email,status,proposal_summary,approval_reference,collaboration_scope,joint_committee,moa_signed_date,moa_expiry_date,evaluation_reference,notes,updated_at FROM partner_organizations ORDER BY updated_at DESC',
            'equipment' => 'SELECT item_name,category,campus,condition_status,custodian_name,location,acquisition_date,acquisition_cost,notes,updated_at FROM equipment_items ORDER BY item_name',
            'maintenance' => "SELECT e.item_name,m.maintenance_date,m.maintenance_type,m.condition_before,m.condition_after,m.service_provider,m.cost,m.reference,m.notes FROM equipment_maintenance_records m JOIN equipment_items e ON e.equipment_id=m.equipment_id ORDER BY m.maintenance_date DESC",
            'academic' => "SELECT u.id_number,CONCAT(u.first_name,' ',u.last_name) student,r.term,r.academic_year,r.semester,r.has_failing_grade,r.gwa,r.notes,r.submitted_at FROM academic_monitoring_reports r JOIN users u ON u.user_id=r.user_id ORDER BY r.submitted_at DESC",
            'accommodations' => "SELECT u.id_number,CONCAT(u.first_name,' ',u.last_name) student,a.communication_reference,a.notice_date,a.competition_date,a.vcaa_reference,a.chancellor_reference,a.dean_transmittal_reference,a.excuse_status,a.catchup_plan FROM academic_accommodations a JOIN users u ON u.user_id=a.student_user_id ORDER BY a.competition_date DESC",
            'compliance' => 'SELECT faculty_name,college,rpag_group,description,escalation_level,status,created_at FROM faculty_noncompliance_complaints ORDER BY created_at DESC',
        ];

        if ($type === 'qeo') {
            $qeo = compute_qeo_kpis($pdo);
            $rows = array_map(static fn (array $metric): array => [
                'objective' => $metric['objective'],
                'metric' => $metric['label'],
                'actual' => $metric['actual'],
                'unit' => $metric['unit'],
                'target' => $metric['target'],
                'status' => $metric['status'],
                'evidence_recorded' => $metric['hasEvidence'] ? 'Yes' : 'No',
                'basis' => $metric['citation'],
                'as_of' => $qeo['as_of'],
                'monitoring_frequency' => $metric['monitoring_frequency'],
                'months_documented' => $metric['covered_months'],
                'months_elapsed' => $metric['closed_months'],
                'missing_months' => implode(', ', $metric['missing_months']),
                'verification_documents' => $metric['verification_documents'],
                'verification_note' => $metric['verification_note'],
                'target_source' => $metric['target_source'],
            ], array_values($qeo['metrics']));
        } elseif (isset($reports[$type])) {
            $rows = $pdo->query($reports[$type])->fetchAll();
        } else {
            abort(404, 'Unknown report type.');
        }

        $filename = 'ARTEMIS_' . ucfirst($type) . '_' . date('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            if (!$rows) {
                fputcsv($stream, ['No records']);
                fclose($stream);
                return;
            }
            fputcsv($stream, array_keys($rows[0]));
            foreach ($rows as $row) {
                $safe = array_map(static function ($value) {
                    $value = $value === null ? '' : (string) $value;
                    return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
                }, array_values($row));
                fputcsv($stream, $safe);
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
