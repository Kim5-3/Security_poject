<?php
declare(strict_types=1);

/*
 * OTP verification - one page for all three purposes (handout 6.1):
 *   register -> activates the account
 *   login    -> creates the session (only here!)
 *   reset    -> creates the one-time Change Password authorization
 *
 * The page only works when the server remembers that the previous step
 * succeeded ($_SESSION['otp_flow']). Typing /verify-otp directly, or
 * typing /account while waiting for the code, sends the user back.
 */

$flow = $_SESSION['otp_flow'] ?? null;
if (!$flow || !in_array($flow['purpose'] ?? '', ['register', 'login', 'reset'], true)) {
    redirect('/login');
}
$stmt = db()->prepare('SELECT * FROM users WHERE id_number = ?');
$stmt->execute([$flow['user_id']]);
$user = $stmt->fetch();
if (!$user) {
    unset($_SESSION['otp_flow']);
    redirect('/login');
}
$purpose = $flow['purpose'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'cancel') {
        unset($_SESSION['otp_flow'], $_SESSION['recovery']);
        redirect($purpose === 'reset' ? '/forgot-password' : '/login');
    }

    if (post('action') === 'resend') {
        $result = otp_issue($user, $purpose, true);
        if ($result['ok']) {
            flash('success', 'A new code was sent. The previous code no longer works.');
        } else {
            flash('error', $result['error']);
        }
        redirect('/verify-otp');
    }

    // A lockout can never be bypassed through the OTP step.
    $lockKey = username_key($flow['username_typed'] ?? $user['username']);
    if (ip_block_remaining(client_ip()) > 0 || ($purpose === 'login' && account_lock_remaining($lockKey) > 0)) {
        $error = 'Too many failed attempts. Please wait and try again.';
    } else {
        $result = otp_verify($user, $purpose, preg_replace('/\s+/', '', post('otp')) ?? '');
        if (!$result['ok']) {
            $error = $result['error'];
        } elseif ($purpose === 'register') {
            db()->prepare('UPDATE users SET email_verified_at = ? WHERE id_number = ?')->execute([now_sql(), $user['id_number']]);
            log_event('ACCOUNT_VERIFIED', $user['username'], $user['id_number'], 'Registration OTP accepted');
            unset($_SESSION['otp_flow']);
            flash('success', 'Your account is verified. You can now log in.');
            redirect('/login');
        } elseif ($purpose === 'login') {
            // Password AND OTP are correct: NOW the session is created (new session ID).
            unset($_SESSION['otp_flow']);
            reset_failures($flow['username_typed'] ?? $user['username']);
            login_user($user);
            log_event('LOGIN_SUCCESS', $flow['username_typed'] ?? $user['username'], $user['id_number'], 'Password and OTP verified');
            redirect($user['role'] === 'admin' ? '/admin/dashboard' : '/account');
        } else {
            // Reset OTP correct: create the one-time authorization for Change Password.
            // Only the SHA-256 of the random token is stored; the token itself stays in
            // this server session, so nobody else can use it and it cannot be guessed.
            $token = bin2hex(random_bytes(32));
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, created_at, expires_at) VALUES (?, ?, ?, ?)')
                ->execute([$user['id_number'], hash('sha256', $token), now_sql(), now_sql(RESET_AUTH_MINUTES * 60)]);
            unset($_SESSION['otp_flow']);
            $_SESSION['reset_auth'] = ['token' => $token, 'user_id' => $user['id_number']];
            redirect('/change-password');
        }
    }
}

$active = otp_latest_active($user['id_number'], $purpose);
$expiresIn = $active ? max(0, strtotime($active['expires_at']) - time()) : 0;
$resendWait = otp_resend_wait($user['id_number'], $purpose);
$titles = [
    'register' => ['Verify your email', 'Enter the 6-digit code we sent to activate your account.', 'Step 2 of 2 · Email verification'],
    'login' => ['Enter your log-in code', 'For your security, enter the 6-digit code we just emailed you.', 'Step 2 of 2 · Two-step sign in'],
    'reset' => ['Enter your reset code', 'Enter the 6-digit password reset code we emailed you.', 'Step 3 of 4 · Account recovery'],
];
[$heading, $lead, $step] = $titles[$purpose];

page_start($heading, ['nav' => $purpose === 'register' ? 'register' : 'login', 'body_class' => 'page-auth', 'main_class' => 'page auth-page page-center', 'scripts' => ['/js/otp.js']]);
?>
<section class="container narrow">
  <div class="card auth-card otp-card">
    <div class="auth-card-head">
      <div class="auth-badge" aria-hidden="true">✉</div>
      <p class="eyebrow"><?= e($step) ?></p>
      <h1><?= e($heading) ?></h1>
      <p class="muted"><?= e($lead) ?><br>Sent to <b><?= e(mask_email($user['email'])) ?></b></p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/verify-otp" class="auth-form" novalidate id="otp-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="verify">
      <div class="field">
        <label for="otp">6-digit code<span class="req" aria-hidden="true">*</span></label>
        <input id="otp" name="otp" class="otp-input" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" placeholder="••••••" aria-describedby="otp-timer" autofocus>
        <p class="otp-timer" id="otp-timer" data-seconds="<?= (int)$expiresIn ?>">
          <?php if ($active && $expiresIn > 0): ?>
            Code expires in <b id="otp-remaining"><?= e(sprintf('%d:%02d', intdiv($expiresIn, 60), $expiresIn % 60)) ?></b> (at <?= e(date('g:i:s A', strtotime($active['expires_at']))) ?> PHT)
          <?php else: ?>
            <span class="text-danger">No active code. Please request a new code.</span>
          <?php endif; ?>
        </p>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading-text="Verifying…">Verify code</button>
    </form>

    <div class="otp-actions">
      <form method="post" action="/verify-otp">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-ghost" id="resend-button" data-wait="<?= (int)$resendWait ?>"<?= $resendWait > 0 ? ' disabled' : '' ?>>
          Resend code<?= $resendWait > 0 ? ' in <span id="resend-count">' . (int)$resendWait . '</span>s' : '' ?>
        </button>
      </form>
      <form method="post" action="/verify-otp">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="btn btn-link">Cancel</button>
      </form>
    </div>
    <p class="small muted center">Didn’t get it? Check your spam folder. Codes expire after <?= OTP_EXPIRY_MINUTES ?> minutes and stop working after <?= OTP_MAX_ATTEMPTS ?> wrong tries. You can resend every <?= OTP_RESEND_COOLDOWN ?> seconds, up to <?= OTP_MAX_RESENDS ?> times in <?= OTP_RESEND_WINDOW_MINUTES ?> minutes.</p>
  </div>
</section>
<?php
page_end();
