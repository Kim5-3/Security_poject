<?php
declare(strict_types=1);

/*
 * scripts/monitor.php - automated scan of the activity log (handout section 14).
 *
 * Run from the Web folder:   php scripts/monitor.php
 *
 * Reads the last 24 hours of activity_log and detects:
 *   1. IP over threshold  - one IP with >= 10 failures inside any 10-minute window, any usernames  [HIGH]
 *   2. Account targeted   - one username with failures from >= 3 different IPs                     [MED]
 *   3. OTP guessing       - >= 5 OTP_FAILED for one account inside any 10-minute window             [MED]
 *   4. Off-hours log-in   - a LOGIN_SUCCESS between 12:00 AM and 5:00 AM Philippine time           [LOW]
 * Each finding is written to security_flags. The UNIQUE key
 * (pattern, target, flag_day) means the same finding is never stored twice
 * on the same day. All queries are prepared statements.
 *
 * This file is outside the web root, so a browser cannot reach it; if a web
 * server were ever pointed at it, the check below answers "Page Not Found".
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><title>Page Not Found</title><h1>Page Not Found</h1>');
}

require dirname(__DIR__) . '/php/bootstrap.php';

const MONITOR_WINDOW_SECONDS = 600;     // 10 minutes
const TARGETED_MIN_IPS = 3;
const OTP_GUESS_THRESHOLD = 5;
const OFF_HOURS_START = 0;              // 12:00 AM
const OFF_HOURS_END = 5;                // up to (not including) 5:00 AM

$pdo = db();
$since = now_sql(-86400);
$today = date('Y-m-d');

$stmt = $pdo->prepare('SELECT COUNT(*) FROM activity_log WHERE created_at >= ?');
$stmt->execute([$since]);
$scanned = (int)$stmt->fetchColumn();

/** Largest number of timestamps that fit inside one sliding window. */
function max_in_window(array $timestamps, int $windowSeconds): int
{
    sort($timestamps);
    $best = 0;
    $start = 0;
    foreach ($timestamps as $end => $t) {
        while ($t - $timestamps[$start] >= $windowSeconds) {
            $start++;
        }
        $best = max($best, $end - $start + 1);
    }
    return $best;
}

$findings = [];

// ---- Pattern 1: IP over threshold ---------------------------------------
$stmt = $pdo->prepare(
    "SELECT ip_address, username_typed, created_at FROM activity_log
     WHERE event_type IN ('LOGIN_FAILED','RECOVERY_ANSWER_FAILED') AND created_at >= ?"
);
$stmt->execute([$since]);
$byIp = [];
foreach ($stmt->fetchAll() as $row) {
    $byIp[$row['ip_address']]['times'][] = strtotime($row['created_at']);
    $byIp[$row['ip_address']]['users'][mb_strtolower((string)$row['username_typed'])] = true;
}
foreach ($byIp as $ip => $info) {
    $peak = max_in_window($info['times'], MONITOR_WINDOW_SECONDS);
    if ($peak >= IP_BLOCK_THRESHOLD) {
        $findings[] = ['IP over threshold', 'HIGH', (string)$ip,
            "$peak failures in 10 min, " . count($info['users']) . ' usernames (' . count($info['times']) . ' in 24 h)'];
    }
}

// ---- Pattern 2: Account targeted from 3+ IPs ----------------------------
$stmt = $pdo->prepare(
    "SELECT LOWER(username_typed) AS target, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS failures
     FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ? AND username_typed IS NOT NULL AND username_typed <> ''
     GROUP BY LOWER(username_typed) HAVING COUNT(DISTINCT ip_address) >= ?"
);
$stmt->execute([$since, TARGETED_MIN_IPS]);
foreach ($stmt->fetchAll() as $row) {
    $findings[] = ['Account targeted', 'MED', (string)$row['target'], "failures from {$row['ips']} IPs ({$row['failures']} failures)"];
}

// ---- Pattern 3: OTP guessing --------------------------------------------
$stmt = $pdo->prepare(
    "SELECT COALESCE(user_id, LOWER(username_typed)) AS account, username_typed AS username, created_at
     FROM activity_log WHERE event_type = 'OTP_FAILED' AND created_at >= ?"
);
$stmt->execute([$since]);
$byAccount = [];
foreach ($stmt->fetchAll() as $row) {
    $key = (string)$row['account'];
    $byAccount[$key]['times'][] = strtotime($row['created_at']);
    $byAccount[$key]['name'] = (string)($row['username'] ?? $key);
}
foreach ($byAccount as $info) {
    $peak = max_in_window($info['times'], MONITOR_WINDOW_SECONDS);
    if ($peak >= OTP_GUESS_THRESHOLD) {
        $findings[] = ['OTP guessing', 'MED', $info['name'], "$peak wrong OTPs in 10 min"];
    }
}

// ---- Pattern 4: Off-hours log-in (Philippine time) ----------------------
// created_at is stored in PHT, so HOUR() is the Philippine hour.
$stmt = $pdo->prepare(
    "SELECT username_typed, created_at, ip_address FROM activity_log
     WHERE event_type = 'LOGIN_SUCCESS' AND created_at >= ? AND HOUR(created_at) >= ? AND HOUR(created_at) < ?
     ORDER BY created_at"
);
$stmt->execute([$since, OFF_HOURS_START, OFF_HOURS_END]);
$seen = [];
foreach ($stmt->fetchAll() as $row) {
    $user = (string)$row['username_typed'];
    if (isset($seen[mb_strtolower($user)])) {
        continue;
    }
    $seen[mb_strtolower($user)] = true;
    $findings[] = ['Off-hours log-in', 'LOW', $user, 'log-in at ' . date('g:i A', strtotime($row['created_at'])) . " PHT from {$row['ip_address']}"];
}

// ---- Write flags (no duplicates for the same pattern + target + day) ----
$insert = $pdo->prepare('INSERT IGNORE INTO security_flags (pattern, severity, target, details, flag_day, created_at) VALUES (?, ?, ?, ?, ?, ?)');
$new = 0;
$existing = 0;
$lines = [];
foreach ($findings as [$pattern, $severity, $target, $details]) {
    $insert->execute([$pattern, $severity, mb_substr($target, 0, 100), mb_substr($details, 0, 255), $today, now_sql()]);
    $isNew = $insert->rowCount() === 1;
    $isNew ? $new++ : $existing++;
    $lines[] = sprintf('[%-4s] %-18s %-20s %s%s', $severity, $pattern, mb_strimwidth($target, 0, 20), $details, $isNew ? '' : '  (already flagged today)');
}

// ---- Console report ------------------------------------------------------
echo 'IT 107 Monitoring Report  -  ' . date('Y-m-d H:i') . " PHT\n";
echo 'System: ' . SYSTEM_NAME . "\n";
echo 'Scanned: ' . number_format($scanned) . " events (last 24 hours)\n";
echo str_repeat('-', 72) . "\n";
if (!$lines) {
    echo "No suspicious patterns found.\n";
}
foreach ($lines as $line) {
    echo $line . "\n";
}
echo str_repeat('-', 72) . "\n";
echo "New flags written: $new      Already flagged today: $existing\n";
