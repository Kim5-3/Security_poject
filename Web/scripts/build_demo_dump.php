<?php
declare(strict_types=1);
/*
 * scripts/build_demo_dump.php - builds the SQL dump deliverable (handout 16.2:
 * "All tables ... with at least 5 test records").
 *
 * It EMPTIES the TEST database and fills it by driving the real application
 * over HTTP, exactly like a browser would (registration, email OTP, log-in,
 * Forgot / Change Password, wrong passwords, wrong OTPs). Nothing is typed
 * into the tables by hand, so every row is genuine: Argon2id hashes, AES-256
 * encrypted contact numbers, real activity-log events. Then it runs
 * scripts/monitor.php (security flags), checks that EVERY table has at least
 * 5 rows, and exports database/boardmap_security_dump.sql with mysqldump.
 *
 * Test data only: fake people, @example.com addresses, documentation-only IP
 * ranges (198.51.100.0/24, 203.0.113.0/24, RFC 5737) sent as X-Forwarded-For,
 * which only the TEST config trusts. No live account or real inbox is used.
 *
 * START THE TEST SERVER FIRST (from the Web folder):
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe -S 127.0.0.1:8099 -t public public\router.php
 * THEN:
 *     $env:BMS_ENV="test"
 *     C:\xampp\php\php.exe scripts\build_demo_dump.php
 */
require __DIR__ . '/lib/e2e_helpers.php';

const DEMO_TABLES = ['users', 'auth_answers', 'otp_codes', 'login_state', 'ip_blocks', 'password_history', 'password_resets', 'activity_log', 'security_flags', 'boarding_houses', 'boarding_house_photos'];
const MYSQLDUMP = 'C:/xampp/mysql/bin/mysqldump.exe';
$out = dirname(__DIR__) . '/database/boardmap_security_dump.sql';

function step(string $text): void { echo "-- $text\n"; }
function must(bool $ok, string $what): void { if (!$ok) { fwrite(STDERR, "STOPPED: $what\n"); exit(1); } }
function as_ip(?string $ip): void { $GLOBALS['FORWARDED_FOR'] = $ip; }

// ---- 0. Start from an empty TEST database --------------------------------
step('emptying the TEST database');
root()->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (DEMO_TABLES as $t) { root()->exec("TRUNCATE TABLE `$t`"); }
root()->exec('SET FOREIGN_KEY_CHECKS = 1');
foreach (glob(STORAGE_DIR . '/mail_outbox/*.txt') ?: [] as $f) { @unlink($f); }
foreach (glob(STORAGE_DIR . '/ratelimit/*.json') ?: [] as $f) { @unlink($f); }

// ---- 1. Five registered, verified users (real registration form) ---------
$people = [
    ['2023-0101', 'Maria', 'Clara', 'Santos', 'Renter',               'Butuan',     'mariasantos', [1 => 'Bantay', 3 => 'Ramos', 8 => 'Adobo']],
    ['2023-0102', 'Jose', '',       'Reyes', 'Boarding House Owner',  'Cabadbaran', 'josereyes',   [2 => 'Pedro', 5 => 'Rizal', 7 => 'Central']],
    ['2023-0103', 'Ana', 'Luz',     'Garcia', 'Renter',               'Surigao',    'anagarcia',   [4 => 'Rosa', 6 => 'Bayan Ko', 1 => 'Mingming']],
    ['2023-0104', 'Paolo', '',      'Mendoza', 'Boarding House Owner', 'Bayugan',   'paolomendoza', [3 => 'Cruz', 7 => 'Libertad', 8 => 'Sinigang']],
    ['2023-0105', 'Liza', 'Mae',    'Torres', 'Renter',               'Nasipit',    'lizatorres',  [5 => 'Mabini', 2 => 'Joy', 6 => 'Lupang Hinirang']],
];
$firstPassword = 'Demo#Pass2026';
$newPassword = 'Changed#Pass2026';
$users = [];
step('registering 5 users through /register and verifying them by email OTP');
foreach ($people as $i => [$id, $first, $middle, $family, $type, $city, $uname, $answers]) {
    $qa = []; $n = 1;
    foreach ($answers as $q => $a) { $qa["question_$n"] = (string)$q; $qa["answer_$n"] = $a; $n++; }
    $data = reg_payload(array_merge([
        'id_number' => $id, 'first_name' => $first, 'middle_name' => $middle, 'family_name' => $family,
        'account_type' => $type, 'city' => $city, 'username' => $uname, 'email' => $uname . '@example.com',
        'contact_number' => '0917' . str_pad((string)(1000000 + $i * 111111), 7, '0', STR_PAD_LEFT),
        'password' => $firstPassword, 'password_confirm' => $firstPassword,
    ], $qa));
    $who = "u$i";
    $r = register($data, $who);
    must($r['s'] === 303, "registration of $uname (status {$r['s']})");
    $op = http('GET', '/verify-otp', [], $who);
    $v = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($data['email'], 'Verify')], $who);
    must(str_contains($v['l'], '/login'), "verification of $uname");
    $users[] = $data + ['answers_by_q' => $answers];
}

