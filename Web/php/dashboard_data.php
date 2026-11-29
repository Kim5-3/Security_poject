<?php
declare(strict_types=1);

/*
 * dashboard_data.php - every number on the security dashboard (handout 13.2).
 * READ-ONLY: this file only runs SELECT queries. All filter values are bound
 * as prepared-statement parameters, and the event type must be one of the
 * known types.
 */

/** Reads and cleans the filter values from the query string. */
function dashboard_filters(array $query): array
{
    $date = static function ($v): string {
        $v = is_string($v) ? trim($v) : '';
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    };
    $type = is_string($query['type'] ?? null) ? $query['type'] : '';
    $ip = is_string($query['ip'] ?? null) ? trim($query['ip']) : '';
    return [
        'from' => $date($query['from'] ?? ''),
        'to' => $date($query['to'] ?? ''),
        'type' => in_array($type, LOG_EVENT_TYPES, true) ? $type : '',
        'username' => mb_substr(is_string($query['username'] ?? null) ? trim($query['username']) : '', 0, 100),
        'ip' => preg_match('/^[0-9a-fA-F:.]{1,45}$/', $ip) ? $ip : '',
    ];
}

function count_events_since(string $type, string $since): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM activity_log WHERE event_type = ? AND created_at >= ?');
    $stmt->execute([$type, $since]);
    return (int)$stmt->fetchColumn();
}

function dashboard_data(array $filters): array
{
    $pdo = db();
    $now = now_sql();
    $today = date('Y-m-d 00:00:00');
    $dayAgo = now_sql(-86400);

    // 1. Today's summary cards
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_state WHERE locked_until > ?');
    $stmt->execute([$now]);
    $lockedNow = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT ip_address) FROM ip_blocks WHERE blocked_until > ?');
    $stmt->execute([$now]);
    $blockedNow = (int)$stmt->fetchColumn();
    $summary = [
        'login_success' => count_events_since('LOGIN_SUCCESS', $today),
        'login_failed' => count_events_since('LOGIN_FAILED', $today),
        'accounts_locked' => $lockedNow,
        'ips_blocked' => $blockedNow,
        'otp_sent' => count_events_since('OTP_SENT', $today),
        'otp_failed' => count_events_since('OTP_FAILED', $today),
        'alerts_sent' => count_events_since('ALERT_EMAIL_SENT', $today),
    ];

    // 2. Failed log-ins per hour, last 24 hours (24 buckets, empty hours = 0)
    $stmt = $pdo->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS hour_start, COUNT(*) AS total
         FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ? GROUP BY hour_start"
    );
    $stmt->execute([date('Y-m-d H:00:00', time() - 23 * 3600)]);
    $byHour = array_column($stmt->fetchAll(), 'total', 'hour_start');
    $hourly = [];
    for ($i = 23; $i >= 0; $i--) {
        $start = date('Y-m-d H:00:00', time() - $i * 3600);
        $hourly[] = ['label' => date('g A', strtotime($start)), 'hour' => $start, 'count' => (int)($byHour[$start] ?? 0)];
    }

    // 3. Top 5 IPs by failures in the last 24 hours, and whether each is blocked now
    $stmt = $pdo->prepare(
        "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames, MAX(created_at) AS last_seen
         FROM activity_log WHERE event_type IN ('LOGIN_FAILED','RECOVERY_ANSWER_FAILED') AND created_at >= ?
         GROUP BY ip_address ORDER BY failures DESC, last_seen DESC LIMIT 5"
    );
    $stmt->execute([$dayAgo]);
    $topIps = [];
    foreach ($stmt->fetchAll() as $row) {
        $remaining = ip_block_remaining($row['ip_address']);
        $topIps[] = [
            'ip' => $row['ip_address'], 'failures' => (int)$row['failures'], 'usernames' => (int)$row['usernames'],
            'last_seen' => format_pht($row['last_seen']), 'blocked' => $remaining > 0, 'blocked_for' => $remaining,
        ];
    }

    // 4. Flags written by scripts/monitor.php
    $flags = [];
    foreach ($pdo->query('SELECT pattern, severity, target, details, flag_day, created_at FROM security_flags ORDER BY created_at DESC, id DESC LIMIT 25')->fetchAll() as $f) {
        $f['created_at'] = format_pht($f['created_at']);
        $flags[] = $f;
    }

    // 5. Latest 50 events, filtered
    $where = [];
    $params = [];
    if ($filters['from'] !== '') { $where[] = 'created_at >= ?'; $params[] = $filters['from'] . ' 00:00:00'; }
    if ($filters['to'] !== '') { $where[] = 'created_at <= ?'; $params[] = $filters['to'] . ' 23:59:59'; }
    if ($filters['type'] !== '') { $where[] = 'event_type = ?'; $params[] = $filters['type']; }
    if ($filters['username'] !== '') { $where[] = 'username_typed LIKE ?'; $params[] = '%' . addcslashes($filters['username'], '%_\\') . '%'; }
    if ($filters['ip'] !== '') { $where[] = 'ip_address = ?'; $params[] = $filters['ip']; }
    $sql = 'SELECT id, event_type, username_typed, user_id, ip_address, user_agent, details, created_at FROM activity_log'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 50';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = [];
    foreach ($stmt->fetchAll() as $ev) {
        $ev['created_at'] = format_pht($ev['created_at']);
        $events[] = $ev;
    }

    return [
        'generated_at' => format_pht($now),
        'summary' => $summary,
        'threat' => dashboard_threat_level($summary),
        'hourly' => $hourly,
        'top_ips' => $topIps,
        'flags' => $flags,
        'events' => $events,
        'filters' => $filters,
    ];
}

