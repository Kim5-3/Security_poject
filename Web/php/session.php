<?php
declare(strict_types=1);

/*
 * session.php - Protection 6: session hardening.
 *
 *  - Cookie: HttpOnly (JavaScript cannot read it), SameSite=Strict (not sent
 *    on cross-site requests), Secure when served over HTTPS.
 *  - Strict mode: PHP refuses session IDs it did not create (stops fixation).
 *  - The session ID is regenerated right after the OTP succeeds.
 *  - Idle timeout (15 min) is enforced HERE on the server. The browser's
 *    warning pop-up is only a convenience.
 *  - Log-out destroys the session and deletes the cookie.
 */

function start_secure_session(): void
{
    // Keep session files inside this application's own storage folder.
    // The shared XAMPP temp folder is used by other apps and by other Windows
    // users; a session file there that we cannot open makes session_start()
    // fail with "Permission denied" and the whole request dies with HTTP 500.
    // config.php may point this at another folder; the test run uses its own
    // so automated requests and a browser session cannot interfere.
    $dir = (string)(config('session_path') ?: STORAGE_DIR . '/sessions');
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    // Note: is_writable() is unreliable on some Windows ACL setups (it can
    // report false while writes still succeed), so a readable directory is
    // enough here - if PHP really cannot write, session_start() reports it.
    if (is_dir($dir)) {
        ini_set('session.save_path', $dir);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string)(IDLE_TIMEOUT_MINUTES * 60 + 300));
    session_name('BMS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie disappears when the browser closes
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

/**
 * Called only after password AND OTP are both correct.
 * session_regenerate_id(true) gives a brand-new ID and deletes the old one,
 * so an ID an attacker planted or saw before log-in becomes useless.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'uid' => $user['id_number'],
        'role' => $user['role'],
        'session_version' => (int)$user['session_version'],
        'login_at' => time(),
        'last_activity' => time(),
    ];
    csrf_regenerate();
}

/**
 * The logged-in user, or null.
 * $touch = false for background requests (dashboard auto-refresh) so that
 * they do NOT count as activity - otherwise an open dashboard would never
 * time out.
 */
function current_user(bool $touch = true): ?array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    if (empty($_SESSION['uid'])) {
        return null;
    }
    // Server-side idle timeout.
    if (time() - (int)($_SESSION['last_activity'] ?? 0) > IDLE_TIMEOUT_MINUTES * 60) {
        log_event('SESSION_TIMEOUT', null, (string)$_SESSION['uid'], 'Idle for more than ' . IDLE_TIMEOUT_MINUTES . ' minutes');
        end_session();
        flash('info', 'You were logged out after ' . IDLE_TIMEOUT_MINUTES . ' minutes of inactivity.');
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ?');
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch();
    // session_version changes when the password changes: every other session ends.
    if (!$user || (int)$user['session_version'] !== (int)($_SESSION['session_version'] ?? -1)) {
        // Record the forced log-out so the audit trail explains it.
        log_event(
            'SESSION_INVALIDATED',
            $user['username'] ?? null,
            (string)$_SESSION['uid'],
            $user ? 'Password changed in another session' : 'Account no longer exists'
        );
        end_session();
        flash('info', 'Your session has ended. Please log in again.');
        return null;
    }
    if ($touch) {
        $_SESSION['last_activity'] = time();
    }
    return $cached = $user;
}

/** Protected pages call this first: no session, no page. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('/login');
    }
    return $user;
}

/**
 * Admin-only pages. A logged-in normal user gets "Access denied" and the
 * attempt is logged as ADMIN_ACCESS_DENIED. The role comes from the
 * database row, not from anything the browser sends.
 */
function require_admin(bool $json = false): array
{
    $user = current_user(!$json);
    if (!$user) {
        if ($json) {
            http_response_code(401);    // logged out: return nothing at all
            exit;
        }
        redirect('/login');
    }
    if ($user['role'] !== 'admin') {
        log_event('ADMIN_ACCESS_DENIED', $user['username'], $user['id_number'], 'Path: ' . request_path());
        if ($json) {
            http_response_code(403);
            exit;
        }
        render_error_page(403, 'Access denied', 'Access denied. This page is only for administrators.');
        exit;
    }
    return $user;
}

/** Destroys the session completely and starts a clean, empty one. */
function end_session(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $params['path'], 'secure' => $params['secure'],
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_destroy();
    start_secure_session();
    session_regenerate_id(true);
    csrf_regenerate();
}
