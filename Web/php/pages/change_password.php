<?php
declare(strict_types=1);

/*
 * Change Password (handout section 11).
 *
 * HOW THE SERVER KNOWS FORGOT PASSWORD WAS COMPLETED:
 * After the correct security answer AND the correct reset OTP, verify_otp.php
 * creates a row in password_resets (SHA-256 of a random 64-character token,
 * bound to one user, expires in 10 minutes, one use) and keeps the token in
 * this browser's server-side session. This page opens ONLY when:
 *   - the session holds a token, and
 *   - its hash exists in password_resets for the same user, and
 *   - it is not used and not expired.
 * Typing /change-password directly, opening it in another browser, or using
 * Back/Reload after success all fail and redirect to Forgot Password.
 */

/** Returns the reset row if this session holds a valid authorization, otherwise null. */
function valid_reset_authorization(): ?array
{
    $auth = $_SESSION['reset_auth'] ?? null;
    if (!is_array($auth) || empty($auth['token']) || empty($auth['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM password_resets WHERE token_hash = ? AND user_id = ? AND used_at IS NULL AND expires_at > ?');
    $stmt->execute([hash('sha256', (string)$auth['token']), $auth['user_id'], now_sql()]);
    return $stmt->fetch() ?: null;
}

$reset = valid_reset_authorization();
if (!$reset) {
    unset($_SESSION['reset_auth']);
    flash('error', 'Please complete Forgot Password first. Change Password only opens after your security answer and email code are verified.');
    redirect('/forgot-password');
}
$stmt = db()->prepare('SELECT * FROM users WHERE id_number = ?');
$stmt->execute([$reset['user_id']]);
$user = $stmt->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = post_raw('password');
    $confirm = post_raw('password_confirm');

    if ($msg = validate_new_password($password, $user['username'])) {
        $errors['password'] = $msg;                          // same length/strength rules as registration
    } elseif (!hash_equals($password, $confirm)) {
        $errors['password_confirm'] = 'Mismatch Password.';
    } else {
        // Protection 7: compare with the last 3 password hashes.
        $stmt = db()->prepare('SELECT password_hash FROM password_history WHERE user_id = ? ORDER BY id DESC LIMIT ' . PASSWORD_HISTORY_COUNT);
        $stmt->execute([$user['id_number']]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $oldHash) {
            if (password_verify($password, $oldHash)) {
                $errors['password'] = 'You cannot reuse a recent password.';
                break;
            }
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Use the authorization up first (row lock) so a double-submit cannot run twice.
            $lock = $pdo->prepare('SELECT id FROM password_resets WHERE id = ? AND used_at IS NULL FOR UPDATE');
            $lock->execute([$reset['id']]);
            if (!$lock->fetch()) {
                $pdo->rollBack();
                redirect('/forgot-password');
            }
            $pdo->prepare('UPDATE password_resets SET used_at = ? WHERE id = ?')->execute([now_sql(), $reset['id']]);
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            // session_version + 1 ends every other session of this account.
            $pdo->prepare('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id_number = ?')
                ->execute([$newHash, $user['id_number']]);
            $pdo->prepare('INSERT INTO password_history (user_id, password_hash, created_at) VALUES (?, ?, ?)')
                ->execute([$user['id_number'], $newHash, now_sql()]);
            // Any reset code still waiting is cancelled.
            $pdo->prepare("UPDATE otp_codes SET cancelled_at = ? WHERE user_id = ? AND purpose = 'reset' AND used_at IS NULL AND cancelled_at IS NULL")
                ->execute([now_sql(), $user['id_number']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $typed = $_SESSION['recovery']['username_typed'] ?? $user['username'];
        reset_failures($typed);
        reset_failures($user['username']);
        unset($_SESSION['reset_auth'], $_SESSION['recovery']);
        log_event('PASSWORD_CHANGED', $typed, $user['id_number'], 'Password changed through Forgot Password');
        if (send_password_changed_email($user, client_ip(), client_user_agent())) {
            log_event('ALERT_EMAIL_SENT', $typed, $user['id_number'], 'Password changed alert');
        } else {
            log_event('EMAIL_FAILED', $typed, $user['id_number'], 'Password changed alert could not be sent');
        }
        flash('success', 'Successfully Change Password.');
        redirect('/login');
    }
}

$minutesLeft = max(1, (int)ceil((strtotime($reset['expires_at']) - time()) / 60));
page_start('Change Password', ['body_class' => 'page-auth', 'main_class' => 'page auth-page page-center', 'scripts' => ['/js/password-meter.js', '/js/register.js']]);
?>
<section class="container narrow-wide">
  <div class="card auth-card recovery-card">
    <div class="auth-card-head">
      <div class="auth-badge" aria-hidden="true">🔒</div>
      <h1>Create a new password</h1>
      <p class="muted">Identity verified for <b><?= e($user['username']) ?></b>. This page expires in about <?= $minutesLeft ?> minute<?= $minutesLeft === 1 ? '' : 's' ?>.</p>
    </div>
    <ol class="progress-steps" aria-label="Recovery progress">
      <li class="is-done"><span>1</span>Account</li>
      <li class="is-done"><span>2</span>Question</li>
      <li class="is-done"><span>3</span>Email code</li>
      <li class="is-current"><span>4</span>New password</li>
    </ol>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?= e(reset($errors)) ?></div>
    <?php endif; ?>
    <form method="post" action="/change-password" class="auth-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" id="username" value="<?= e($user['username']) ?>">
      <div class="field">
        <?= field_label('password', 'Enter Password', true) ?>
        <?= password_input('password', 'password', 'new-password', $errors, ['data-strength-meter' => 'password-meter', 'data-username-field' => 'username']) ?>
        <div class="meter" id="password-meter" aria-live="polite" hidden><div class="meter-bar"><span></span></div><p class="meter-label">Strength: <b>-</b></p></div>
        <p class="hint"><?= PASSWORD_MIN ?>–<?= PASSWORD_MAX ?> characters. Weak passwords are not accepted. Your last <?= PASSWORD_HISTORY_COUNT ?> passwords cannot be reused.</p>
        <?= field_error('password', $errors) ?>
      </div>
      <div class="field">
        <?= field_label('password_confirm', 'Re-enter Password', true) ?>
        <?= password_input('password_confirm', 'password_confirm', 'new-password', $errors, ['data-match' => 'password', 'data-mismatch-text' => 'Mismatch Password.']) ?>
        <?= field_error('password_confirm', $errors) ?>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading-text="Saving…">Change password</button>
    </form>
  </div>
</section>
<?php
page_end();
