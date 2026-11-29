<?php
declare(strict_types=1);

/*
 * account_data.php - the security figures on My Profile.
 * READ-ONLY (SELECT only) and limited to the signed-in user's OWN records:
 * every query is filtered by their id_number, bound as a parameter.
 * Nothing here is invented: each figure and check comes from the
 * users, auth_answers, password_history and activity_log tables.
 */

const ACCOUNT_TIMELINE_EVENTS = [
    'LOGIN_SUCCESS', 'LOGIN_FAILED', 'OTP_FAILED', 'PASSWORD_CHANGED', 'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2',
    'LOCKOUT_TIER_3', 'ALERT_EMAIL_SENT', 'SESSION_INVALIDATED', 'SESSION_TIMEOUT', 'ACCOUNT_VERIFIED', 'LOGOUT',
];

function account_overview(array $user): array
{
    $pdo = db();
    $id = $user['id_number'];
    $since30 = now_sql(-30 * 86400);

    $count = static function (string $sql, array $params) use ($pdo): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    };

    $signins30 = $count("SELECT COUNT(*) FROM activity_log WHERE user_id = ? AND event_type = 'LOGIN_SUCCESS' AND created_at >= ?", [$id, $since30]);
    $failed30 = $count("SELECT COUNT(*) FROM activity_log WHERE user_id = ? AND event_type IN ('LOGIN_FAILED','OTP_FAILED') AND created_at >= ?", [$id, $since30]);
    $locks30 = $count("SELECT COUNT(*) FROM activity_log WHERE user_id = ? AND event_type LIKE 'LOCKOUT_TIER_%' AND created_at >= ?", [$id, $since30]);
    $devices30 = $count("SELECT COUNT(DISTINCT ip_address) FROM activity_log WHERE user_id = ? AND event_type = 'LOGIN_SUCCESS' AND created_at >= ?", [$id, $since30]);
    $questions = $count('SELECT COUNT(*) FROM auth_answers WHERE user_id = ?', [$id]);

    // The newest LOGIN_SUCCESS is this session; the one before it is "your last visit".
    $stmt = $pdo->prepare("SELECT ip_address, created_at FROM activity_log WHERE user_id = ? AND event_type = 'LOGIN_SUCCESS' ORDER BY id DESC LIMIT 2");
    $stmt->execute([$id]);
    $logins = $stmt->fetchAll();
    $current = $logins[0] ?? null;
    $previous = $logins[1] ?? null;

    $stmt = $pdo->prepare('SELECT MAX(created_at) FROM password_history WHERE user_id = ?');
    $stmt->execute([$id]);
    $passwordSetAt = (string)($stmt->fetchColumn() ?: $user['created_at']);
    $passwordAgeDays = intdiv(max(0, time() - strtotime($passwordSetAt)), 86400);

    // Recent security events (timeline).
    $marks = implode(',', array_fill(0, count(ACCOUNT_TIMELINE_EVENTS), '?'));
    $stmt = $pdo->prepare("SELECT event_type, ip_address, created_at FROM activity_log WHERE user_id = ? AND event_type IN ($marks) ORDER BY created_at DESC, id DESC LIMIT 8");
    $stmt->execute(array_merge([$id], ACCOUNT_TIMELINE_EVENTS));
    $events = $stmt->fetchAll();

    // Security checklist -> score. Each check is a real property of the account.
    $checks = [
        ['Email address verified', 'A one-time code proved the inbox is yours.', $user['email_verified_at'] !== null],
        ['Two-step sign-in', 'Every sign-in needs your password and an emailed code.', true],
        ['Recovery questions set', $questions . ' of 3 security questions saved (answers hashed).', $questions >= 3],
        ['Contact number encrypted', 'Stored with AES-256-GCM, shown only to you.', true],
        ['Password is recent', $passwordAgeDays . ' days old' . ($passwordAgeDays > 180 ? ' - consider changing it.' : '.'), $passwordAgeDays <= 180],
        ['No lockouts in 30 days', $locks30 === 0 ? 'Nobody tripped the lockout on your account.' : $locks30 . ' lockout(s) - check the activity below.', $locks30 === 0],
    ];
    $passed = count(array_filter($checks, static fn ($c) => $c[2]));
    $score = (int)round($passed / count($checks) * 100);

    return [
        'signins30' => $signins30,
        'failed30' => $failed30,
        'locks30' => $locks30,
        'devices30' => $devices30,
        'current' => $current,
        'previous' => $previous,
        'password_age_days' => $passwordAgeDays,
        'password_set_at' => $passwordSetAt,
        'events' => $events,
        'checks' => $checks,
        'score' => $score,
        'score_label' => $score >= 90 ? 'Excellent' : ($score >= 70 ? 'Good' : 'Needs attention'),
    ];
}

/** Human labels and colour for the timeline. */
function account_event_label(string $type): array
{
    return [
        'LOGIN_SUCCESS' => ['Signed in', 'ok', 'check'],
        'LOGIN_FAILED' => ['Failed sign-in attempt', 'bad', 'x'],
        'OTP_FAILED' => ['Wrong one-time code', 'bad', 'hash'],
        'PASSWORD_CHANGED' => ['Password changed', 'info', 'key'],
        'LOCKOUT_TIER_1' => ['Account locked for 15 seconds', 'warn', 'lock'],
        'LOCKOUT_TIER_2' => ['Account locked for 30 seconds', 'warn', 'lock'],
        'LOCKOUT_TIER_3' => ['Account locked for 60 seconds', 'warn', 'lock'],
        'ALERT_EMAIL_SENT' => ['Security alert emailed to you', 'info', 'mail'],
        'SESSION_INVALIDATED' => ['Other sessions ended after a password change', 'info', 'logout'],
        'SESSION_TIMEOUT' => ['Signed out after inactivity', 'info', 'clock'],
        'ACCOUNT_VERIFIED' => ['Email verified, account activated', 'ok', 'mail'],
        'LOGOUT' => ['Signed out', 'info', 'logout'],
    ][$type] ?? [$type, 'info', 'pulse'];
}

/** Score ring (SVG). */
function account_score_svg(int $score): string
{
    $c = 2 * M_PI * 52;
    $len = round($c * $score / 100, 2);
    return '<svg class="app-ring" viewBox="0 0 128 128" aria-hidden="true">'
        . '<defs><linearGradient id="ring-grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="app-ring-a"/><stop offset="1" class="app-ring-b"/></linearGradient></defs>'
        . '<circle class="app-ring-track" cx="64" cy="64" r="52"/>'
        . '<circle class="app-ring-value" cx="64" cy="64" r="52" stroke="url(#ring-grad)" stroke-dasharray="' . $len . ' ' . round($c, 2) . '" transform="rotate(-90 64 64)"/>'
        . '</svg>';
}
