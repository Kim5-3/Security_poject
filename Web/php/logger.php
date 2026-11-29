<?php
declare(strict_types=1);

/*
 * logger.php - Protection 9: activity log.
 *
 * Every security event becomes ONE new row: id, event_type, username_typed,
 * user_id, ip_address, user_agent, details, created_at (handout 13.4).
 *
 * Append-only: this file only ever INSERTs. The database account has no
 * UPDATE or DELETE permission on activity_log (database/grants.sql).
 *
 * Never pass passwords, OTP codes, security answers or keys in $details.
 */

const LOG_EVENT_TYPES = [
    'REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED',
    'OTP_SENT', 'OTP_FAILED', 'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3',
    'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'RESET_REQUESTED', 'PASSWORD_CHANGED',
    'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
    // extra events
    'LOGOUT', 'SESSION_TIMEOUT', 'SESSION_INVALIDATED', 'RECOVERY_ANSWER_FAILED', 'HONEYPOT_TRIGGERED',
    'LOGIN_BLOCKED', 'EMAIL_FAILED',
    // boarding house listings
    'LISTING_SUBMITTED', 'LISTING_UPDATED', 'LISTING_APPROVED', 'LISTING_REJECTED', 'LISTING_DELETED',
    'LISTING_AVAILABILITY_CHANGED', 'UPLOAD_REJECTED', 'ROLE_ACCESS_DENIED', 'LISTING_ACCESS_DENIED',
];

function log_event(string $type, ?string $usernameTyped = null, ?string $userId = null, string $details = ''): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $type,
            $usernameTyped === null ? null : mb_substr($usernameTyped, 0, 100), // stored exactly as typed
            $userId,
            client_ip(),
            PHP_SAPI === 'cli' ? 'cli' : client_user_agent(),
            mb_substr($details, 0, 500),
            now_sql(),
        ]);
    } catch (Throwable $e) {
        // Logging must never break the page, but the failure itself is recorded privately.
        error_log('activity_log insert failed: ' . $e->getMessage());
    }
}
