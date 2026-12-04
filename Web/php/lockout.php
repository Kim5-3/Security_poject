<?php
declare(strict_types=1);

/*
 * lockout.php - progressive account lockout (handout 8.3) and IP blocking
 * (protection 5). Everything is stored in MySQL with server timestamps, so
 * reloading, clearing cookies or re-enabling the button changes nothing.
 *
 * ACCOUNT LOCKOUT
 *   Counted per registered username (lower-cased). On the log-in page an
 *   unknown username is NOT an attempt: it gets no counter and no lock,
 *   and only counts toward the IP limit below (design decision).
 *     3 consecutive failures -> locked 15 s  (tier 1, alert email)
 *     6 consecutive failures -> locked 30 s  (tier 2, alert email)
 *     9 consecutive failures -> locked 60 s  (tier 3, alert email)
 *   The counter is NOT reset when a countdown ends - only a fully
 *   successful log-in (password + OTP) or a password change resets it.
 *   A wrong Forgot Password answer counts as a failure too.
 *
 * IP BLOCKING
 *   10 failures from one IP within 10 minutes, across ANY usernames,
 *   blocks that IP for 10 minutes.
 */

function username_key(string $typed): string
{
    return mb_substr(mb_strtolower(trim($typed)), 0, 100);
}

function login_state(string $usernameKey): array
{
    $stmt = db()->prepare('SELECT * FROM login_state WHERE username_key = ?');
    $stmt->execute([$usernameKey]);
    return $stmt->fetch() ?: ['username_key' => $usernameKey, 'consecutive_failures' => 0, 'locked_until' => null, 'alerted_tier' => 0];
}

/** Seconds left on the account lockout (0 = not locked). */
function account_lock_remaining(string $usernameKey): int
{
    $state = login_state($usernameKey);
    return $state['locked_until'] ? max(0, strtotime($state['locked_until']) - time()) : 0;
}

/** Seconds left on an IP block (0 = not blocked). */
function ip_block_remaining(string $ip): int
{
    $stmt = db()->prepare('SELECT MAX(blocked_until) FROM ip_blocks WHERE ip_address = ? AND blocked_until > ?');
    $stmt->execute([$ip, now_sql()]);
    $until = $stmt->fetchColumn();
    return $until ? max(0, strtotime((string)$until) - time()) : 0;
}

/**
 * The most recent lockout from this IP. Used only to SHOW the countdown on
 * the log-in page after cookies were cleared (enforcement is per username).
 */
function latest_state_for_ip(string $ip): ?array
{
    $stmt = db()->prepare('SELECT * FROM login_state WHERE last_ip = ? ORDER BY last_failure_at DESC LIMIT 1');
    $stmt->execute([$ip]);
    return $stmt->fetch() ?: null;
}

/**
 * Records one failed attempt (wrong password, unknown username, or wrong
 * recovery answer). $user is the matching account or null.
 * Returns ['failures' => int, 'lock_seconds' => int].
 */
