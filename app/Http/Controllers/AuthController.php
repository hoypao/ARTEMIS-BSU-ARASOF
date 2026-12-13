<?php

namespace App\Http\Controllers;

use App\Services\EventRegistration;
use App\Support\StudentSrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Ports of login.php, actions/auth/login_action.php, actions/auth/logout.php,
 * actions/auth/forgot_password_action.php, reset_password.php, and
 * actions/auth/reset_password_action.php. CSRF checks moved to middleware;
 * everything else keeps the legacy order: reCAPTCHA -> lockout -> credentials,
 * each returning early so a request never leaks more than the earliest check.
 */
class AuthController extends Controller
{
    private const STUDENT_CAMPUS_EMAIL_PATTERN = '/\A('.StudentSrCode::PATTERN.')@g\.batstate-u\.edu\.ph\z/i';

    /** login.php — renders the form; redirects away if already logged in. */
    public function showLogin(Request $request)
    {
        $signInQuery = $this->signInQuery($request);
        if (is_logged_in()) {
            return $this->signInDestination(current_user()['role'], $signInQuery);
        }

        $pageTitle = 'Login';
        $error = flash_get('error');
        $success = flash_get('success');
        $oldEmail = session()->pull('old_email', $_COOKIE['artemis_remembered_email'] ?? '');
        $rememberChecked = !empty($_COOKIE['artemis_remembered_email']);

        return view('pages.login', compact('pageTitle', 'error', 'success', 'oldEmail', 'rememberChecked', 'signInQuery'));
    }

    /** actions/auth/login_action.php */
    public function login(Request $request)
    {
        $section = $this->signInQuery($request);
        $inputEmail = $request->input('email');
        $inputPassword = $request->input('password');
        $email = is_string($inputEmail) ? trim($inputEmail) : '';
        $password = is_string($inputPassword) ? $inputPassword : '';
        $remember = (bool) $request->input('remember');

        if ($email === '' || $password === '') {
            flash_set('error', 'Please enter both email and password.');
            session(['old_email' => $email]);
            return redirect()->route('login', $section);
        }

        if (!recaptcha_verify($request->input('g-recaptcha-response'))) {
            flash_set('error', 'Please complete the "I\'m not a robot" check.');
            session(['old_email' => $email]);
            return redirect()->route('login', $section);
        }

        $pdo = getDB();
        $userRow = $this->findAccountBySignInEmail($pdo, $email);
        $attemptEmail = $userRow['email'] ?? $email;

        $lockedMinutes = login_lockout_minutes_remaining($pdo, $attemptEmail);
        if ($lockedMinutes !== null) {
            flash_set('error', "Too many failed attempts. Try again in {$lockedMinutes} minute" . ($lockedMinutes === 1 ? '' : 's') . '.');
            session(['old_email' => $email]);
            return redirect()->route('login', $section);
        }

        // Same generic error either way (unknown email vs. wrong password) — telling
        // an attacker which one it was would confirm whether that email has an account.
        if (!$userRow || $userRow['status'] !== 'active' || !portal_role_is_active($userRow['role']) || !password_verify($password, $userRow['password_hash'])) {
            login_attempt_record($pdo, $attemptEmail);
            $remainingAttempts = LOGIN_MAX_ATTEMPTS - login_attempts_count($pdo, $attemptEmail);
            $message = 'Invalid email or password.';
            if ($remainingAttempts > 0 && $remainingAttempts <= 2) {
                $message .= " {$remainingAttempts} attempt" . ($remainingAttempts === 1 ? '' : 's') . ' remaining before your account is temporarily locked.';
            }
            flash_set('error', $message);
            session(['old_email' => $email]);
            return redirect()->route('login', $section);
        }

        login_attempts_clear($pdo, $attemptEmail);
        if (!empty($userRow['graduation_archived_at'])) {
            flash_set('error', 'This student account is in the graduation archive. Contact OCA for access to your records.');
            session(['old_email' => $email]);
            return redirect()->route('login', $section);
        }
        login_user($userRow);

        $cookieOptions = ['path' => '/', 'secure' => $request->secure(), 'httponly' => true, 'samesite' => 'Lax'];
        if ($remember) {
            setcookie('artemis_remembered_email', $email, ['expires' => time() + 60 * 60 * 24 * 30] + $cookieOptions);
        } else {
            setcookie('artemis_remembered_email', '', ['expires' => time() - 3600] + $cookieOptions);
        }

        if (mail_is_configured()) {
            $when = date('F j, Y \a\t g:i A');
            $ip = client_ip();
            $body = "<p>Hi " . e($userRow['first_name']) . ",</p>"
                . "<p>We noticed a new sign-in to your ARTEMIS account.</p>"
                . "<table style=\"font-size:13px; color:#374151; margin: 12px 0;\">"
                . "<tr><td style=\"padding:2px 12px 2px 0; color:#9CA3AF;\">Time</td><td>{$when}</td></tr>"
                . "<tr><td style=\"padding:2px 12px 2px 0; color:#9CA3AF;\">IP address</td><td>" . e($ip) . "</td></tr>"
                . "</table>"
                . "<p>If this was you, no action is needed. If you don't recognize this sign-in, reset your password immediately from the login page.</p>";
            send_email(
                $userRow['email'],
                $userRow['first_name'] . ' ' . $userRow['last_name'],
                'New sign-in to your ARTEMIS account',
                email_layout('New sign-in detected', $body)
            );
        }

        return $this->signInDestination($userRow['role'], $section);
    }

