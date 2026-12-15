<?php
/** Compatibility entry points for the source-based OCA assistant. */
function spartan_topics(): array
{
    return \App\Services\SpartanKnowledge::topics();
}
function spartan_match_topic(string $input): ?string
{
    return \App\Services\SpartanKnowledge::match($input);
}
/** Read only the signed-in student's own records, with service-specific stage names. */
function spartan_personalized_track_reply(array $user, PDO $pdo): ?string
{
    if (($user['role'] ?? '') !== 'student' || empty($user['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT a.application_code, a.status, a.current_stage, t.name AS type_name, t.code AS type_code
        FROM applications a JOIN application_types t ON t.type_id = a.type_id
        WHERE a.user_id = :uid AND a.status <> \'Archived\' ORDER BY a.submitted_at DESC LIMIT 3');
    $stmt->execute(['uid' => $user['user_id']]);
    $rows = $stmt->fetchAll();
    if (!$rows) return "There are no applications on file for your signed-in account yet. Open Applications on your Student Dashboard to get started.";
    $lines = array_map(function ($row) {
        $stages = application_progress_stages($row['type_code']);
        $stage = max(1, min((int) $row['current_stage'], count($stages)));
        return $row['application_code'].' ('.$row['type_name'].') — '.$row['status'].', Stage '.$stage.'/'.count($stages).': '.$stages[$stage - 1];
    }, $rows);
    return "**Your latest applications**\n".implode("\n", $lines)."\n\nOnly your signed-in account's records are shown. Open Application details for released remarks and next steps.";
}
function get_spartan_response(string $input, ?array $user = null, ?PDO $pdo = null): string
{
    $answer = \App\Services\SpartanKnowledge::answer($input);
    if ($answer['topic'] === 'track_application' && $user !== null && $pdo !== null) {
        return spartan_personalized_track_reply($user, $pdo) ?? $answer['reply'];
    }
    return $answer['reply'];
}
