<?php

namespace App\Services;

class AuditionVideoNotifications
{
    public static function forAdmin(): array
    {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT h.application_id, h.history_id, h.changed_at, a.application_code
             FROM applications a
             JOIN application_status_history h ON h.history_id = (
                 SELECT MAX(history_id) FROM application_status_history
                 WHERE application_id = a.application_id AND event_code = :event
             )
             WHERE a.current_stage = 2 AND a.status = 'Under Review'
               AND EXISTS (SELECT 1 FROM users student WHERE student.user_id = a.user_id AND student.graduation_archived_at IS NULL)
             ORDER BY h.history_id DESC"
        );
        $stmt->execute(['event' => ARTEMIS_AUDITION_REPLACEMENT_SUBMITTED]);

        $items = array_map(static fn (array $row): array => [
            'id' => 'application-history-' . (int) $row['history_id'],
            'href' => route('admin.dashboard', ['section' => 'applications', 'video_screening' => $row['application_id']], absolute: false),
            'category' => 'Video ready for screening',
            'icon' => 'video',
            'color' => '#2563EB',
            'msg' => 'A replacement audition video for ' . $row['application_code'] . ' is ready for OCA screening.',
            'time' => time_ago($row['changed_at']),
            'sortAt' => strtotime($row['changed_at']),
        ], $stmt->fetchAll());

        foreach (audition_evaluation_panels($pdo) as $panel) {
            if (!audition_evaluation_panel_state($panel)['complete']) {
                continue;
            }
            $items[] = [
                'id' => 'audition-evaluations-complete-' . $panel['application_id'] . '-' . $panel['audition_video_revision'],
                'href' => route('admin.dashboard', ['section' => 'applications', 'audition_decision' => $panel['application_id']], absolute: false),
                'category' => 'Ready for OCA decision',
                'icon' => 'clipboard-check',
                'color' => '#15803D',
                'msg' => (isset($panel['automatic_score']) ? 'AI scoring' : 'Trainer evaluation').' is complete for ' . $panel['application_code'] . '. Review it for the OCA decision.',
                'time' => time_ago(isset($panel['automatic_score']) ? $panel['ai_updated_at'] : $panel['last_rated_at']),
                'sortAt' => strtotime(isset($panel['automatic_score']) ? $panel['ai_updated_at'] : $panel['last_rated_at']),
            ];
        }
        usort($items, static fn (array $a, array $b): int => ($b['sortAt'] <=> $a['sortAt']) ?: ($b['id'] <=> $a['id']));

        return $items;
    }

    public static function forStudent(int $studentId): array
    {
        $stmt = getDB()->prepare(
            "SELECT h.application_id, h.history_id, h.changed_at, h.event_code, a.application_code, a.status
             FROM application_status_history h
             JOIN applications a ON a.application_id = h.application_id
             LEFT JOIN application_decision_records d ON d.application_id = a.application_id
             WHERE a.user_id = :student AND a.status <> 'Archived' AND (
                 h.event_code = :correction OR (
                     h.event_code = :release AND h.stage = 5 AND a.current_stage = 5 AND a.status = h.status
                     AND d.authority_role = 'OCA Administrator' AND TRIM(d.reference_number) <> ''
                     AND ((a.status = 'Approved' AND d.outcome = 'Accepted')
                         OR (a.status = 'Rejected' AND d.outcome = 'Not Accepted'))
                 )
             )
             ORDER BY h.history_id DESC LIMIT 5"
        );
        $stmt->execute([
            'student' => $studentId,
            'correction' => ARTEMIS_AUDITION_VIDEO_CORRECTION_REQUESTED,
            'release' => ARTEMIS_AUDITION_RESULT_RELEASED,
        ]);

        return array_map(static function (array $row): array {
            $released = $row['event_code'] === ARTEMIS_AUDITION_RESULT_RELEASED;
            $target = $released ? 'audition_result' : 'video_correction';
            $message = $released
                ? 'OCA released the final audition result for ' . $row['application_code'] . '.'
                : 'OCA requested a new audition video for ' . $row['application_code'] . '.';
            return [
                'id' => 'application-history-' . (int) $row['history_id'],
                'href' => route('student.dashboard', ['tab' => 'applications', $target => $row['application_id']], absolute: false),
                'category' => $released ? 'Audition result released' : 'Video correction',
                'icon' => $released ? 'clipboard-check' : 'video',
                'color' => $released ? '#2563EB' : '#B45309',
                'msg' => $message,
                'time' => time_ago($row['changed_at']),
            ];
        }, $stmt->fetchAll());
    }

    public static function forTrainer(int $trainerId): array
    {
        $stmt = getDB()->prepare(
            "SELECT h.application_id, h.history_id, h.changed_at, a.application_code
             FROM applications a
             JOIN audition_call_evaluators e ON e.audition_call_id = a.audition_call_id
             JOIN application_status_history h ON h.history_id = (
                 SELECT MAX(history_id) FROM application_status_history
                 WHERE application_id = a.application_id AND event_code = :event
             )
             WHERE e.trainer_id = :trainer AND a.current_stage = 3 AND a.status = 'Evaluation'
               AND EXISTS (SELECT 1 FROM users student WHERE student.user_id = a.user_id AND student.graduation_archived_at IS NULL)
             ORDER BY h.history_id DESC"
        );
        $stmt->execute(['event' => ARTEMIS_AUDITION_REPLACEMENT_READY, 'trainer' => $trainerId]);

        return array_map(static fn (array $row): array => [
            'id' => 'application-history-' . (int) $row['history_id'],
            'applicationId' => (int) $row['application_id'],
            'href' => route('trainer.dashboard', ['tab' => 'auditions', 'video_review' => $row['application_id']], absolute: false),
            'category' => 'Video ready for evaluation',
            'icon' => 'video',
            'color' => '#15803D',
            'msg' => 'OCA screened the replacement video for ' . $row['application_code'] . '. It is ready for your evaluation.',
            'time' => time_ago($row['changed_at']),
        ], $stmt->fetchAll());
    }
}