    private function signInQuery(Request $request): array
    {
        $section = $request->query('section');
        if (in_array($section, ['auditions', 'bantog-rsvp'], true)) {
            return ['section' => $section];
        }

        $practice = $request->query('practice');
        if (in_array($practice, EventRegistration::PRACTICE_SOURCES, true)) {
            return ['practice' => $practice];
        }

        $event = $request->query('event');
        return is_string($event) && preg_match('/\A[1-9][0-9]{0,9}\z/', $event) ? ['event' => $event] : [];
    }

    private function signInDestination(string $role, array $query)
    {
        if ($role === 'student') {
            if (($query['section'] ?? null) === 'auditions') {
                return redirect()->route('student.dashboard', ['tab' => 'applications', 'focus' => 'audition-calls']);
            }
            $practice = ($query['section'] ?? null) === 'bantog-rsvp'
                ? EventRegistration::BANTOG_PRACTICE_SOURCE
                : ($query['practice'] ?? null);
            if ($practice && EventRegistration::practiceWindowIsOpen()) {
                $event = DB::table('events')->where('source_key', $practice)->first();
                if ($event && EventRegistration::canPractice((array) $event, true)) {
                    return redirect()->route('events', ['practice' => $practice]);
                }
            }
            if (isset($query['event'])) {
                return redirect()->route('events', ['event' => $query['event']]);
            }
        }
        return redirect()->route(dashboard_route_for_role($role));
    }

    /** actions/auth/logout.php */
    public function logout()
    {
        logout_user();
        return redirect()->route('home');
    }

    /** actions/auth/forgot_password_action.php (JSON) */
    public function forgotPassword(Request $request)
    {
        $inputEmail = $request->input('email');
        $email = is_string($inputEmail) ? trim($inputEmail) : '';

        // Always the same generic success whether or not the email is registered —
        // "no such account" is exactly the enumeration signal an attacker wants.
        $genericResponse = ['success' => true, 'message' => 'If that email is registered, a reset link is on its way.'];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json($genericResponse);
        }

        $pdo = getDB();
        $user = $this->findAccountBySignInEmail($pdo, $email);

        if (!$user || $user['status'] !== 'active' || !portal_role_is_active($user['role'])) {
            return response()->json($genericResponse);
        }

