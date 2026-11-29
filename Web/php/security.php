<?php
declare(strict_types=1);

/*
 * security.php - small helpers used everywhere:
 * output escaping (XSS), CSRF tokens, security headers, client IP,
 * redirects and one-time "flash" messages.
 */

/**
 * Protection 2 (XSS): escape EVERY value before printing it into HTML.
 * ENT_QUOTES also escapes ' and " so values are safe inside attributes.
 */
/**
 * A real Argon2id hash of a random secret nobody knows. When a username does
 * not exist we still run password_verify() against this, so a wrong
 * username takes as long as a wrong password (no timing difference that
 * would reveal which accounts exist - protection 4).
 */
const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$ZWg2VDYwMFhQZFdDTzBORw$NB5+NbqfupVKgG9pULphOSktTac4rUOxvIUP6xlBIXM';

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Protection 12: security headers on every response.
 * The Content-Security-Policy only allows our own scripts, styles and
 * images. No inline scripts are used anywhere, so script-src 'self' does
 * not break anything - and an injected <script> would be refused.
 */
function send_security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    header('Cross-Origin-Opener-Policy: same-origin');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/** No-cache headers: after Log-out the Back button cannot show a protected page from cache. */
function send_no_cache_headers(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/**
 * The client's IP address.
 * We use REMOTE_ADDR (the real TCP peer). X-Forwarded-For can be typed by
 * anyone, so it is only read when the request came from a proxy we listed
 * in config 'trusted_proxies'. Otherwise an attacker could fake a new IP on
 * every request and dodge IP blocking.
 */
function client_ip(): string
{
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $trusted = (array)config('trusted_proxies', []);
    if ($trusted && in_array($remote, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $hops = array_reverse(array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])));
        foreach ($hops as $hop) {
            if (filter_var($hop, FILTER_VALIDATE_IP) && !in_array($hop, $trusted, true)) {
                return $hop;
            }
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function client_user_agent(): string
{
    return mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

// ---- Protection 3: CSRF ------------------------------------------------

/** One secret random token per session, placed in a hidden field of every POST form. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** New token after log-in / log-out so an old token cannot be reused. */
function csrf_regenerate(): void
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Called by the router for EVERY POST request before any page code runs.
 * A missing or wrong token is refused and logged as CSRF_REJECTED.
 * hash_equals() compares in constant time.
 */
function verify_csrf_or_fail(): void
{
    $sent = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($expected === '' || $sent === '' || !hash_equals($expected, $sent)) {
        log_event('CSRF_REJECTED', $_POST['username'] ?? null, null, 'Path: ' . mb_substr(request_path(), 0, 100));
        if (str_starts_with(request_path(), '/api/') || str_starts_with(request_path(), '/session/')) {
            json_out(['error' => 'Security token missing or invalid.'], 403);
        }
        render_error_page(403, 'Request blocked', 'Your security token was missing or expired. Please go back, reload the page and try again.');
        exit;
    }
}

// ---- Small utilities ---------------------------------------------------

function request_path(): string
{
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    return is_string($path) && $path !== '' ? $path : '/';
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** One-time messages shown on the next page (e.g. "Your account is verified."). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Read a POST field as a trimmed string (never an array). */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Read a POST field exactly as typed (passwords: no trimming). */
function post_raw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/** Philippine-time display format used on every page and email. */
function format_pht(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    return date('M j, Y g:i:s A', strtotime($datetime)) . ' PHT';
}

/** j***@gmail.com - shows enough to recognise the inbox without revealing it. */
function mask_email(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    $visible = mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1)));
    return $visible . str_repeat('*', max(3, mb_strlen($local) - mb_strlen($visible))) . '@' . $domain;
}

/**
 * Simple per-IP rate limit for public JSON endpoints (e.g. the username
 * availability check, handout 4.9). Counts requests in a sliding window and
 * keeps them in storage/ratelimit/ (outside the web root, one small file per
 * IP and bucket, file-locked so parallel requests cannot race).
 * Returns the seconds to wait (0 = allowed; the request is then counted).
 * It is per IP, not per session, so deleting cookies does not reset it.
 */
function rate_limit(string $bucket, int $max, int $windowSeconds): int
{
    $dir = STORAGE_DIR . '/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = $dir . '/' . preg_replace('/[^a-z0-9_]/', '', $bucket) . '_' . hash('sha256', client_ip() . '|' . config('app_secret')) . '.json';
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return 0;   // never break the page because the counter cannot be written
    }
    try {
        flock($fh, LOCK_EX);
        $now = time();
        $hits = json_decode((string)stream_get_contents($fh), true);
        $hits = array_values(array_filter(is_array($hits) ? $hits : [], static fn($t) => is_int($t) && $t > $now - $windowSeconds));
        if (count($hits) >= $max) {
            return max(1, $hits[0] + $windowSeconds - $now);
        }
        $hits[] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($hits));
        return 0;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}