/**
 * Threat level shown on the dashboard. A simple, explainable rule:
 *   high     - an IP address is blocked right now (10 failures in 10 minutes)
 *   elevated - an account is locked right now, or 10+ failed log-ins
 *              or 5+ failed OTPs today
 *   normal   - none of the above
 */
function dashboard_threat_level(array $s): array
{
    if ($s['ips_blocked'] > 0) {
        return ['level' => 'high', 'label' => 'High', 'why' => $s['ips_blocked'] . ' IP address(es) blocked for repeated failures.'];
    }
    if ($s['accounts_locked'] > 0 || $s['login_failed'] >= 10 || $s['otp_failed'] >= 5) {
        $why = $s['accounts_locked'] > 0
            ? $s['accounts_locked'] . ' account(s) locked right now.'
            : 'Unusual number of failed attempts today.';
        return ['level' => 'elevated', 'label' => 'Elevated', 'why' => $why];
    }
    return ['level' => 'normal', 'label' => 'Normal', 'why' => 'No blocked IPs or locked accounts.'];
}

/** Colour family for an event badge. */
function event_tone(string $type): string
{
    return match (true) {
        in_array($type, ['LOGIN_SUCCESS', 'ACCOUNT_VERIFIED', 'REGISTERED', 'PASSWORD_CHANGED', 'LOGOUT', 'LISTING_APPROVED'], true) => 'ok',
        in_array($type, ['LOGIN_FAILED', 'OTP_FAILED', 'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_ACCESS_DENIED', 'RECOVERY_ANSWER_FAILED', 'HONEYPOT_TRIGGERED', 'EMAIL_FAILED', 'ROLE_ACCESS_DENIED', 'LISTING_ACCESS_DENIED', 'UPLOAD_REJECTED'], true) => 'bad',
        str_starts_with($type, 'LOCKOUT') || in_array($type, ['IP_BLOCKED', 'LOGIN_BLOCKED', 'SESSION_TIMEOUT', 'LISTING_REJECTED'], true) => 'warn',
        default => 'info',
    };
}