// ---- 2. One administrator (role is only ever set in the database) --------
step('creating the administrator in the database (as scripts/create_admin.php does)');
x('INSERT INTO users (id_number, first_name, middle_name, family_name, name_extension, birthdate, age, street, barangay, city, province, country, zip_code, email, username, password_hash, role, contact_number_enc, account_type, privacy_consent_at, email_verified_at, created_at)
   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
    '2023-0100', 'Admin', null, 'Demo', null, date('Y-m-d', strtotime('-30 years')), 30, '1 Main Street', 'Poblacion', 'Butuan', 'Agusan',
    'Philippines', '8600', 'demoadmin@example.com', 'demoadmin', password_hash($firstPassword, PASSWORD_ARGON2ID), 'admin',
    encrypt_field('09170000000'), 'Renter', now_sql(), now_sql(), now_sql(),
]);
x('INSERT INTO password_history (user_id, password_hash) SELECT id_number, password_hash FROM users WHERE id_number = ?', ['2023-0100']);

// ---- 3. Successful two-step log-ins (password + OTP) ----------------------
step('logging every account in (password, then email OTP)');
$login = function (string $uname, string $email, string $pw, string $who): bool {
    login_post($uname, $pw, $who);
    $op = http('GET', '/verify-otp', [], $who);
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($email, 'log-in')], $who);
    return $r['l'] === '/account' || $r['l'] === '/admin';
};
foreach ($users as $i => $u) { must($login($u['username'], $u['email'], $firstPassword, "s$i"), "log-in of {$u['username']}"); }
must($login('demoadmin', 'demoadmin@example.com', $firstPassword, 'adm'), 'admin log-in');
http('GET', '/admin/dashboard', [], 'adm');                      // ADMIN_VIEWED_DASHBOARD
http('GET', '/admin/dashboard', [], 's0');                       // a normal user is refused: ADMIN_ACCESS_DENIED

