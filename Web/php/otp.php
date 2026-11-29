<?php
declare(strict_types=1);

/*
 * otp.php - 6-digit one-time passwords (handout section 6).
 *
 *  - random_int() = cryptographically secure (never rand()).
 *  - Only password_hash() of the code is stored, with its purpose
 *    (register / login / reset), expiry time and attempt counter.
 *  - Expires after OTP_EXPIRY_MINUTES (5).
 *  - 3 wrong entries cancel the code: after that even the right code fails.
 *  - Single use. A new code cancels the previous one.
 *  - Resend: 60-second cooldown and at most 3 resends per 15 minutes.
 */

/** The newest code for this user and purpose that is still usable (not used, not cancelled). */
function otp_latest_active(string $userId, string $purpose): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM otp_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId, $purpose]);
    return $stmt->fetch() ?: null;
}

/** Seconds until "Resend OTP" is allowed again (0 = now). */
function otp_resend_wait(string $userId, string $purpose): int
{
    $stmt = db()->prepare('SELECT MAX(created_at) FROM otp_codes WHERE user_id = ? AND purpose = ?');
    $stmt->execute([$userId, $purpose]);
    $last = $stmt->fetchColumn();
    return $last ? max(0, OTP_RESEND_COOLDOWN - (time() - strtotime((string)$last))) : 0;
}

/**
 * Creates and emails a new code.
 * $isResend = true when the user pressed "Resend OTP" (cooldown and limit apply).
 * When a fresh, unexpired code was sent less than 60 s ago (e.g. the user
 * logged in twice quickly) we keep that code instead of sending another.
 * Returns ['ok' => bool, 'error' => string|null].
 */
function otp_issue(array $user, string $purpose, bool $isResend = false): array
{
    $pdo = db();
    $userId = $user['id_number'];

    $wait = otp_resend_wait($userId, $purpose);
    if ($wait > 0) {
        if ($isResend) {
            return ['ok' => false, 'error' => "Please wait $wait seconds before requesting a new code."];
        }
        $active = otp_latest_active($userId, $purpose);
        if ($active && strtotime($active['expires_at']) > time()) {
            return ['ok' => true, 'error' => null];  // the code already emailed is still valid
        }
    }

    // At most 1 original + 3 resends in any 15-minute window.
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND purpose = ? AND created_at >= ?');
    $stmt->execute([$userId, $purpose, now_sql(-OTP_RESEND_WINDOW_MINUTES * 60)]);
    if ((int)$stmt->fetchColumn() >= 1 + OTP_MAX_RESENDS) {
        return ['ok' => false, 'error' => 'You have requested too many codes. Please try again in ' . OTP_RESEND_WINDOW_MINUTES . ' minutes.'];
    }

    // A new code cancels every older code for the same purpose.
    $pdo->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL')
        ->execute([now_sql(), $userId, $purpose]);

    $code = str_pad((string)random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
    // Hash first, then read the clock ONCE: created_at and expires_at are
    // exactly OTP_EXPIRY_MINUTES apart (hashing takes time and could otherwise
    // push created_at into the next second, giving a 299-second code).
    $codeHash = password_hash($code, PASSWORD_DEFAULT);
    $createdAt = now_sql();
    $expiresAt = date('Y-m-d H:i:s', strtotime($createdAt) + OTP_EXPIRY_MINUTES * 60);
    $pdo->prepare('INSERT INTO otp_codes (user_id, purpose, code_hash, attempts, expires_at, created_at) VALUES (?, ?, ?, 0, ?, ?)')
        ->execute([$userId, $purpose, $codeHash, $expiresAt, $createdAt]);
    $otpId = (int)$pdo->lastInsertId();

    if (!send_otp_email($user['email'], $user['first_name'], $code, $purpose, $expiresAt)) {
        $pdo->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE id = ?')->execute([now_sql(), $otpId]);
        log_event('EMAIL_FAILED', $user['username'], $userId, "OTP email could not be sent ($purpose)");
        return ['ok' => false, 'error' => 'We could not send the email right now. Please try again in a minute.'];
    }
    log_event('OTP_SENT', $user['username'], $userId, "Purpose: $purpose");   // never the code itself
    return ['ok' => true, 'error' => null];
}

/**
 * Checks a typed code. Returns ['ok' => bool, 'error' => string|null].
 * The row is locked (FOR UPDATE) so two quick submissions cannot both use it.
 */
function otp_verify(array $user, string $purpose, string $typed): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT * FROM otp_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL
             ORDER BY id DESC LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$user['id_number'], $purpose]);
        $otp = $stmt->fetch();

        if (!$otp) {
            $pdo->commit();
            log_event('OTP_FAILED', $user['username'], $user['id_number'], "No active code ($purpose)");
            return ['ok' => false, 'error' => 'This code is no longer valid. Please request a new code.'];
        }
        if (strtotime($otp['expires_at']) <= time()) {
            $pdo->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE id = ?')->execute([now_sql(), $otp['id']]);
            $pdo->commit();
            log_event('OTP_FAILED', $user['username'], $user['id_number'], "Expired code ($purpose)");
            return ['ok' => false, 'error' => 'This code has expired. Please request a new code.'];
        }
        if (!preg_match('/^\d{6}$/', $typed) || !password_verify($typed, $otp['code_hash'])) {
            $attempts = (int)$otp['attempts'] + 1;
            $cancel = $attempts >= OTP_MAX_ATTEMPTS ? now_sql() : null;
            $pdo->prepare('UPDATE otp_codes SET attempts = ?, cancelled_at = ? WHERE id = ?')->execute([$attempts, $cancel, $otp['id']]);
            $pdo->commit();
            log_event('OTP_FAILED', $user['username'], $user['id_number'], "Wrong code, attempt $attempts of " . OTP_MAX_ATTEMPTS . " ($purpose)");
            if ($cancel) {
                return ['ok' => false, 'error' => 'Too many wrong codes. This code is cancelled - please request a new code.'];
            }
            $left = OTP_MAX_ATTEMPTS - $attempts;
            return ['ok' => false, 'error' => "Incorrect code. You have $left " . ($left === 1 ? 'attempt' : 'attempts') . ' left.'];
        }

        // Correct: mark used so the same code can never work again (no replay).
        $pdo->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([now_sql(), $otp['id']]);
        $pdo->commit();
        return ['ok' => true, 'error' => null];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