        // Throttle: skip issuing a new token (but still report success) if one was
        // already requested in the last 60 seconds. Runs against MySQL's own NOW().
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = :uid AND created_at > (NOW() - INTERVAL 60 SECOND)'
        );
        $stmt->execute(['uid' => $user['user_id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            return response()->json($genericResponse);
        }

        // A user only ever has one live token — invalidate anything still unused.
        $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL');
        $stmt->execute(['uid' => $user['user_id']]);

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
        );
        $stmt->execute(['uid' => $user['user_id'], 'hash' => $tokenHash]);

        $resetLink = APP_URL . '/reset-password?token=' . $token;
        $body = "<p>Hi " . e($user['first_name']) . ",</p>"
            . "<p>We received a request to reset the password for your ARTEMIS account. This link expires in 30 minutes and can only be used once.</p>"
            . "<p style=\"text-align:center; margin: 24px 0;\">"
            . "<a href=\"{$resetLink}\" style=\"display:inline-block; background:#B11226; color:#fff; text-decoration:none; padding:12px 28px; border-radius:10px; font-weight:600; font-size:14px;\">Reset My Password</a>"
            . "</p>"
            . "<p style=\"font-size:12px; color:#9CA3AF;\">If you didn't request this, you can safely ignore this email — your password won't change.</p>";

        send_email(
            $user['email'],
            $user['first_name'] . ' ' . $user['last_name'],
            'Reset your ARTEMIS password',
            email_layout('Reset your password', $body)
        );

        return response()->json($genericResponse);
    }

    /** reset_password.php — token pre-check decides which view state renders. */
    public function showResetPassword(Request $request)
    {
        $token = trim($request->query('token', ''));
        $tokenValid = false;
        $resetId = null;

        if ($token !== '') {
            $pdo = getDB();
            $stmt = $pdo->prepare(
                'SELECT pr.reset_id, pr.expires_at, u.role
                 FROM password_resets pr
                 JOIN users u ON u.user_id = pr.user_id
                 WHERE pr.token_hash = :hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
                 LIMIT 1'
            );
            $stmt->execute(['hash' => hash('sha256', $token)]);
            $reset = $stmt->fetch();
            if ($reset && portal_role_is_active($reset['role'])) {
                $tokenValid = true;
                $resetId = (int) $reset['reset_id'];
            }
        }

        $pageTitle = 'Reset Password';
        $error = flash_get('error');

        return view('pages.reset_password', compact('token', 'tokenValid', 'resetId', 'pageTitle', 'error'));
    }

    /** actions/auth/reset_password_action.php */
    public function resetPassword(Request $request)
    {
        $token = trim($request->input('token', ''));
        $password = (string) $request->input('password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        if (strlen($password) < 8) {
            return $this->failReset($token, 'Password must be at least 8 characters.');
        }

        if ($password !== $confirmPassword) {
            return $this->failReset($token, "Passwords don't match.");
        }

        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT pr.reset_id, pr.user_id, u.email, u.role
             FROM password_resets pr
             JOIN users u ON u.user_id = pr.user_id
             WHERE pr.token_hash = :hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();

        if (!$reset || !portal_role_is_active($reset['role'])) {
            return $this->failReset($token, 'This reset link has expired or was already used.');
        }

        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :uid')
            ->execute(['hash' => $newHash, 'uid' => $reset['user_id']]);

        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE reset_id = :id')
            ->execute(['id' => $reset['reset_id']]);

        // A password reset is also a good moment to clear any brute-force lockout
        // on the account — the owner just proved control of the mailbox.
        login_attempts_clear($pdo, $reset['email']);

        flash_set('success', 'Password reset successfully. You can now log in.');
        return redirect()->route('login');
    }

    private function findAccountBySignInEmail(PDO $pdo, string $email): array|false
    {
        // A registered email owns its exact identifier even when that account is inactive.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $account = $stmt->fetch();
        if ($account) return $account;

        if (!preg_match(self::STUDENT_CAMPUS_EMAIL_PATTERN, $email, $matches)) return false;

        $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'student' AND id_number = :student_number LIMIT 1");
        $stmt->execute(['student_number' => $matches[1]]);
        $student = $stmt->fetch();

        // Keep an assigned numeric campus email as the student's configured campus sign-in.
        return $student && !preg_match(self::STUDENT_CAMPUS_EMAIL_PATTERN, $student['email']) ? $student : false;
    }

    private function failReset(string $token, string $message)
    {
        flash_set('error', $message);
        return redirect(route('password.reset') . '?token=' . urlencode($token));
    }
}