// ---- 3b. Owners submit boarding houses; the admin reviews them ------------
step('owners submit 6 boarding houses with photos; the admin approves 4 and rejects 1');
foreach (glob(listing_upload_dir() . '/*.jpg') ?: [] as $f) { @unlink($f); }   // test folder only (BMS_ENV=test)
$img = dirname(__DIR__) . '/public/images/';
$demoHouses = [
    // [owner session, name, address, price, rooms, available, amenities, photos, decision]
    ['s1', 'Villa Rosa Boarding House', 'P-3 Rizal Street, Barangay 5 (Poblacion), Cabadbaran City', 3500, 10, 4, ['wifi', 'water', 'own_cr', 'cctv'], ['cabadbaran-hero.jpg', 'hero-house-city.jpg'], 'approve'],
    ['s1', 'Casa Mia Dormitory', 'Purok 2, Barangay Comagascas, Cabadbaran City', 2500, 16, 6, ['wifi', 'shared_cr', 'kitchen', 'laundry'], ['hero-house-city.jpg'], 'approve'],
    ['s1', 'Greenview Ladies Dorm', 'Purok 5, Barangay Mabini, Cabadbaran City', 2800, 8, 8, ['wifi', 'water', 'study', 'cctv'], ['neon-city-home.jpg'], 'pending'],
    ['s3', 'Sunrise Student Residences', 'A. Mabini Street, Barangay 11 (Poblacion), Cabadbaran City', 4200, 12, 3, ['wifi', 'aircon', 'own_cr', 'furnished', 'parking'], ['hero-house.png', 'cabadbaran-hero.jpg'], 'approve'],
    ['s3', 'Riverside Bedspace', 'Purok 1, Barangay La Union, Cabadbaran City', 1500, 6, 2, ['water', 'shared_cr'], ['neon-city-home.jpg'], 'reject'],
    ['s3', 'Del Pilar Family Rooms', 'M. H. del Pilar Street, Barangay 7 (Poblacion), Cabadbaran City', 5000, 5, 0, ['wifi', 'water', 'electricity', 'kitchen', 'parking'], ['cabadbaran-hero.jpg'], 'approve'],
];
foreach ($demoHouses as $k => [$who, $name, $address, $price, $rooms, $avail, $amen, $pics, $decision]) {
    $files = [];
    foreach ($pics as $j => $pic) { $files["photos[$j]"] = [$img . $pic, str_ends_with($pic, '.png') ? 'image/png' : 'image/jpeg', $pic]; }
    $t = csrf(http('GET', '/owner/listings/new', [], $who)['b']);
    $r = http_multipart('/owner/listings/new', [
        'csrf_token' => $t, 'name' => $name, 'address' => $address, 'monthly_price' => (string)$price,
        'description' => "$name is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.",
        'total_rooms' => (string)$rooms, 'available_rooms' => (string)$avail, 'amenities' => $amen,
        'house_rules' => "Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.",
        'contact_phone' => '0917' . (5550001 + $k), 'contact_email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
    ], $files, $who);
    must($r['s'] === 303, "listing $name (status {$r['s']})");
    $hid = (int)q('SELECT id FROM boarding_houses WHERE name = ?', [$name])[0]['id'];
    if ($decision !== 'pending') {
        $t = csrf(http('GET', '/admin/approvals', [], 'adm')['b']);
        http('POST', '/admin/listings/decision', ['csrf_token' => $t, 'id' => $hid, 'decision' => $decision,
            'reason' => $decision === 'reject' ? 'Please upload clear photos of the actual rooms and the comfort room, and add the exact purok.' : ''], 'adm');
        must(q('SELECT status FROM boarding_houses WHERE id = ?', [$hid])[0]['status'] === ($decision === 'approve' ? 'approved' : 'rejected'), "decision on $name");
    }
}

// ---- 4. Forgot Password -> question -> reset OTP -> Change Password -------
step('running Forgot Password end to end for the 5 users');
foreach ($users as $i => $u) {
    $who = "fp$i";
    $t = csrf(http('GET', '/forgot-password', [], $who)['b']);
    http('POST', '/forgot-password', ['csrf_token' => $t, 'action' => 'identify', 'username' => $u['username'], 'captcha' => captcha('forgot', $who)], $who);
    $q = array_key_first($u['answers_by_q']);
    $page = http('GET', '/forgot-password', [], $who);
    $r = http('POST', '/forgot-password', ['csrf_token' => csrf($page['b']), 'action' => 'answer', 'question_no' => (string)$q,
        'answer' => $u['answers_by_q'][$q], 'answer_confirm' => $u['answers_by_q'][$q]], $who);
    must(str_contains($r['l'], '/verify-otp'), "security answer for {$u['username']}");
    $op = http('GET', '/verify-otp', [], $who);
    $r = http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => codes($u['email'], 'reset')], $who);
    must(str_contains($r['l'], '/change-password'), "reset OTP for {$u['username']}");
    $cp = http('GET', '/change-password', [], $who);
    $r = http('POST', '/change-password', ['csrf_token' => csrf($cp['b']), 'password' => $newPassword, 'password_confirm' => $newPassword], $who);
    must(str_contains($r['l'], '/login'), "password change for {$u['username']}");
}

// ---- 5. Wrong OTPs (monitoring pattern 3: OTP guessing) -------------------
step('entering wrong log-in codes for each user (OTP guessing)');
foreach ($users as $i => $u) {
    $who = "og$i";
    as_ip('198.51.100.' . (20 + $i));
    login_post($u['username'], $newPassword, $who);
    for ($k = 0; $k < 5; $k++) {                                   // 3 wrong cancel the code, the rest find no active code
        $op = http('GET', '/verify-otp', [], $who);
        http('POST', '/verify-otp', ['csrf_token' => csrf($op['b']), 'action' => 'verify', 'otp' => sprintf('%06d', 111111 * ($k + 1))], $who);
    }
}

