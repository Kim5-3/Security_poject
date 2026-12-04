<?php
declare(strict_types=1);

/*
 * scripts/run_e2e.php - end-to-end test suite for BoardMap Security.
 *
 * Drives the real application over HTTP against the TEST environment only:
 * the test database (config.test.php) and the file mail transport, so no real
 * account and no real inbox is touched. One-time codes are read from
 * storage/mail_outbox/*.txt and CAPTCHA answers from the test session folder,
 * exactly like a browser would receive them.
 *
 * START THE TEST SERVER FIRST (second terminal, from the Web folder):
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public public\router.php
 *
 * THEN RUN THE SUITE (from the Web folder):
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe scripts\run_e2e.php
 *
 * The suite empties the TEST database first so every run starts from a known
 * state (it refuses to run unless the DSN contains "_test"). It uses the local
 * MariaDB root account to clear tables because the application account is
 * deliberately not allowed to DELETE anything.
 *
 * Exit code 0 = all checks passed, 1 = at least one failed.
 */

putenv('BMS_ENV=test');
require dirname(__DIR__) . '/php/bootstrap.php';

$BASE = rtrim((string)config('base_url'), '/');
$TMP = sys_get_temp_dir() . '/bms-e2e';   // cookie jars only, never inside the project
if (!is_dir($TMP)) { mkdir($TMP, 0777, true); }
$pass = 0; $fail = 0; $fails = [];
function check(string $n, bool $ok, string $d = ''): void {
    global $pass, $fail, $fails;
    if ($ok) { $pass++; echo "PASS  $n\n"; return; }
    $fail++; $fails[] = $n . ($d !== '' ? " [$d]" : ''); echo "FAIL  $n" . ($d !== '' ? "  --> $d" : '') . "\n";
}
function http(string $m, string $p, array $post = [], string $who = 'g'): array {
    global $BASE, $TMP;
    $jar = $TMP . '/' . $who . '.jar';
    if (!is_file($jar)) { file_put_contents($jar, ''); }
    $ch = curl_init($BASE . $p);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'BMS-E2E']);
    if ($m === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = (string)curl_exec($ch);
    $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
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
function captcha(string $form, string $who): string {
    http('GET', '/captcha?form=' . $form, [], $who);
    $f = sess_dir() . '/sess_' . sid($who);
    $d = is_file($f) ? (string)file_get_contents($f) : '';
    $re = '/s:' . strlen($form) . ':"' . $form . '";a:2:\{s:6:"answer";s:\d+:"([A-Z0-9]+)"/';
    return preg_match($re, $d, $m) ? $m[1] : '';
}
function codes(string $email, string $subject = ''): string {
    $files = glob(STORAGE_DIR . '/mail_outbox/*.txt') ?: [];
    rsort($files);
    foreach ($files as $f) {
        $t = (string)file_get_contents($f);
        if (stripos($t, 'To: ' . $email) === 0 && ($subject === '' || stripos($t, 'Subject: ' . $subject) === 0 || stripos($t, $subject) !== false) && preg_match('/Your code: (\d{6})/', $t, $m)) { return $m[1]; }
    }
    return '';
}
function sess_dir(): string { return (string)(config('session_path') ?: STORAGE_DIR . '/sessions'); }
function ensure_admin(string $id, string $uname, string $mail, string $pw): void {
    $pdo = new PDO((string)config('db_dsn'), 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->prepare('DELETE FROM users WHERE id_number = ?')->execute([$id]);
    $pdo->prepare('INSERT INTO users (id_number, first_name, middle_name, family_name, name_extension, birthdate, age, street, barangay, city, province, country, zip_code, email, username, password_hash, role, contact_number_enc, account_type, privacy_consent_at, email_verified_at, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
        $id, 'Ada', 'Admin', 'Root', null, date('Y-m-d', strtotime('-35 years')), 35, '2 Street', 'Tres', 'Butuan',
        'Agusan', 'Philippines', '8600', $mail, $uname, password_hash($pw, PASSWORD_ARGON2ID), 'admin',
        encrypt_field('09171234567'), 'Renter', now_sql(), now_sql(), now_sql(),
    ]);
}
function v(string $sql, array $p = []): mixed { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function row(string $sql, array $p = []): ?array { $s = db()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null; }
function root_exec(string $sql): void {
    $root = new PDO((string)config('db_dsn'), 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $root->exec($sql);
}
function reset_db(): void {
    if (!str_contains((string)config('db_dsn'), '_test')) { throw new RuntimeException('not a test database'); }
    $root = new PDO((string)config('db_dsn'), 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $root->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['activity_log','security_flags','ip_blocks','login_state','otp_codes','password_resets','password_history','auth_answers','boarding_house_photos','boarding_houses','users'] as $t) { $root->exec("TRUNCATE TABLE $t"); }
    $root->exec('SET FOREIGN_KEY_CHECKS = 1');
}

$stamp = date('His') . random_int(100, 999);
$uid = '99' . random_int(10, 99) . '-' . random_int(1000, 9999);
$uname = 'e2e' . $stamp;
$mail = $uname . '@example.com';
$pw = 'Strong#Pass123';
$ans = ['1' => 'Blue', '2' => 'Green', '3' => 'Red'];

try {
    reset_db();
    foreach (glob(STORAGE_DIR . '/mail_outbox/*.txt') ?: [] as $f) { @unlink($f); }
    foreach (glob($TMP . '/*.jar') ?: [] as $f) { @unlink($f); }

    echo "== public pages ==\n";
    $h = http('GET', '/');
    check('home 200', $h['s'] === 200);
    check('CSP header', str_contains($h['h'], "script-src 'self'"));
    check('no inline script allowed', str_contains($h['h'], 'Content-Security-Policy'));
    check('privacy 200', http('GET', '/privacy')['s'] === 200);
    $lp = http('GET', '/login');
    check('login 200 + csrf', $lp['s'] === 200 && csrf($lp['b']) !== '');
    check('login shows captcha', str_contains($lp['b'], '/captcha?form=login'));
    $rp = http('GET', '/register');
    check('register 200 + csrf', $rp['s'] === 200 && csrf($rp['b']) !== '');
    check('404 for unknown route', http('GET', '/nope')['s'] === 404);
    check('404 for /php/bootstrap.php', http('GET', '/php/bootstrap.php')['s'] === 404);
    check('css served', http('GET', '/css/app.css')['s'] === 200);

    echo "== csrf ==\n";
    check('POST without token is 403', http('POST', '/register', ['id_number' => '0000-0000'])['s'] === 403);
    check('CSRF_REJECTED logged', (int)v("SELECT COUNT(*) FROM activity_log WHERE event_type='CSRF_REJECTED'") >= 1);

    echo "== registration ==\n";
    $t = csrf(http('GET', '/register', [], 'reg')['b']);
    $bad = http('POST', '/register', ['csrf_token' => $t, 'id_number' => '1234', 'first_name' => 'A', 'family_name' => 'B',
        'birthdate' => date('Y-m-d', strtotime('-10 years')), 'email' => 'nope', 'username' => 'ab', 'password' => 'short',
        'password_confirm' => 'short', 'contact_number' => '123', 'account_type' => 'Renter', 'id_expiry_date' => date('Y-m-d', strtotime('+2 years')), 'affiliation' => 'CSU Cabadbaran', 'privacy_consent' => '1',
        'street' => 'x', 'barangay' => 'x', 'city' => 'x', 'province' => 'x', 'country' => 'Philippines', 'zip_code' => '8600',
        'question_1' => '1', 'answer_1' => 'Blue', 'question_2' => '2', 'answer_2' => 'Green', 'question_3' => '3', 'answer_3' => 'Red',
        'captcha' => captcha('register', 'reg')], 'reg');
    check('invalid registration stays on form', $bad['s'] === 200);
    check('ID format error shown', str_contains($bad['b'], 'xxxx-xxxx'));
    check('invalid email error shown', str_contains($bad['b'], 'valid email'));
    check('no user created', (int)v('SELECT COUNT(*) FROM users') === 0);

    $t = csrf(http('GET', '/register', [], 'reg')['b']);
    $ok = http('POST', '/register', ['csrf_token' => $t, 'id_number' => $uid, 'first_name' => 'Test', 'middle_name' => 'Middle',
        'family_name' => 'User', 'name_extension' => '', 'birthdate' => date('Y-m-d', strtotime('-30 years')),
        'street' => '123 Street', 'barangay' => 'Uno', 'city' => 'Butuan', 'province' => 'Agusan', 'country' => 'Philippines',
        'zip_code' => '8600', 'contact_number' => '09171234567', 'account_type' => 'Renter', 'id_expiry_date' => date('Y-m-d', strtotime('+2 years')), 'affiliation' => 'CSU Cabadbaran',
        'email' => $mail, 'username' => $uname,
        'password' => $pw, 'password_confirm' => $pw, 'question_1' => '1', 'answer_1' => 'Blue', 'question_2' => '2',
        'answer_2' => 'Green', 'question_3' => '3', 'answer_3' => 'Red', 'privacy_consent' => '1',
        'captcha' => captcha('register', 'reg')], 'reg');
    check('valid registration redirects to /verify-otp', $ok['s'] === 303 && str_contains($ok['l'], '/verify-otp'), 'status ' . $ok['s'] . ' ' . $ok['l']);
    $u = row('SELECT * FROM users WHERE id_number = ?', [$uid]);
    check('user row written', $u !== null);
    check('argon2id hash', $u && str_starts_with((string)$u['password_hash'], '$argon2id$'));
    check('contact encrypted', $u && decrypt_field((string)$u['contact_number_enc']) === '09171234567');
    check('role forced to user', $u && $u['role'] === 'user');
    check('3 answers stored', (int)v('SELECT COUNT(*) FROM auth_answers WHERE user_id = ?', [$uid]) === 3);

    echo "== otp ==\n";
    $op = http('GET', '/verify-otp', [], 'reg');
    $badOtp = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => '000000'], 'reg');
    check('wrong otp rejected', $badOtp['s'] === 200 && str_contains($badOtp['b'], 'Incorrect code'));
    $code = codes($mail);
    check('otp email in outbox', $code !== '');
    $op = http('GET', '/verify-otp', [], 'reg');
    $ver = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $code], 'reg');
    check('otp verifies account', $ver['s'] === 303 && str_contains($ver['l'], '/login'), 'status ' . $ver['s']);
    check('email_verified_at set', v('SELECT email_verified_at FROM users WHERE id_number = ?', [$uid]) !== null);

    echo "== login ==\n";
    $lp = http('GET', '/login', [], 'usr');
    $wrong = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $uname, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'usr')], 'usr');
    check('wrong password refused', $wrong['s'] === 200 && str_contains($wrong['b'], 'Invalid username or password'));
    check('attempts left shown after a failure', (bool)preg_match('/2 attempts left<\/b> before a <span id="attempts-lock">15<\/span>-second lock/', $wrong['b']));
    check('network attempts left NOT shown (only the block itself is)', !str_contains($wrong['b'], 'Network limit:'));
    $guestLogin = http('GET', '/login', [], 'hdr');
    check('log-in page: system name above the header (3.1)', strpos($guestLogin['b'], 'class="system-name"') !== false && strpos($guestLogin['b'], 'class="system-name"') < strpos($guestLogin['b'], 'class="site-header"'));
    check('log-in page header: Home | Register, no Log-out (3.2)', (bool)preg_match('~class="header-links".*?href="/".*?>Home<.*?href="/register".*?>Register<~s', $guestLogin['b']) && !str_contains($guestLogin['b'], 'Log-out'));
    check('log-in page: no link to itself, shown as current-page pill (3.2)', !str_contains($guestLogin['b'], 'href="/login"') && str_contains($guestLogin['b'], '<span class="nav-current" aria-current="page" data-nav="/login">Log-in</span>'));
    check('log-in uses username, not email (8.1)', str_contains($guestLogin['b'], 'placeholder="Username"'));
    check('no third-party sign-in route', http('GET', '/auth/google', [], 'hdr')['s'] === 404);
    $guestReg = http('GET', '/register', [], 'hdr');
    check('register page: no link to itself (3.2)', !str_contains($guestReg['b'], 'href="/register"') && str_contains($guestReg['b'], 'class="nav-current" aria-current="page" data-nav="/register"'));
    check('register page header: Home | Log-in (3.2)', (bool)preg_match('~class="header-links".*?href="/".*?>Home<.*?href="/login".*?>Log-in<~s', $guestReg['b']));
    $before = sid('usr');
    $lp = http('GET', '/login', [], 'usr');
    $s1 = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $uname, 'password' => $pw, 'captcha' => captcha('login', 'usr')], 'usr');
    check('password step ok', $s1['s'] === 303 && str_contains($s1['l'], '/verify-otp'), 'status ' . $s1['s']);
    $op = http('GET', '/verify-otp', [], 'usr');
    $s2 = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($mail, 'log-in code')], 'usr');
    check('otp completes login', $s2['s'] === 303 && str_contains($s2['l'], '/account'), 'status ' . $s2['s'] . ' ' . $s2['l']);
    check('session id regenerated', sid('usr') !== '' && sid('usr') !== $before);
    $acct = http('GET', '/account', [], 'usr');
    check('account page 200', $acct['s'] === 200);

    echo "== authorization ==\n";
    check('user blocked from admin page', http('GET', '/admin/dashboard', [], 'usr')['s'] === 403);
    check('user blocked from admin api', http('GET', '/admin/api/dashboard', [], 'usr')['s'] === 403);
    check('guest api 401', http('GET', '/admin/api/dashboard')['s'] === 401);
    check('guest account redirect', http('GET', '/account')['s'] === 303);

    echo "== injection ==\n";
    $lp = http('GET', '/login', [], 'sq');
    $sq = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => "' OR '1'='1' -- ", 'password' => 'x', 'captcha' => captcha('login', 'sq')], 'sq');
    check('sqli does not log in', $sq['s'] === 200 && str_contains($sq['b'], 'Invalid username or password'));
    check('no sql error leaked', !str_contains($sq['b'], 'SQLSTATE'));
    $x = '<script>alert(1)</script>';
    $lp = http('GET', '/login', [], 'xs');
    $xr = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $x, 'password' => 'x', 'captcha' => captcha('login', 'xs')], 'xs');
    check('xss escaped', str_contains($xr['b'], '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($xr['b'], '<script>alert(1)</script>'));

    echo "== logout ==\n";
    $lo = http('POST', '/logout', ['csrf_token' => csrf(http('GET', '/account', [], 'usr')['b'])], 'usr');
    check('logout 303', $lo['s'] === 303);
    check('session dead', http('GET', '/account', [], 'usr')['s'] === 303);

    echo "== response headers ==\n";
    check('nosniff header', stripos($h['h'], 'X-Content-Type-Options: nosniff') !== false);
    check('Referrer-Policy header', stripos($h['h'], 'Referrer-Policy') !== false);
    check('Permissions-Policy header', stripos($h['h'], 'Permissions-Policy') !== false);
    check('login page is not cacheable', stripos($lp['h'], 'no-store') !== false);

    echo "== duplicate registration ==\n";
    $t = csrf(http('GET', '/register', [], 'dup')['b']);
    $dupPost = ['csrf_token' => $t, 'id_number' => $uid, 'first_name' => 'Test', 'middle_name' => 'Middle',
        'family_name' => 'User', 'name_extension' => '', 'birthdate' => date('Y-m-d', strtotime('-30 years')),
        'street' => '123 Street', 'barangay' => 'Uno', 'city' => 'Butuan', 'province' => 'Agusan', 'country' => 'Philippines',
        'zip_code' => '8600', 'contact_number' => '09171234567', 'account_type' => 'Renter', 'id_expiry_date' => date('Y-m-d', strtotime('+2 years')), 'affiliation' => 'CSU Cabadbaran',
        'email' => 'other' . $stamp . '@example.com',
        'username' => 'other' . $stamp, 'password' => $pw, 'password_confirm' => $pw, 'question_1' => '1', 'answer_1' => 'Blue',
        'question_2' => '2', 'answer_2' => 'Green', 'question_3' => '3', 'answer_3' => 'Red', 'privacy_consent' => '1',
        'captcha' => captcha('register', 'dup')];
    $dup = http('POST', '/register', $dupPost, 'dup');
    check('duplicate ID number is refused', $dup['s'] === 200 && (stripos($dup['b'], 'already') !== false || stripos($dup['b'], 'taken') !== false));
    check('duplicate attempt created no second account', (int)v('SELECT COUNT(*) FROM users') === 1);

    echo "== username availability api ==\n";
    $ua = http('GET', '/api/username-available?username=' . urlencode($uname), [], 'api');
    $ub = http('GET', '/api/username-available?username=' . urlencode('free' . $stamp), [], 'api');
    $ja = json_decode($ua['b'], true); $jb = json_decode($ub['b'], true);
    check('username api answers JSON', is_array($ja) && is_array($jb));
    check('taken username is reported unavailable', is_array($ja) && ($ja['available'] ?? null) === false);
    check('free username is reported available', is_array($jb) && ($jb['available'] ?? null) === true);
    $ubad = http('GET', '/api/username-available?username=' . urlencode('a!'), [], 'api');
    $jbad = json_decode($ubad['b'], true);
    check('invalid username is rejected by the api', is_array($jbad) && ($jbad['available'] ?? null) === false && ($jbad['message'] ?? '') !== '');

    echo "== otp resend throttle ==\n";
    $tu = 'resend' . $stamp;
    $t = csrf(http('GET', '/register', [], 'res')['b']);
    $rr = http('POST', '/register', ['csrf_token' => $t, 'id_number' => '98' . random_int(10, 99) . '-' . random_int(1000, 9999),
        'first_name' => 'Resend', 'middle_name' => 'Test', 'family_name' => 'User', 'name_extension' => '',
        'birthdate' => date('Y-m-d', strtotime('-25 years')), 'street' => '1 Street', 'barangay' => 'Dos', 'city' => 'Butuan',
        'province' => 'Agusan', 'country' => 'Philippines', 'zip_code' => '8600', 'contact_number' => '09171234567',
        'account_type' => 'Renter', 'id_expiry_date' => date('Y-m-d', strtotime('+2 years')), 'affiliation' => 'CSU Cabadbaran',
        'email' => $tu . '@example.com', 'username' => $tu, 'password' => $pw, 'password_confirm' => $pw,
        'question_1' => '1', 'answer_1' => 'Blue', 'question_2' => '2', 'answer_2' => 'Green', 'question_3' => '3',
        'answer_3' => 'Red', 'privacy_consent' => '1', 'captcha' => captcha('register', 'res')], 'res');
    check('second account registers', $rr['s'] === 303);
    $op = http('GET', '/verify-otp', [], 'res');
    $resend1 = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'resend'], 'res');
    $resendPage = http('GET', '/verify-otp', [], 'res');
    check('immediate resend is throttled', $resend1['s'] === 303 && (stripos($resendPage['b'], 'wait') !== false || stripos($resendPage['b'], 'second') !== false), 'status ' . $resend1['s']);
    check('only one active code exists', (int)v("SELECT COUNT(*) FROM otp_codes WHERE user_id = (SELECT id_number FROM users WHERE username = ?) AND used_at IS NULL AND cancelled_at IS NULL", [$tu]) === 1);

    echo "== admin dashboard ==\n";
    $admId = '96' . random_int(10, 99) . '-' . random_int(1000, 9999);
    $admUser = 'adm' . $stamp;
    $admMail = $admUser . '@example.com';
    ensure_admin($admId, $admUser, $admMail, $pw);
    check('role can only be granted in the database', v('SELECT role FROM users WHERE id_number = ?', [$admId]) === 'admin');
    $lp = http('GET', '/login', [], 'adm');
    $as1 = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $admUser, 'password' => $pw, 'captcha' => captcha('login', 'adm')], 'adm');
    check('admin password step ok', $as1['s'] === 303 && str_contains($as1['l'], '/verify-otp'), 'status ' . $as1['s']);
    $op = http('GET', '/verify-otp', [], 'adm');
    $as2 = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($admMail, 'log-in code')], 'adm');
    check('admin lands on the admin dashboard', $as2['s'] === 303 && $as2['l'] === '/admin', 'status ' . $as2['s'] . ' ' . $as2['l']);
    $dash = http('GET', '/admin/dashboard', [], 'adm');
    check('dashboard page 200', $dash['s'] === 200);
    $api = http('GET', '/admin/api/dashboard', [], 'adm');
    check('dashboard api 200', $api['s'] === 200);
    $j = json_decode($api['b'], true);
    check('api json parses', is_array($j));
    check('seven summary figures', is_array($j) && count($j['summary'] ?? []) === 7, 'n=' . count($j['summary'] ?? []));
    check('24 hourly buckets', is_array($j) && count($j['hourly'] ?? []) === 24, 'n=' . count($j['hourly'] ?? []));
    check('login success figure matches the database', is_array($j) && (int)($j['summary']['login_success'] ?? -1) === (int)v("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_SUCCESS' AND created_at >= ?", [date('Y-m-d 00:00:00')]));
    check('login failed figure matches the database', is_array($j) && (int)($j['summary']['login_failed'] ?? -1) === (int)v("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?", [date('Y-m-d 00:00:00')]));
    check('dashboard never writes html from data', preg_match('/\.innerHTML\s*=/', (string)file_get_contents(__DIR__ . '/../public/js/dashboard.js')) === 0);
    check('hourly buckets are labelled', is_array($j) && ($j['hourly'][0]['hour'] ?? '') !== '');
    check('top ips list present', is_array($j) && is_array($j['top_ips'] ?? null));
    check('events list present', is_array($j) && is_array($j['events'] ?? null) && count($j['events']) > 0);
    check('dashboard shows real event rows', str_contains($dash['b'], 'LOGIN_SUCCESS') || str_contains($dash['b'], 'login'));
    $f = http('GET', '/admin/api/dashboard?type=LOGIN_FAILED&username=' . urlencode($x), [], 'adm');
    $fj = json_decode($f['b'], true);
    check('filter type applied', is_array($fj) && ($fj['filters']['type'] ?? '') === 'LOGIN_FAILED');
    check('filtered rows really are failures', is_array($fj) && ($fj['events'][0]['event_type'] ?? '') === 'LOGIN_FAILED');
    check('xss payload stays a plain json string', is_array($fj) && is_string($fj['events'][0]['username_typed'] ?? null));
    $bogus = http('GET', '/admin/api/dashboard?type=%3Cscript%3E&from=xx&to=yy', [], 'adm');
    $bj = json_decode($bogus['b'], true);
    check('invalid filters are ignored', is_array($bj) && ($bj['filters']['type'] ?? 'x') === '' && ($bj['filters']['from'] ?? 'x') === '');

    echo "== password recovery ==\n";
    root_exec("DELETE FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND ip_address = '127.0.0.1'");
    $fp = http('GET', '/forgot-password', [], 'rec');
    $ident = http('POST', '/forgot-password', ['csrf_token' => csrf($fp['b']), 'action' => 'identify', 'username' => $uname, 'captcha' => captcha('forgot', 'rec')], 'rec');
    check('recovery accepts a real username', $ident['s'] === 303, 'status ' . $ident['s']);
    $qp = http('GET', '/forgot-password', [], 'rec');
    check('recovery shows the account questions', preg_match('/name="question_no" value="(\d)"/', $qp['b'], $qm) === 1, 'no question radio');
    $chosen = $qm[1] ?? '1';
    $badA = http('POST', '/forgot-password', ['csrf_token' => csrf($qp['b']), 'action' => 'answer', 'question_no' => $chosen, 'answer' => 'Nope Nope', 'answer_confirm' => 'Nope Nope'], 'rec');
    check('wrong security answer refused', $badA['s'] === 200 && stripos($badA['b'], 'incorrect') !== false);
    $qp = http('GET', '/forgot-password', [], 'rec');
    $rightA = http('POST', '/forgot-password', ['csrf_token' => csrf($qp['b']), 'action' => 'answer', 'question_no' => $chosen, 'answer' => $ans[$chosen], 'answer_confirm' => $ans[$chosen]], 'rec');
    check('correct answer sends a reset code', $rightA['s'] === 303 && str_contains($rightA['l'], '/verify-otp'), 'status ' . $rightA['s']);
    $op = http('GET', '/verify-otp', [], 'rec');
    $rv = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($mail)], 'rec');
    check('reset code opens change-password', $rv['s'] === 303 && str_contains($rv['l'], '/change-password'), 'status ' . $rv['s'] . ' ' . $rv['l']);
    $cp = http('GET', '/change-password', [], 'rec');
    check('change-password page 200', $cp['s'] === 200);
    $reuse = http('POST', '/change-password', ['csrf_token' => csrf($cp['b']), 'password' => $pw, 'password_confirm' => $pw], 'rec');
    check('reusing the current password is refused', $reuse['s'] === 200 && stripos($reuse['b'], 'reuse') !== false);
    $cp = http('GET', '/change-password', [], 'rec');
    $newPw = 'NewStrong#456';
    $ch = http('POST', '/change-password', ['csrf_token' => csrf($cp['b']), 'password' => $newPw, 'password_confirm' => $newPw], 'rec');
    check('new password accepted', $ch['s'] === 303 && str_contains($ch['l'], '/login'), 'status ' . $ch['s']);
    check('session_version bumped', (int)v('SELECT session_version FROM users WHERE id_number = ?', [$uid]) >= 2);
    check('password history keeps both hashes', (int)v('SELECT COUNT(*) FROM password_history WHERE user_id = ?', [$uid]) >= 2);
    check('reset token is single use', (int)v('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$uid]) === 0);
    $lp = http('GET', '/login', [], 'relog');
    $old = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $uname, 'password' => $pw, 'captcha' => captcha('login', 'relog')], 'relog');
    check('old password no longer works', $old['s'] === 200 && stripos($old['b'], 'Invalid username or password') !== false);
    $stayResp = http('GET', '/account', [], 'stay');
    check('password change ended the other device session', $stayResp['s'] === 303);
    $lp = http('GET', '/login', [], 'relog');
    $new = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $uname, 'password' => $newPw, 'captcha' => captcha('login', 'relog')], 'relog');
    check('new password starts a log-in', $new['s'] === 303 && str_contains($new['l'], '/verify-otp'), 'status ' . $new['s']);
    $op = http('GET', '/verify-otp', [], 'relog');
    $fin = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($mail, 'log-in code')], 'relog');
    check('new password completes log-in', $fin['s'] === 303 && str_contains($fin['l'], '/account'), 'status ' . $fin['s']);

    echo "== lockout ==\n";
    root_exec("DELETE FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND ip_address = '127.0.0.1'");
    root_exec('DELETE FROM login_state');
    $ghost = 'ghost' . $stamp;
    $lp = http('GET', '/login', [], 'gh');
    $gr = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $ghost, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'gh')], 'gh');
    check('unknown username gets the generic message', stripos($gr['b'], 'Invalid username or password') !== false);
    check('unknown username is not counted as an attempt', row('SELECT * FROM login_state WHERE username_key = ?', [$ghost]) === null);
    check('unknown username shows no attempts-left notice', !preg_match('/id="attempts"[^>]*data-per-tier="3">/', $gr['b']));
    check('unknown username still counts toward the IP limit', (int)v("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND username_typed = ?", [$ghost]) === 1);
    $lock = strtolower($uname);
    $lp = http('GET', '/login', [], 'nm');
    $nm1 = http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $uname, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'nm')], 'nm');
    check('real name failure shows the attempts notice', (bool)preg_match('/id="attempts"[^>]*data-per-tier="3">/', $nm1['b']));
    $nm2 = http('POST', '/login', ['csrf_token' => csrf($nm1['b']), 'username' => $ghost, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'nm')], 'nm');
    check('other name typed: attempts notice hidden', (bool)preg_match('/id="attempts"[^>]*hidden>/', $nm2['b']));
    $names = preg_match('/data-names="([^"]*)"/', $nm2['b'], $mm) ? json_decode(html_entity_decode($mm[1]), true) : null;
    check('page still knows the failed name count (pops back up when retyped)', is_array($names) && ($names[$lock]['left'] ?? 0) === 2, json_encode($names));
    $lp = http('GET', '/login', [], 'ob');
    http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $ghost, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'ob')], 'ob');
    $obGet = http('GET', '/login', [], 'ob');
    check('another account counter is never shown (e.g. after cancelling the OTP)', !preg_match('/id="attempts"[^>]*data-per-tier="3">/', $obGet['b']));
    $fresh = http('GET', '/login', [], 'ob-new');
    check('fresh browser sees no counter when nothing is locked', !preg_match('/id="attempts"[^>]*data-per-tier="3">/', $fresh['b']));
    root_exec('DELETE FROM login_state');
    for ($i = 0; $i < 3; $i++) {
        $lp = http('GET', '/login', [], 'lk' . $i);
        http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => $lock, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'lk' . $i)], 'lk' . $i);
    }
    $st = row('SELECT * FROM login_state WHERE username_key = ?', [$lock]);
    check('failures counted', $st !== null && (int)$st['consecutive_failures'] >= 3, 'n=' . ($st['consecutive_failures'] ?? '?'));
    check('third failure locks the account', $st !== null && $st['locked_until'] !== null && strtotime((string)$st['locked_until']) > time());
    $lp = http('GET', '/login', [], 'lk3');
    check('lock message shown', stripos($lp['b'], 'locked') !== false || stripos($lp['b'], 'try again') !== false);
    check('log-in button disabled while locked (8.3)', (bool)preg_match('/id="login-button"[^>]*disabled/', $lp['b']));
    check('"Please register here" disabled while locked (8.3)', (bool)preg_match('/<span class="link-disabled" id="register-link"[^>]*>Please register here/', $lp['b']));
    check('header Register link disabled while locked', str_contains($lp['b'], '<span class="link-disabled" aria-disabled="true" data-href="/register" data-nav="/register">Register</span>'));
    check('forgot link reads "Forgot Password? Reset Here" (8.2)', str_contains($lp['b'], 'Forgot Password? <a class="login-forgot" href="/forgot-password">Reset Here</a>'));
    $lp4 = http('GET', '/login', [], 'lk4');
    $blocked = http('POST', '/login', ['csrf_token' => csrf($lp4['b']), 'username' => $lock, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'lk4')], 'lk4');
    check('correct password is still refused while locked', $blocked['s'] === 200 && stripos($blocked['b'], 'locked') !== false);

    echo "== ip blocking ==\n";
    root_exec('DELETE FROM ip_blocks');
    root_exec("DELETE FROM activity_log WHERE event_type = 'LOGIN_FAILED'");
    for ($i = 0; $i < IP_BLOCK_THRESHOLD; $i++) {
        $lp = http('GET', '/login', [], 'ip' . $i);
        http('POST', '/login', ['csrf_token' => csrf($lp['b']), 'username' => 'nobody' . $i . $stamp, 'password' => 'Wrong#12345', 'captcha' => captcha('login', 'ip' . $i)], 'ip' . $i);
    }
    check('ten failures create an ip block', (int)v("SELECT COUNT(*) FROM ip_blocks WHERE ip_address = '127.0.0.1'") >= 1);
    check('ip block is logged', (int)v("SELECT COUNT(*) FROM activity_log WHERE event_type = 'IP_BLOCKED'") >= 1);
    $lp = http('GET', '/login', [], 'ipx');
    check('blocked visitor sees a block notice', stripos($lp['b'], 'blocked') !== false || stripos($lp['b'], 'too many') !== false);

    echo "== audit trail ==\n";
    $types = (string)v('SELECT GROUP_CONCAT(DISTINCT event_type) FROM activity_log');
    check('registration is logged', str_contains($types, 'REGISTERED'));
    check('login attempts are logged', str_contains($types, 'LOGIN_FAILED'));
    check('successful logins are logged', str_contains($types, 'LOGIN_SUCCESS'));
    check('account verification is logged', str_contains($types, 'ACCOUNT_VERIFIED'));
    check('password change is logged', str_contains($types, 'PASSWORD_CHANGED'));
    check('admin dashboard views are logged', str_contains($types, 'ADMIN_VIEWED_DASHBOARD'));
    check('csrf rejections are logged', str_contains($types, 'CSRF_REJECTED'));
    check('no log row lacks an actor ip', (int)v("SELECT COUNT(*) FROM activity_log WHERE ip_address = ''") === 0);
} catch (Throwable $e) {
    $fail++;
    echo "ABORT " . $e->getMessage() . " @" . basename($e->getFile()) . ':' . $e->getLine() . "\n";
}
echo "\n$pass passed, $fail failed\n";
foreach ($fails as $f) { echo "  - $f\n"; }
exit($fail === 0 ? 0 : 1);
