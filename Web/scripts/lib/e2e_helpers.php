<?php
declare(strict_types=1);
/*
 * scripts/lib/e2e_helpers.php - shared helpers for the TEST-environment scripts
 * (run_requirements_e2e.php, build_demo_dump.php). Drives the real application
 * over HTTP like a browser: cookie jars, CSRF tokens, CAPTCHA answers read from
 * the test session folder, OTPs read from the test mail outbox.
 * Refuses to run unless the database DSN contains "_test".
 */
putenv('BMS_ENV=test');
require dirname(__DIR__, 2) . '/php/bootstrap.php';
if (!str_contains((string)config('db_dsn'), '_test')) { exit("refusing: not the test database\n"); }

$BASE = rtrim((string)config('base_url'), '/');
$TMP = sys_get_temp_dir() . '/bms-audit';
if (!is_dir($TMP)) { mkdir($TMP, 0777, true); }
foreach (glob($TMP . '/*.jar') ?: [] as $f) { @unlink($f); }
$R = [];
function check(string $id, string $n, bool $ok, string $d = ''): void {
    global $R; $R[] = [$id, $n, $ok, $d];
    echo ($ok ? 'PASS' : 'FAIL') . "  [$id] $n" . ($d !== '' ? "  -- $d" : '') . "\n";
}
function http(string $m, string $p, array $post = [], string $who = 'g'): array {
    global $BASE, $TMP;
    $jar = $TMP . '/' . $who . '.jar';
    if (!is_file($jar)) { file_put_contents($jar, ''); }
    $ch = curl_init($BASE . $p);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'BMS-AUDIT']);
    // Optional simulated client IP (honoured only because the TEST config trusts 127.0.0.1 as a proxy).
    if (!empty($GLOBALS['FORWARDED_FOR'])) { curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Forwarded-For: ' . $GLOBALS['FORWARDED_FOR']]); }
    if ($m === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = (string)curl_exec($ch);
    $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $head = substr($raw, 0, $hs); $body = substr($raw, $hs);
    return ['s' => $st, 'b' => $body, 'h' => $head, 'l' => preg_match('/^Location:\s*(.+)$/mi', $head, $mm) ? trim($mm[1]) : ''];
}
function csrf(string $html): string { return preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $m) ? $m[1] : ''; }
function sid(string $who): string {
    global $TMP;
    foreach (file($TMP . '/' . $who . '.jar', FILE_IGNORE_NEW_LINES) as $l) {
        if (str_starts_with($l, '#HttpOnly_')) { $l = substr($l, 10); } elseif ($l === '' || $l[0] === '#') { continue; }
        $p = explode("\t", $l);
        if (count($p) >= 7 && $p[5] === 'BMS_SESSION') { return $p[6]; }
    }
    return '';
}
function sess_file(string $who): string { return (string)(config('session_path') ?: STORAGE_DIR . '/sessions') . '/sess_' . sid($who); }
function captcha(string $form, string $who): string {
    http('GET', '/captcha?form=' . $form, [], $who);
    $d = is_file(sess_file($who)) ? (string)file_get_contents(sess_file($who)) : '';
    return preg_match('/s:' . strlen($form) . ':"' . $form . '";a:2:\{s:6:"answer";s:\d+:"([A-Z0-9]+)"/', $d, $m) ? $m[1] : '';
}
function codes(string $email, string $subject = ''): string {
    $files = glob(STORAGE_DIR . '/mail_outbox/*.txt') ?: []; rsort($files);
    foreach ($files as $f) { $t = (string)file_get_contents($f);
        if (stripos($t, 'To: ' . $email) === 0 && ($subject === '' || stripos($t, $subject) !== false) && preg_match('/Your code: (\d{6})/', $t, $m)) { return $m[1]; } }
    return '';
}
function root(): PDO { static $p = null; return $p ??= new PDO((string)config('db_dsn'), 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); }
function q(string $sql, array $p = []): array { $s = root()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function x(string $sql, array $p = []): void { root()->prepare($sql)->execute($p); }
function clear_throttles(): void { root()->exec("DELETE FROM login_state"); root()->exec("DELETE FROM ip_blocks"); root()->exec("DELETE FROM activity_log WHERE event_type IN ('LOGIN_FAILED','RECOVERY_ANSWER_FAILED')"); }
function reg_payload(array $o = []): array {
    static $n = 0; $n++;
    $u = 'aud' . date('His') . $n;
    return array_merge(['id_number' => '77' . random_int(10, 99) . '-' . random_int(1000, 9999), 'first_name' => 'Maria', 'middle_name' => '',
        'family_name' => 'Santos', 'name_extension' => '', 'birthdate' => date('Y-m-d', strtotime('-25 years')), 'street' => '12 Rizal Street',
        'barangay' => 'Doongan', 'city' => 'Butuan', 'province' => 'Agusan', 'country' => 'Philippines', 'zip_code' => '8600',
        'contact_number' => '09171234567', 'account_type' => 'Renter',
        'id_expiry_date' => date('Y-m-d', strtotime('+3 years')), 'affiliation' => 'CSU Cabadbaran', 'email' => $u . '@example.com', 'username' => $u,
        'password' => 'Strong#Pass123', 'password_confirm' => 'Strong#Pass123', 'question_1' => '1', 'answer_1' => 'Blue',
        'question_2' => '4', 'answer_2' => 'Green', 'question_3' => '8', 'answer_3' => 'Red', 'privacy_consent' => '1'], $o);
}
function register(array $data, string $who): array {
    $t = csrf(http('GET', '/register', [], $who)['b']);
    return http('POST', '/register', $data + ['csrf_token' => $t, 'captcha' => captcha('register', $who)], $who);
}
function field_error_text(string $html, string $field): string {
    return preg_match('~data-error-for="' . $field . '"[^>]*>(.*?)</~s', $html, $m) ? trim(html_entity_decode(strip_tags($m[1]))) : '';
}
function login_post(string $user, string $pw, string $who): array {
    $t = csrf(http('GET', '/login', [], $who)['b']);
    return http('POST', '/login', ['csrf_token' => $t, 'username' => $user, 'password' => $pw, 'captcha' => captcha('login', $who)], $who);
}
function verified_user(string $who): array {
    $d = reg_payload(); $r = register($d, $who);
    $op = http('GET', '/verify-otp', [], $who);
    http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($d['email'], 'Verify')], $who);
    return $d;
}