// ---- 6. Account lockouts: 3 wrong passwords per user, each from its own IP --
step('locking each account with 3 wrong passwords (lockout tier 1 + alert email)');
foreach ($users as $i => $u) {
    as_ip('198.51.100.' . (40 + $i));
    for ($k = 0; $k < 3; $k++) { login_post($u['username'], 'Wrong#Guess' . $k, "lk$i"); }
}
// One username attacked from 3 different IPs (monitoring pattern 2: account targeted)
step('one username guessed from 3 different IPs (account targeted)');
foreach ([60, 61, 62] as $n) { as_ip("198.51.100.$n"); login_post('jdelacruz', 'Wrong#Guess9', "at$n"); }

// ---- 7. IP blocks: 10 failures from each of 5 IPs, any usernames ---------
step('blocking 5 IPs (10 failed log-ins each, different usernames)');
foreach (range(1, 5) as $n) {
    as_ip("203.0.113.$n");
    for ($k = 1; $k <= 10; $k++) { login_post("guest{$n}user{$k}", 'Wrong#Guess0', "ib{$n}_$k"); }
}
as_ip(null);

// ---- 8. Monitoring script writes security_flags ---------------------------
step('running scripts/monitor.php');
passthru('"' . PHP_BINARY . '" ' . escapeshellarg(__DIR__ . '/monitor.php'));

// ---- 9. Every table must have at least 5 rows -----------------------------
step('row counts');
$short = [];
foreach (DEMO_TABLES as $t) {
    $c = (int)q("SELECT COUNT(*) c FROM `$t`")[0]['c'];
    printf("   %-17s %d%s\n", $t, $c, $c < 5 ? '   <-- fewer than 5' : '');
    if ($c < 5) { $short[] = $t; }
}
must(!$short, 'tables with fewer than 5 rows: ' . implode(', ', $short));

// ---- 10. Export ------------------------------------------------------------
step('exporting with mysqldump');
preg_match('/dbname=([A-Za-z0-9_]+)/', (string)config('db_dsn'), $m);
preg_match('/port=(\d+)/', (string)config('db_dsn'), $pm);
$cmd = '"' . MYSQLDUMP . '" -h 127.0.0.1 -P ' . ($pm[1] ?? '3306') . ' -u root --single-transaction --skip-extended-insert --skip-dump-date --no-tablespaces '
     . escapeshellarg($m[1]) . ' ' . implode(' ', array_map('escapeshellarg', DEMO_TABLES));
$dump = shell_exec($cmd);
must(is_string($dump) && str_contains($dump, 'CREATE TABLE `users`'), 'mysqldump produced no output');
$header = "-- =====================================================================\n"
    . "-- BoardMap Security - SQL dump (handout 16.2). TEST DATA ONLY.\n"
    . "-- Generated " . date('Y-m-d H:i') . " PHT by scripts/build_demo_dump.php, which fills an empty\n"
    . "-- test database by driving the real application (registration, OTP, log-in,\n"
    . "-- Forgot / Change Password, failed log-ins) and then runs scripts/monitor.php.\n"
    . "-- Every table has at least 5 rows. People, emails (@example.com) and IPs\n"
    . "-- (RFC 5737 documentation ranges) are fictitious.\n"
    . "--\n"
    . "-- Passwords, security answers and OTPs are stored as hashes; contact numbers\n"
    . "-- are AES-256-GCM ciphertext made with the TEST key (config.test.php, not in Git).\n"
    . "-- Demo log-ins: the 5 users' current password is '$newPassword' (their first\n"
    . "-- password '$firstPassword' is in password_history); demoadmin uses '$firstPassword'.\n"
    . "-- Import into an empty database:  mysql -u root -P 3307 <dbname> < boardmap_security_dump.sql\n"
    . "-- =====================================================================\n\n";
file_put_contents($out, $header . $dump);
step('written ' . $out . ' (' . number_format(strlen($header . $dump)) . ' bytes)');
