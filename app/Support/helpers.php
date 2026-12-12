<?php
/**
 * Laravel ports of the legacy ARTEMIS helpers (config/database.php,
 * includes/functions.php, includes/auth.php). Same function names and
 * signatures, so the ported business logic and Blade views run unchanged.
 * e(), redirect(), csrf_token(), csrf_field() are NOT redefined here —
 * Laravel's own helpers cover them.
 */

use Illuminate\Support\Facades\DB;

/** Legacy getDB() — now hands back the PDO of Laravel's managed MySQL connection. */
function getDB(): PDO
{
    return DB::connection()->getPdo();
}

// ---------------------------------------------------------------------
// Session auth (legacy $_SESSION['user'] -> Laravel session store)
// ---------------------------------------------------------------------

function is_logged_in(): bool
{
    return current_user() !== null;
}

function current_user(): ?array
{
    $user = session('user');
    if ($user && !portal_role_is_active($user['role'] ?? '')) {
        logout_user();
        return null;
    }
    return $user ?: null;
}

function portal_role_is_active(string $role): bool
{
    return array_key_exists($role, config('artemis.portal_dashboards'));
}

function login_user(array $userRow): void
{
    // New session ID on every login to prevent session fixation.
    session()->regenerate();
    session(['user' => [
        'user_id'    => (int) $userRow['user_id'],
        'role'       => $userRow['role'],
        'id_number'  => $userRow['id_number'],
        'email'      => $userRow['email'],
        'first_name' => $userRow['first_name'],
        'last_name'  => $userRow['last_name'],
        'course'     => $userRow['course'],
        'college'    => $userRow['college'] ?? null,
    ]]);
}

function logout_user(): void
{
    session()->invalidate();
    session()->regenerateToken();
}

/** Which named route a role's own dashboard lives at — used by login/logout-role redirects. */
function dashboard_route_for_role(string $role): string
{
    return config('artemis.portal_dashboards')[$role] ?? 'student.dashboard';
}

// ---------------------------------------------------------------------
// Flash messages — read-and-clear semantics identical to the legacy app
// (a message survives until the next flash_get() for its type).
// ---------------------------------------------------------------------

function flash_set(string $type, string $message): void
{
    session(['flash.' . $type => $message]);
}

function flash_get(string $type): ?string
{
    return session()->pull('flash.' . $type);
}

// ---------------------------------------------------------------------
// System settings (key/value store — admin dashboard's Settings tab)
// ---------------------------------------------------------------------

function get_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :key');
    $stmt->execute(['key' => $key]);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['key' => $key, 'value' => $value]);
}

// ---------------------------------------------------------------------
// Generic helpers (verbatim from includes/functions.php)
// ---------------------------------------------------------------------

function format_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/** Relative "time ago" label for activity feeds (notifications) — falls back to a plain date past a week old. */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 0) {
        return format_date($datetime);
    }
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int) floor($diff / 60);
        return "{$m}m ago";
    }
    if ($diff < 86400) {
        $h = (int) floor($diff / 3600);
        return "{$h}h ago";
    }
    if ($diff < 604800) {
        $d = (int) floor($diff / 86400);
        return "{$d}d ago";
    }
    return format_date($datetime);
}

// e.g. APP-2026-001, APP-2026-002 ... — numbers the new one one past the highest
// used so far this year; the year resets the sequence each January. Deliberately
// keyed off MAX (not COUNT) so a deleted/missing application in the middle of
// the sequence can never make a freshly generated code collide with one still
// in use — COUNT-based numbering breaks the moment any row is removed.
function generate_application_code(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING(application_code, 10) AS UNSIGNED)) FROM applications WHERE application_code LIKE :prefix"
    );
    $stmt->execute(['prefix' => "APP-{$year}-%"]);
    $next = ((int) $stmt->fetchColumn()) + 1;
    return sprintf('APP-%s-%03d', $year, $next);
}

/**
 * type_ids this user has at least one Approved application for — used to gate
 * RSVP on "By Invitation" events (events.requires_application_type_id).
 *
 * @return array<int, true> keyed by type_id for cheap isset() lookups
 */
function get_user_approved_application_type_ids(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT type_id FROM applications WHERE user_id = :uid AND status = 'Approved'"
    );
    $stmt->execute(['uid' => $userId]);
    $ids = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $typeId) {
        $ids[(int) $typeId] = true;
    }
    return $ids;
}

// ---------------------------------------------------------------------
// Private document storage
// ---------------------------------------------------------------------

function artemis_upload_root(): string
{
    return ARTEMIS_UPLOAD_PATH;
}

/**
 * Convert the legacy database value (uploads/documents/...) to its private
 * on-disk location. Reject traversal, absolute paths, and unrelated prefixes.
 */
function artemis_document_storage_path(string $storedPath, ?string $storageRoot = null): ?string
{
    $normalized = str_replace('\\', '/', trim($storedPath));
    $prefix = 'uploads/documents/';
    if (!str_starts_with($normalized, $prefix)) {
        return null;
    }

    $relative = substr($normalized, strlen($prefix));
    $segments = explode('/', $relative);
    if ($relative === '' || str_contains($relative, "\0")) {
        return null;
    }
    foreach ($segments as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, ':')) {
            return null;
        }
    }

    return rtrim($storageRoot ?? artemis_upload_root(), '/\\') . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments);
}

/** Resolve an existing private document while keeping it inside the private root. */
function resolve_artemis_document_path(string $storedPath, ?string $storageRoot = null): ?string
{
    $storageRoot ??= artemis_upload_root();
    $candidate = artemis_document_storage_path($storedPath, $storageRoot);
    $root = realpath($storageRoot);
    $path = $candidate !== null ? realpath($candidate) : false;
    if ($root === false || $path === false || !is_file($path)) {
        return null;
    }

    $rootPrefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
    return str_starts_with($path, $rootPrefix) ? $path : null;
}

/** Standard security headers for authenticated inline document responses. */
function artemis_private_document_headers(string $downloadName): array
{
    return [
        'Content-Disposition' => 'inline; filename="' . addcslashes(basename($downloadName), '"\\') . '"',
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, no-store, max-age=0',
        'Pragma' => 'no-cache',
    ];
}

// ---------------------------------------------------------------------
// Upload content-type verification
// ---------------------------------------------------------------------

/**
 * Real content-type check to back up the extension allow-list already
 * enforced everywhere uploads happen (ApplicationController,
 * StudentDashboardController, AdmissionAppealController) — an extension
 * check alone lets an arbitrary file renamed to ".pdf" through. Fails open
 * (returns true) only when the fileinfo extension itself isn't available,
 * since that's an environment gap rather than a reason to block every
 * upload — the extension allow-list has always already run before this.
 */
function upload_content_type_ok(string $tmpPath, string $ext): bool
{
    $allowed = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'mp4' => ['video/mp4'],
        'mov' => ['video/quicktime'],
    ];
    if (!isset($allowed[$ext])) {
        return false;
    }
    if (!function_exists('finfo_open')) {
        return true;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return true;
    }
    $detected = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);
    return $detected !== false && in_array($detected, $allowed[$ext], true);
}