/** multipart/form-data POST (file uploads). $files: [fieldName => [path, mime, uploadName], ...] with fieldName like "photos[0]". */
function http_multipart(string $p, array $fields, array $files, string $who): array {
    global $BASE, $TMP;
    $jar = $TMP . '/' . $who . '.jar';
    if (!is_file($jar)) { file_put_contents($jar, ''); }
    $body = [];
    $flat = static function (array $a, string $prefix = '') use (&$flat, &$body): void {
        foreach ($a as $k => $v) { $key = $prefix === '' ? (string)$k : $prefix . '[' . $k . ']'; is_array($v) ? $flat($v, $key) : $body[$key] = (string)$v; }
    };
    $flat($fields);
    foreach ($files as $name => [$path, $mime, $upName]) { $body[$name] = new CURLFile($path, $mime, $upName); }
    $ch = curl_init($BASE . $p);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => 'BMS-AUDIT']);
    $raw = (string)curl_exec($ch);
    $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $head = substr($raw, 0, $hs);
    return ['s' => $st, 'b' => substr($raw, $hs), 'h' => $head, 'l' => preg_match('/^Location:\s*(.+)$/mi', $head, $mm) ? trim($mm[1]) : ''];
}

/** Registers, verifies and fully signs in (password + CAPTCHA + OTP) a new account. Returns the payload. */
function signed_in_user(string $who, array $over = []): array {
    $d = reg_payload($over); register($d, $who);
    $op = http('GET', '/verify-otp', [], $who);
    http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($d['email'], 'Verify')], $who);
    clear_throttles();
    login_post($d['username'], $d['password'], $who);
    $op = http('GET', '/verify-otp', [], $who);
    http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($d['email'], 'log-in')], $who);
    return $d;
}

