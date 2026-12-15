<?php

namespace App\Http\Controllers;

use App\Services\AuditionScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminReportController extends Controller
{
    public function export(Request $request)
    {
        $type = $request->query('type', 'applications');
        $pdo = getDB();
        $reports = [
            'applications' => [
                "SELECT a.application_code,u.id_number,CONCAT(u.first_name,' ',u.last_name) student,t.name application_type,
                        a.status,a.submitted_at,a.decided_at,a.remarks,a.audition_video_revision,
                        i.video_status,i.video_findings,i.video_duration_seconds,v.document_id
                 FROM applications a JOIN users u ON u.user_id=a.user_id JOIN application_types t ON t.type_id=a.type_id
                 LEFT JOIN audition_intelligence_assessments i ON i.application_id=a.application_id
                     AND t.code='audition_recruitment' AND i.consent_at IS NOT NULL
                 LEFT JOIN application_documents v ON v.document_id=i.dance_video_document_id
                     AND v.application_id=a.application_id AND v.superseded_at IS NULL",
                'a.submitted_at',
            ],
            'events' => [
                'SELECT title,event_type,event_date,location,expected_attendees,status,requires_travel,competition_result FROM events',
                'event_date',
            ],
            'announcements' => [
                'SELECT title,tag,audience,is_urgent,content,created_at FROM announcements',
                'created_at',
            ],
            'trainers' => [
                'SELECT trainer_name,discipline,total_score,recommended_level,recommended_salary_grade,hourly_rate,hours_rendered,computed_honorarium,created_at FROM trainer_evaluations',
                'created_at',
            ],
            'trainer_engagements' => [
                "SELECT CONCAT(u.first_name,' ',u.last_name) trainer,e.contract_reference,e.service_mode,e.service_place,e.start_date,e.end_date,e.training_plan,e.external_consent_reference,e.dtr_iawaar_reference,e.performance_review_reference,e.approval_reference,e.status,e.termination_note FROM trainer_service_engagements e JOIN users u ON u.user_id=e.trainer_user_id",
                'e.start_date',
            ],
            'partnerships' => [
                'SELECT name,org_type,contact_person,contact_email,status,proposal_summary,approval_reference,collaboration_scope,joint_committee,moa_signed_date,moa_expiry_date,evaluation_reference,notes,updated_at FROM partner_organizations',
                'updated_at',
            ],
            'equipment' => [
                'SELECT item_name,category,campus,condition_status,custodian_name,location,acquisition_date,acquisition_cost,notes,updated_at FROM equipment_items',
                'acquisition_date',
                'item_name',
            ],
            'maintenance' => [
                'SELECT e.item_name,m.maintenance_date,m.maintenance_type,m.condition_before,m.condition_after,m.service_provider,m.cost,m.reference,m.notes FROM equipment_maintenance_records m JOIN equipment_items e ON e.equipment_id=m.equipment_id',
                'm.maintenance_date',
            ],
            'academic' => [
                "SELECT u.id_number,CONCAT(u.first_name,' ',u.last_name) student,r.term,r.academic_year,r.semester,r.has_failing_grade,r.gwa,r.notes,r.submitted_at FROM academic_monitoring_reports r JOIN users u ON u.user_id=r.user_id",
                'r.submitted_at',
            ],
            'accommodations' => [
                "SELECT u.id_number,CONCAT(u.first_name,' ',u.last_name) student,a.communication_reference,a.notice_date,a.competition_date,a.vcaa_reference,a.chancellor_reference,a.dean_transmittal_reference,a.excuse_status,a.catchup_plan FROM academic_accommodations a JOIN users u ON u.user_id=a.student_user_id",
                'a.competition_date',
            ],
            'compliance' => [
                'SELECT faculty_name,college,rpag_group,description,escalation_level,status,created_at FROM faculty_noncompliance_complaints',
                'created_at',
            ],
        ];

        abort_unless(is_string($type) && ($type === 'qeo' || isset($reports[$type])), 404, 'Unknown report type.');
        $from = $request->query('from');
        $to = $request->query('to');
        $toRules = ['nullable', 'date_format:Y-m-d'];
        if ($from !== null && $from !== '') {
            $toRules[] = 'after_or_equal:from';
        }
        $dates = Validator::make(compact('from', 'to'), [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => $toRules,
        ]);
        abort_if($dates->fails(), 422, $dates->errors()->first());

        if ($type === 'qeo') {
            abort_if($from || $to, 422, 'QEO exports use the reporting periods in the scorecard.');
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
        } else {
            [$sql, $dateColumn] = $reports[$type];
            $order = $reports[$type][2] ?? "$dateColumn DESC";
            $conditions = $type === 'applications' ? ["a.status <> 'Archived'"] : [];
            $bindings = [];
            if ($from) {
                $conditions[] = "$dateColumn >= :from_date";
                $bindings['from_date'] = $from;
            }
            if ($to) {
                $conditions[] = "$dateColumn <= :to_date";
                $bindings['to_date'] = "$to 23:59:59";
            }
            if ($conditions) {
                $sql .= ' WHERE ' . implode(' AND ', $conditions);
            }
            $statement = $pdo->prepare("$sql ORDER BY $order");
            $statement->execute($bindings);
            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
            if ($type === 'applications') {
                foreach ($rows as &$row) {
                    $findings = json_decode($row['video_findings'] ?? '', true);
                    $rating = $row['video_status'] === AuditionScore::COMPLETE && is_array($findings)
                        ? AuditionScore::automaticRating($findings, (float) $row['video_duration_seconds'],
                            (int) $row['audition_video_revision'], (int) $row['document_id'])
                        : null;
                    // Never export private video links, hashes or observation text.
                    unset($row['video_status'], $row['video_findings'], $row['video_duration_seconds'],
                        $row['audition_video_revision'], $row['document_id']);
                    $row['automatic_dance_score_out_of_100'] = $rating;
                }
                unset($row);
            }
        }

        $filename = 'ARTEMIS_' . ucfirst($type) . '_' . date('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            if (!$rows) {
                fputcsv($stream, ['No records'], escape: '');
                fclose($stream);
                return;
            }
            fputcsv($stream, array_keys($rows[0]), escape: '');
            foreach ($rows as $row) {
                $safe = array_map(static function ($value) {
                    $value = $value === null ? '' : (string) $value;
                    return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
                }, array_values($row));
                fputcsv($stream, $safe, escape: '');
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
