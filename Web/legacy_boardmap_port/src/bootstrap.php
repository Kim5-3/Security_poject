<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

$autoload=dirname(__DIR__) . '/vendor/autoload.php';
if(!is_file($autoload)){http_response_code(503);exit('PHP dependencies are missing. Run composer install in the Web directory.');}
require_once $autoload;
$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Application setup is incomplete. Copy config.example.php to config.php and configure MySQL and SMTP.');
}
$config = require $configFile;
if (strlen((string)($config['jwt_secret'] ?? '')) < 32 || strlen((string)($config['captcha_secret'] ?? '')) < 32) {
    http_response_code(503);
    exit('Application secrets are not configured securely.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('boardmap_security');
$requestHost = strtolower((string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost'));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !in_array($requestHost, ['localhost', '127.0.0.1'], true),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, private');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self'; script-src 'self'; frame-src https://www.openstreetmap.org; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
set_exception_handler(static function (Throwable $e): void {
    error_log('Unhandled BoardMap request exception: ' . get_class($e));
    if (headers_sent()) return;
    http_response_code(500);
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"detail":"The request could not be completed."}';
        return;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'The request could not be completed.';
});
try {
    $pdo = new PDO($config['dsn'], $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    error_log('BoardMap MySQL connection failed: ' . get_class($e));
    http_response_code(503);
    exit('MySQL is unavailable. Start MySQL and check the Web/config.php connection settings.');
}

function json_response(array $body, int $status = 200, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($headers as $key => $value) header($key . ': ' . $value);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function request_data(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : $_POST;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function require_csrf(array $data): void
{
    $token = (string)($data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        log_event(null, 'csrf_rejected');
        json_response(['detail' => 'The request expired. Reload the page and try again.'], 403);
    }
}

function keyed(string $value): string
{
    global $config;
    return hash_hmac('sha256', $value, $config['jwt_secret']);
}

function log_event(?int $userId, string $event, string $details = ''): void
{
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO activity_log (user_id,event_type,subject_hash,ip_hash,details) VALUES (?,?,?,?,?)');
    $stmt->execute([$userId, $event, $userId ? keyed('user:' . $userId) : null,
        keyed('ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')), mb_substr($details, 0, 500)]);
}

function log_otp_failure(?int $userId, ?array $challenge, string $purpose): void
{
    $expired = $challenge && strtotime($challenge['expires_at'] . ' UTC') <= time();
    log_event($userId, $expired ? 'otp_expired' : 'otp_failed', $purpose);
}
function require_user(?string $role = null): array
{
    global $pdo;
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $sid = (string)($_SESSION['session_key'] ?? '');
    if (!$uid || !$sid) json_response(['detail' => 'Sign in is required.'], 401);
    $stmt = $pdo->prepare('SELECT u.id,u.username,u.email,u.full_name,u.role,u.email_verified_at,u.contact_number,u.profile_photo_path,u.preferred_barangay,u.monthly_budget,s.last_activity_at,s.revoked_at FROM users u JOIN auth_sessions s ON s.user_id=u.id WHERE u.id=? AND s.id=?');
    $stmt->execute([$uid, $sid]);
    $user = $stmt->fetch();
    $last = $user ? strtotime($user['last_activity_at'] . ' UTC') : false;
    if (!$user || $user['revoked_at'] || !$last || time() - $last >= 900) {
        if ($user) {
            $pdo->prepare('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$sid]);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        json_response(['detail' => 'Your session expired. Sign in again.'], 401);
    }
    if ($role !== null && $user['role'] !== $role) {
        log_event((int)$user['id'], 'admin_access_denied');
        json_response(['detail' => 'Access denied.'], 403);
    }
    $pdo->prepare('UPDATE auth_sessions SET last_activity_at=UTC_TIMESTAMP() WHERE id=?')->execute([$sid]);
    return $user;
}

function send_otp(string $to, string $code, string $purpose): void
{
    global $config;
    foreach (['smtp_host', 'smtp_user', 'smtp_password', 'smtp_from'] as $required) {
        if (trim((string)($config[$required] ?? '')) === '') {
            throw new RuntimeException('SMTP configuration is incomplete.');
        }
    }
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp_user'];
    $mail->Password = $config['smtp_password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)$config['smtp_port'];
    $mail->Timeout = 15;
    $localCaFile = dirname(__DIR__) . '/certs/smtp-ca-bundle.local.pem';
    $defaultCaFile = is_file($localCaFile) ? $localCaFile : dirname(__DIR__) . '/certs/cacert.pem';
    $caFile = trim((string)($config['smtp_ca_file'] ?? ''));
    if ($caFile === '') $caFile = $defaultCaFile;
    if (!is_file($caFile)) throw new RuntimeException('The SMTP certificate authority bundle is missing.');
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $config['smtp_host'],
            'cafile' => $caFile,
        ],
    ];
    $mail->setFrom($config['smtp_from'], 'BoardMap Security');
    $mail->addAddress($to);
    $mail->Subject = 'BoardMap Security verification code';
    $mail->Body = "Your BoardMap Security {$purpose} code is {$code}. It expires in 5 minutes. If you did not request this code, ignore this email and consider changing your password.";
    try {
        $mail->send();
    } catch (Throwable $e) {
        $diagnostic = (string)$mail->ErrorInfo;
        foreach ([$code, $to, (string)$config['smtp_user'], (string)$config['smtp_password']] as $secret) {
            if ($secret !== '') $diagnostic = str_replace($secret, '[redacted]', $diagnostic);
        }
        $diagnostic = preg_replace('/[\r\n\t]+/', ' ', $diagnostic) ?? '';
        error_log('OTP SMTP submission failed (' . get_class($e) . '): ' . mb_substr($diagnostic, 0, 300));
        throw $e;
    }
}
function issue_otp(int $userId, string $email, string $purpose): void
{
    global $pdo;
    $subject = keyed('email:' . strtolower($email));
    $recent = $pdo->prepare('SELECT created_at FROM otp_challenges WHERE subject_hash=? AND purpose=? AND created_at >= UTC_TIMESTAMP() - INTERVAL 15 MINUTE ORDER BY created_at DESC');
    $recent->execute([$subject, $purpose]);
    $rows = $recent->fetchAll();
    if ($rows && time() - strtotime($rows[0]['created_at'] . ' UTC') < 60) {
        json_response(['detail' => 'Please wait before requesting another code.', 'retry_after' => 60 - (time() - strtotime($rows[0]['created_at'] . ' UTC'))], 429);
    }
    if (count($rows) >= 3) json_response(['detail' => 'The code resend limit was reached. Try again later.'], 429);
    $pdo->prepare('UPDATE otp_challenges SET consumed_at=UTC_TIMESTAMP() WHERE subject_hash=? AND purpose=? AND consumed_at IS NULL')->execute([$subject, $purpose]);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash_hmac('sha256', $purpose . ':' . $subject . ':' . $code, $GLOBALS['config']['jwt_secret']);
    $pdo->prepare('INSERT INTO otp_challenges(user_id,subject_hash,purpose,code_hash,attempts,expires_at) VALUES(?,?,?,?,0,UTC_TIMESTAMP()+INTERVAL 5 MINUTE)')->execute([$userId, $subject, $purpose, $hash]);
    log_event($userId, 'otp_generated', $purpose);
    log_event($userId, 'otp_smtp_submission_started', $purpose);
    try {
        send_otp($email, $code, $purpose);
    } catch (Throwable $e) {
        $pdo->prepare('UPDATE otp_challenges SET consumed_at=UTC_TIMESTAMP() WHERE subject_hash=? AND purpose=? AND consumed_at IS NULL')->execute([$subject, $purpose]);
        error_log('OTP SMTP request failed for user_id=' . $userId . ' purpose=' . preg_replace('/[^a-z_]/', '', $purpose) . ' exception=' . get_class($e));
        try { log_event($userId, 'otp_smtp_submission_failed', $purpose); } catch (Throwable $logError) { error_log('OTP failure audit event could not be recorded.'); }
        json_response(['detail' => 'The email provider could not accept the verification message. Check SMTP settings and try again.'], 503);
    }
    try {
        log_event($userId, 'otp_smtp_accepted', $purpose);
        log_event($userId, 'otp_sent', $purpose);
    } catch (Throwable $e) {
        error_log('OTP provider acceptance audit event could not be recorded for user_id=' . $userId . '.');
    }
}