function record_failure(string $usernameTyped, ?array $user): array
{
    $pdo = db();
    $key = username_key($usernameTyped);
    $ip = client_ip();
    $alertTier = 0;

    $pdo->beginTransaction();
    try {
        // Lock this username's row so two parallel requests cannot both count as "first".
        $stmt = $pdo->prepare('SELECT * FROM login_state WHERE username_key = ? FOR UPDATE');
        $stmt->execute([$key]);
        $state = $stmt->fetch();
        $failures = ($state ? (int)$state['consecutive_failures'] : 0) + 1;
        $alerted = $state ? (int)$state['alerted_tier'] : 0;

        $lockSeconds = lockout_seconds_for($failures);
        $now = time();   // one clock reading: the lock lasts exactly $lockSeconds
        $lockedUntil = $lockSeconds > 0 ? date('Y-m-d H:i:s', $now + $lockSeconds) : ($state['locked_until'] ?? null);
        $tier = $lockSeconds > 0 ? lockout_tier_for($failures) : 0;
        if ($tier > $alerted) {
            $alertTier = $tier;        // email once per tier, never once per attempt
            $alerted = $tier;
        }

        $pdo->prepare(
            'INSERT INTO login_state (username_key, consecutive_failures, locked_until, alerted_tier, last_ip, last_failure_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE consecutive_failures = VALUES(consecutive_failures), locked_until = VALUES(locked_until),
               alerted_tier = VALUES(alerted_tier), last_ip = VALUES(last_ip), last_failure_at = VALUES(last_failure_at)'
        )->execute([$key, $failures, $lockedUntil, $alerted, $ip, date('Y-m-d H:i:s', $now)]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if ($tier > 0) {
        log_event('LOCKOUT_TIER_' . $tier, $usernameTyped, $user['id_number'] ?? null, "$failures consecutive failures, locked $lockSeconds seconds");
    }
    // Alert the REAL owner only. For an unknown username nothing is sent, and
    // the attacker sees exactly the same screen either way.
    if ($alertTier > 0 && $user && $user['email_verified_at']) {
        if (send_lockout_alert_email($user, $failures, $alertTier, $ip, client_user_agent())) {
            log_event('ALERT_EMAIL_SENT', $usernameTyped, $user['id_number'], "Lockout tier $alertTier alert");
        } else {
            log_event('EMAIL_FAILED', $usernameTyped, $user['id_number'], "Lockout tier $alertTier alert could not be sent");
        }
    }

    check_ip_threshold($ip, $usernameTyped);
    return ['failures' => $failures, 'lock_seconds' => $lockSeconds];
}

/**
 * This IP's failures inside the current window (last 10 minutes, but never
 * before the end of an earlier block). Used for blocking and for showing
 * "attempts left from your network" on the log-in page.
 */
function ip_recent_failures(string $ip): int
{
    $since = now_sql(-IP_BLOCK_WINDOW_MINUTES * 60);
    $stmt = db()->prepare('SELECT MAX(blocked_until) FROM ip_blocks WHERE ip_address = ?');
    $stmt->execute([$ip]);
    $lastBlockEnd = $stmt->fetchColumn();
    if ($lastBlockEnd && $lastBlockEnd > $since) {
        $since = (string)$lastBlockEnd;
    }
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM activity_log WHERE ip_address = ? AND event_type IN ('LOGIN_FAILED', 'RECOVERY_ANSWER_FAILED') AND created_at >= ?"
    );
    $stmt->execute([$ip, $since]);
    return (int)$stmt->fetchColumn();
}

/**
 * Counts this IP's failures in the last 10 minutes (from the activity log,
 * any username). Failures from before an earlier block ended are not
 * counted again, so an expired block does not instantly re-trigger.
 */
function check_ip_threshold(string $ip, string $usernameTyped): void
{
    if (ip_block_remaining($ip) > 0) {
        return;
    }
    $count = ip_recent_failures($ip);

    if ($count >= IP_BLOCK_THRESHOLD) {
        db()->prepare('INSERT INTO ip_blocks (ip_address, failure_count, blocked_at, blocked_until) VALUES (?, ?, ?, ?)')
            ->execute([$ip, $count, date('Y-m-d H:i:s', $now = time()), date('Y-m-d H:i:s', $now + IP_BLOCK_MINUTES * 60)]);
        log_event('IP_BLOCKED', $usernameTyped, null, "$count failures within " . IP_BLOCK_WINDOW_MINUTES . ' minutes; blocked ' . IP_BLOCK_MINUTES . ' minutes');
    }
}

/** A fully successful log-in or a password change resets the counter and alerts. */
function reset_failures(string $usernameTyped): void
{
    db()->prepare('UPDATE login_state SET consecutive_failures = 0, locked_until = NULL, alerted_tier = 0 WHERE username_key = ?')
        ->execute([username_key($usernameTyped)]);
}
