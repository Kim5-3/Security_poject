<?php
declare(strict_types=1);
/*
 * scripts/run_requirements_e2e.php - requirement-by-requirement checks for the
 * updated security settings (teacher's announcement) and handout sections
 * 4, 5, 6, 8, 10 and 12. Companion to scripts/run_e2e.php.
 *
 * Runs against the TEST server and TEST database only (refuses otherwise).
 * Waiting periods (5-minute OTP, 15-minute idle, lock expiry) are simulated by
 * moving the stored timestamps back, and the stored durations are checked to
 * the second, so the suite finishes in about a minute.
 *
 * START THE TEST SERVER FIRST (from the Web folder):
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public public\router.php
 * THEN:
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe scripts\run_requirements_e2e.php
 * Exit code 0 = all checks passed, 1 = at least one failed.
 */
require __DIR__ . '/lib/e2e_helpers.php';

try {
    foreach (glob(STORAGE_DIR . '/mail_outbox/*.txt') ?: [] as $f) { @unlink($f); }
    clear_throttles();

    echo "== registration limits ==\n";
    $r = register(reg_payload(['username' => 'abcde']), 'r1');
    check('T1', 'username of 5 chars refused', field_error_text($r['b'], 'username') === 'Username must be 6 to 20 characters.', field_error_text($r['b'], 'username'));
    $r = register(reg_payload(['username' => 'a' . str_repeat('b', 20)]), 'r1');
    check('T2', 'username of 21 chars refused', field_error_text($r['b'], 'username') === 'Username must be 6 to 20 characters.', field_error_text($r['b'], 'username'));
    $r = register(reg_payload(['username' => 'abcdef' . random_int(1000, 99999)]), 'r1');
    check('T1b', 'username of 6+ chars accepted (no username error)', field_error_text($r['b'], 'username') === '' && $r['s'] === 303, 'status ' . $r['s']);
    $r = register(reg_payload(['password' => 'Ab#1234', 'password_confirm' => 'Ab#1234']), 'r1');
    check('T3', 'password of 7 chars refused', field_error_text($r['b'], 'password') === 'Password must be at least 8 characters.', field_error_text($r['b'], 'password'));
    $long = 'Mar' . str_repeat('ia', 24);   // 51 characters
    $r = register(reg_payload(['first_name' => $long]), 'r1');
    check('T4', 'first name of 51 chars refused', str_contains(field_error_text($r['b'], 'first_name'), '2 to 50 characters'), mb_strlen($long) . ' chars: ' . field_error_text($r['b'], 'first_name'));
    $ok50 = 'Mar' . str_repeat('ia', 23) . 'a';   // 50 chars, ends "aa" (no triple)
    $r = register(reg_payload(['family_name' => $ok50]), 'r1');
    check('T4b', 'family name of exactly 50 chars accepted', field_error_text($r['b'], 'family_name') === '' , mb_strlen($ok50) . ' chars: ' . field_error_text($r['b'], 'family_name'));
    $first = reg_payload(); register($first, 'r2');
    $r = register(reg_payload(['username' => $first['username']]), 'r3');
    check('T5', 'duplicate username refused', field_error_text($r['b'], 'username') === 'This username is already taken.', field_error_text($r['b'], 'username'));
    $r = register(reg_payload(['username' => strtoupper($first['username'])]), 'r3');
    check('T5b', 'duplicate username in different case refused', field_error_text($r['b'], 'username') === 'This username is already taken.', field_error_text($r['b'], 'username'));
    // System fields 3 and 4 (handout 2.1 / 4.2): date + free text
    $sf = fn (array $o, string $field) => field_error_text(register(reg_payload($o), 'sf')['b'], $field);
    check('SF1', 'Valid ID Expiration Date is required', $sf(['id_expiry_date' => ''], 'id_expiry_date') === 'Valid ID Expiration Date is required.');
    check('SF2', 'expired ID refused', $sf(['id_expiry_date' => date('Y-m-d', strtotime('-1 day'))], 'id_expiry_date') === 'Your valid ID is already expired. Please use an ID that has not expired.');
    check('SF3', 'impossible date refused', $sf(['id_expiry_date' => '2030-02-31'], 'id_expiry_date') === 'Please enter a valid date for the Valid ID Expiration Date.');
    check('SF4', 'date more than 15 years ahead refused', $sf(['id_expiry_date' => date('Y-m-d', strtotime('+16 years'))], 'id_expiry_date') === 'Valid ID Expiration Date cannot be more than 15 years from today.');
    check('SF5', 'School / Workplace / Business is required', $sf(['affiliation' => '   '], 'affiliation') === 'School / Workplace / Business is required.');
    check('SF6', 'School / Workplace / Business refuses HTML and symbols', $sf(['affiliation' => '<b>CSU</b>'], 'affiliation') === "School / Workplace / Business may only use letters, numbers, spaces and . , ' & ( ) / -");
    check('SF7', 'School / Workplace / Business over 100 chars refused', $sf(['affiliation' => str_repeat('a', 101)], 'affiliation') === 'School / Workplace / Business must be 2 to 100 characters.');
    $srow = q('SELECT id_expiry_date, affiliation FROM users WHERE username = ?', [$first['username']])[0] ?? null;
    check('SF8', 'both fields saved on a valid registration', $srow && $srow['id_expiry_date'] === $first['id_expiry_date'] && $srow['affiliation'] === 'CSU Cabadbaran');
    $row = q('SELECT password_hash FROM users WHERE username = ?', [$first['username']])[0] ?? null;
    check('S-hash', 'password stored as Argon2id hash, not plain text', $row && str_starts_with($row['password_hash'], '$argon2id$') && !str_contains($row['password_hash'], 'Strong#Pass123'));
    $ans = q('SELECT answer_hash FROM auth_answers a JOIN users u ON u.id_number = a.user_id WHERE u.username = ?', [$first['username']]);
    check('S-ans', 'security answers stored hashed', count($ans) === 3 && !in_array(false, array_map(fn($a) => str_starts_with($a['answer_hash'], '$argon2id$'), $ans), true));

    echo "== authentication questions ==\n";
    $r = register(reg_payload(['question_2' => '1']), 'r4');
    check('T16', 'duplicate question refused', field_error_text($r['b'], 'question_2') === 'Choose three different questions.', field_error_text($r['b'], 'question_2'));
    $r = register(reg_payload(['question_3' => '9']), 'r4');
    check('T16b', 'question outside the Section 5 bank refused', field_error_text($r['b'], 'question_3') === 'Please choose a question from the list.', field_error_text($r['b'], 'question_3'));
    $r = register(reg_payload(['question_3' => '', 'answer_3' => '']), 'r4');
    check('T16c', 'skipping a question refused', field_error_text($r['b'], 'question_3') === 'Please choose a question.' && field_error_text($r['b'], 'answer_3') === 'Answer is required.');
    $p = reg_payload(['question_1' => '2', 'question_2' => '5', 'question_3' => '7']); register($p, 'r5');
    $qs = array_column(q('SELECT question_no FROM auth_answers a JOIN users u ON u.id_number = a.user_id WHERE u.username = ? ORDER BY question_no', [$p['username']]), 'question_no');
    check('T15', 'three different chosen questions saved as chosen', array_map('intval', $qs) === [2, 5, 7], implode(',', $qs));

    echo "== OTP ==\n";
    $u = reg_payload(); register($u, 'o1');
    $otp = q("SELECT o.* FROM otp_codes o JOIN users u ON u.id_number = o.user_id WHERE u.username = ? ORDER BY o.id DESC LIMIT 1", [$u['username']])[0];
    check('T12a', 'OTP expiry stored exactly 5 minutes after creation', strtotime($otp['expires_at']) - strtotime($otp['created_at']) === 300, (strtotime($otp['expires_at']) - strtotime($otp['created_at'])) . ' s');
    check('T12b', 'OTP stored hashed (not the 6 digits)', !preg_match('/^\d{6}$/', $otp['code_hash']) && str_starts_with($otp['code_hash'], '$'));
    $code = codes($u['email'], 'Verify');
    x('UPDATE otp_codes SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id = ?', [$otp['id']]);   // simulate 5 min passing
    $op = http('GET', '/verify-otp', [], 'o1');
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $code], 'o1');
    check('T13', 'correct code refused after expiry', str_contains($r['b'], 'This code has expired') || str_contains($r['b'], 'no longer valid'), 'status ' . $r['s']);

    $v = verified_user('o2');
    clear_throttles();
    login_post($v['username'], $v['password'], 'o2');
    $loginCode = codes($v['email'], 'log-in');
    $op = http('GET', '/verify-otp', [], 'o2');
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $loginCode], 'o2');
    check('T12', 'valid OTP before expiry logs in', $r['s'] === 303 && str_contains($r['l'], '/account'), $r['l']);
    $acc = http('GET', '/account', [], 'o2');
    $lt = csrf($acc['b']);
    http('POST', '/logout', ['csrf_token' => $lt], 'o2');
    x("UPDATE otp_codes o JOIN users u ON u.id_number = o.user_id SET o.created_at = DATE_SUB(o.created_at, INTERVAL 2 MINUTE) WHERE u.username = ?", [$v['username']]); // pass resend cooldown
    login_post($v['username'], $v['password'], 'o2');
    $op = http('GET', '/verify-otp', [], 'o2');
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $loginCode], 'o2');
    check('T14', 'used OTP cannot be reused', $r['s'] === 200 && str_contains($r['b'], 'Incorrect code'), 'status ' . $r['s']);
    $newCode = codes($v['email'], 'log-in');
    foreach (['000001', '000002'] as $bad) { $op = http('GET', '/verify-otp', [], 'o2'); http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $bad], 'o2'); }
    $op = http('GET', '/verify-otp', [], 'o2');
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => $newCode], 'o2');
    check('T14b', '3 wrong entries (incl. the reused one) cancel the code; right code then fails', $r['s'] === 200 && !str_contains((string)$r['l'], '/account'), 'status ' . $r['s']);

    echo "== forgot-password link and lockout tiers ==\n";
    clear_throttles();
    $L = verified_user('l0');
    $r1 = login_post($L['username'], 'Wrong#Pass1', 'l1');
    check('T6a', 'after 1 failure the Forgot link is NOT shown', !str_contains($r1['b'], 'Reset Here'));
    $r2 = login_post($L['username'], 'Wrong#Pass1', 'l1');
    check('T7', 'after 2 failures "Forgot Password? Reset Here" is shown', str_contains($r2['b'], 'Forgot Password? <a class="login-forgot" href="/forgot-password">Reset Here</a>'));
    $r3 = login_post($L['username'], 'Wrong#Pass1', 'l1');
    $st = q('SELECT * FROM login_state WHERE username_key = ?', [strtolower($L['username'])])[0];
    $dur = strtotime($st['locked_until']) - strtotime($st['last_failure_at']);
    check('T8', 'third failure locks for 15 seconds', (int)$st['consecutive_failures'] === 3 && $dur === 15, "failures {$st['consecutive_failures']}, lock {$dur}s");
    check('T8b', 'countdown shown with server seconds', str_contains($r3['b'], 'id="lockout"') && preg_match('/data-seconds="1[0-5]"/', $r3['b']) === 1);
    $r = login_post($L['username'], $L['password'], 'l1');
    check('T10', 'correct password refused while locked (no OTP step, lock box shown)', $r['s'] === 200 && $r['l'] === '' && str_contains($r['b'], 'id="lockout"'), 'status ' . $r['s'] . ' loc=' . $r['l']);
    $r = login_post($L['username'], $L['password'], 'l-fresh-cookies');
    check('T10b', 'lock survives a brand-new cookie jar (cleared cookies)', $r['s'] === 200 && $r['l'] === '' && str_contains($r['b'], 'id="lockout"'), 'status ' . $r['s'] . ' loc=' . $r['l']);
    $blockedLog = (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'LOGIN_BLOCKED' AND username_typed = ?", [$L['username']])[0]['c'];
    check('T10d', 'attempts while locked logged as LOGIN_BLOCKED', $blockedLog >= 2, "rows $blockedLog");
    $count = (int)q('SELECT consecutive_failures c FROM login_state WHERE username_key = ?', [strtolower($L['username'])])[0]['c'];
    check('T10c', 'attempts while locked are not counted', $count === 3, "count $count");
    x('UPDATE login_state SET locked_until = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE username_key = ?', [strtolower($L['username'])]); // lock expires
    for ($i = 0; $i < 3; $i++) { login_post($L['username'], 'Wrong#Pass1', 'l1'); }
    $st = q('SELECT * FROM login_state WHERE username_key = ?', [strtolower($L['username'])])[0];
    $dur = strtotime($st['locked_until']) - strtotime($st['last_failure_at']);
    check('T9a', '3 more failures (6 total) lock for 30 seconds', (int)$st['consecutive_failures'] === 6 && $dur === 30, "failures {$st['consecutive_failures']}, lock {$dur}s");
    x('UPDATE login_state SET locked_until = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE username_key = ?', [strtolower($L['username'])]);
    for ($i = 0; $i < 3; $i++) { login_post($L['username'], 'Wrong#Pass1', 'l1'); }
    $st = q('SELECT * FROM login_state WHERE username_key = ?', [strtolower($L['username'])])[0];
    $dur = strtotime($st['locked_until']) - strtotime($st['last_failure_at']);
    check('T9b', '3 more failures (9 total) lock for 60 seconds', (int)$st['consecutive_failures'] === 9 && $dur === 60, "failures {$st['consecutive_failures']}, lock {$dur}s");
    $tiers = array_column(q("SELECT event_type FROM activity_log WHERE event_type LIKE 'LOCKOUT_TIER_%' AND username_typed = ? ORDER BY id", [$L['username']]), 'event_type');
    check('T9c', 'LOCKOUT_TIER_1/2/3 logged once each', $tiers === ['LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3'], implode(',', $tiers));
    // success resets the counter
    x('UPDATE login_state SET locked_until = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE username_key = ?', [strtolower($L['username'])]);
    x("UPDATE otp_codes o JOIN users u ON u.id_number = o.user_id SET o.created_at = DATE_SUB(o.created_at, INTERVAL 2 MINUTE) WHERE u.username = ?", [$L['username']]);
    root()->exec("DELETE FROM activity_log WHERE event_type IN ('LOGIN_FAILED','RECOVERY_ANSWER_FAILED')"); root()->exec('DELETE FROM ip_blocks');
    login_post($L['username'], $L['password'], 'l2');
    $op = http('GET', '/verify-otp', [], 'l2');
    http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($L['email'], 'log-in')], 'l2');
    $c = (int)q('SELECT consecutive_failures c FROM login_state WHERE username_key = ?', [strtolower($L['username'])])[0]['c'];
    check('T-reset', 'successful log-in (password + OTP) resets the counter to 0', $c === 0, "count $c");

    echo "== IP blocking ==\n";
    clear_throttles();
    for ($i = 1; $i <= 9; $i++) { login_post('ghostuser' . $i . date('s'), 'Wrong#Pass1', 'ip' . $i); }
    $b = (int)q('SELECT COUNT(*) c FROM ip_blocks WHERE blocked_until > NOW()')[0]['c'];
    check('T11a', '9 failures across 9 usernames: not blocked yet', $b === 0, "blocks $b");
    login_post('ghostuserten', 'Wrong#Pass1', 'ip10');
    $blk = q('SELECT * FROM ip_blocks ORDER BY id DESC LIMIT 1')[0] ?? null;
    check('T11', '10th failure (any username) blocks the IP for 10 minutes', $blk && strtotime($blk['blocked_until']) - strtotime($blk['blocked_at']) === 600, $blk ? (strtotime($blk['blocked_until']) - strtotime($blk['blocked_at'])) . ' s' : 'no block');
    $r = login_post('someoneelse1', 'Wrong#Pass1', 'ip11');
    check('T11b', 'blocked IP refused even with a new username', str_contains($r['b'], 'from your network'));
    clear_throttles();
    for ($i = 0; $i < 9; $i++) { x("INSERT INTO activity_log (event_type, username_typed, ip_address, created_at) VALUES ('LOGIN_FAILED', ?, '127.0.0.1', DATE_SUB(NOW(), INTERVAL 11 MINUTE))", ['old' . $i]); }
    login_post('ghostfresh1', 'Wrong#Pass1', 'ip12');
    $b = (int)q('SELECT COUNT(*) c FROM ip_blocks WHERE blocked_until > NOW()')[0]['c'];
    check('T11c', 'failures older than 10 minutes are not counted (rolling window)', $b === 0, "blocks $b");
    clear_throttles();

    echo "== session idle timeout ==\n";
    $S = verified_user('s0');
    login_post($S['username'], $S['password'], 's1');
    $op = http('GET', '/verify-otp', [], 's1');
    http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($S['email'], 'log-in')], 's1');
    $setIdle = function (int $secondsAgo) {
        $f = sess_file('s1'); $d = (string)file_get_contents($f);
        file_put_contents($f, preg_replace('/last_activity\|i:\d+;/', 'last_activity|i:' . (time() - $secondsAgo) . ';', $d));
    };
    $setIdle(14 * 60);
    $a = http('GET', '/account', [], 's1');
    check('T17a', 'idle 14 min: still logged in', $a['s'] === 200);
    $acc = http('GET', '/account', [], 's1');
    check('T17b', 'body carries 900 s idle timeout for the warning script', str_contains($acc['b'], 'data-idle-seconds="900"'));
    $setIdle(15 * 60 + 5);
    $a = http('GET', '/account', [], 's1');
    check('T17', 'idle 15 min: session ended, sent to log-in', $a['s'] === 303 && str_contains($a['l'], '/login'), $a['s'] . ' ' . $a['l']);
    $k = http('POST', '/session/keepalive', ['csrf_token' => 'x'], 's1');
    check('T18', 'protected endpoint after expiry refuses (keepalive)', in_array($k['s'], [401, 403], true), 'status ' . $k['s']);
    $api = http('GET', '/admin/api/dashboard', [], 's1');
    check('T18b', 'admin JSON API after expiry returns 401 with empty body', $api['s'] === 401 && trim($api['b']) === '', 'status ' . $api['s']);
    $log = (int)q("SELECT COUNT(*) c FROM activity_log WHERE event_type = 'SESSION_TIMEOUT'")[0]['c'];
    check('T17c', 'SESSION_TIMEOUT logged', $log >= 1);

    echo "== fixes from the compliance audit ==\n";
    $lp = http('GET', '/login', [], 'fx');
    check('A13', 'limits reach the browser from settings.php', str_contains($lp['b'], 'data-username-min="' . USERNAME_MIN . '"')
        && str_contains($lp['b'], 'data-username-max="' . USERNAME_MAX . '"') && str_contains($lp['b'], 'data-password-min="' . PASSWORD_MIN . '"')
        && str_contains($lp['b'], 'data-name-max="' . NAME_MAX . '"'));
    $rateFile = STORAGE_DIR . '/ratelimit/username_check_' . hash('sha256', '127.0.0.1|' . config('app_secret')) . '.json';
    @unlink($rateFile);
    $codes = [];
    for ($i = 0; $i <= USERNAME_CHECK_LIMIT; $i++) { $codes[] = http('GET', '/api/username-available?username=probe' . $i . 'xx', [], 'fx')['s']; }
    $allowed = count(array_filter(array_slice($codes, 0, USERNAME_CHECK_LIMIT), fn($c) => $c === 200));
    check('I9', 'username check is rate-limited per IP (' . USERNAME_CHECK_LIMIT . ' allowed, then 429)', $allowed === USERNAME_CHECK_LIMIT && end($codes) === 429, "allowed $allowed, last " . end($codes));
    $fresh = http('GET', '/api/username-available?username=probezz', [], 'fx-new-cookies');
    check('I9b', 'rate limit survives new cookies (it is per IP)', $fresh['s'] === 429, 'status ' . $fresh['s']);
    @unlink($rateFile);

    // Forgot Password lockout countdown: m:ss, full lock length, no stray "seconds"
    clear_throttles();
    $F = verified_user('f0');
    for ($i = 0; $i < 3; $i++) { login_post($F['username'], 'Wrong#Pass1', 'f1'); }
    $t = csrf(http('GET', '/forgot-password', [], 'f2')['b']);
    http('POST', '/forgot-password', ['csrf_token' => $t, 'action' => 'identify', 'username' => $F['username'], 'captcha' => captcha('forgot', 'f2')], 'f2');
    $fp = http('GET', '/forgot-password', [], 'f2');
    check('H6', 'Forgot Password countdown shows m:ss with the full lock length', (bool)preg_match('~id="lockout-text">0:1\d</span></strong>\.~', $fp['b'])
        && str_contains($fp['b'], 'data-total="15"') && !str_contains($fp['b'], '</span> seconds'));
    $home = http('GET', '/', [], 'fx');
    check('K10', 'footer copyright names the owner from config', str_contains($home['b'], '&copy; ' . date('Y') . ' ' . e((string)config('copyright_owner')) . '. All rights reserved.'));
    clear_throttles();
} catch (Throwable $e) {
    echo 'ERROR ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n";
}
// Monitoring pattern 4: off-hours log-in (12:00-5:00 AM PHT). A 2:30 AM log-in
// inside the last 24 hours must be flagged; a 6:00 AM one must not.
$night = strtotime(date('Y-m-d 02:30:00'));
if ($night > time()) { $night -= 86400; }
$morning = strtotime(date('Y-m-d 06:00:00'));
if ($morning > time()) { $morning -= 86400; }
$nu = 'nightowl' . date('His');
$mu = 'earlybird' . date('His');
foreach ([[$nu, $night], [$mu, $morning]] as [$who, $at]) {
    x("INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at) VALUES ('LOGIN_SUCCESS', ?, NULL, '192.0.2.44', 'BMS-AUDIT', 'off-hours test', ?)", [$who, date('Y-m-d H:i:s', $at)]);
}
$monitorOut = (string)shell_exec('"' . PHP_BINARY . '" ' . escapeshellarg(__DIR__ . '/monitor.php') . ' 2>&1');
$flags = array_column(q("SELECT target FROM security_flags WHERE pattern = 'Off-hours log-in'"), 'target');
check('M4', 'monitor flags a 2:30 AM log-in as off-hours', in_array($nu, $flags, true), $monitorOut === '' ? 'no monitor output' : '');
check('M4b', 'monitor does not flag a 6:00 AM log-in', !in_array($mu, $flags, true));

clear_throttles();
$p = count(array_filter($R, fn($r) => $r[2])); $f = count($R) - $p;
echo "\n$p passed, $f failed\n";
exit($f === 0 ? 0 : 1);
