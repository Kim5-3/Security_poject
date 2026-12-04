<?php
declare(strict_types=1);

/*
 * Log-in, step 1 of 2 (handout section 8): username + password + CAPTCHA.
 * If correct, an OTP is emailed and the user goes to /verify-otp.
 * NO session is created here - only after the OTP is correct.
 *
 * Order of checks on submit:
 *   1. IP blocked?          -> refuse (protection 5)
 *   2. Username locked?     -> refuse with the remaining seconds
 *   3. CAPTCHA wrong?       -> refuse (logged as CAPTCHA_FAILED, NOT a login failure)
 *   4. Username / password  -> one message for every mistake: "Invalid username or password."
 *                              An unregistered username is not counted as an attempt
 *                              (only toward the IP limit).
 */

if (current_user()) {
    redirect('/account');
}

$errors = [];
$ip = client_ip();
$typedUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typedUsername = post('username');
    $password = post_raw('password');
    $_SESSION['last_login_username'] = username_key($typedUsername);

    if (ip_block_remaining($ip) > 0) {
        log_event('LOGIN_BLOCKED', $typedUsername, null, 'Attempt while IP is blocked');
        $errors['form'] = 'Too many failed attempts from your network. Please wait for the countdown to finish.';
    } elseif ($typedUsername !== '' && account_lock_remaining(username_key($typedUsername)) > 0) {
        log_event('LOGIN_BLOCKED', $typedUsername, null, 'Attempt while account is locked');
        $errors['form'] = 'Too many failed attempts. Please wait for the countdown to finish.';
    } elseif (!captcha_verify('login', post('captcha'))) {
        // Design decision: a wrong CAPTCHA does not count as a failed log-in
        // (no password was checked). It is logged and the request is refused.
        log_event('CAPTCHA_FAILED', $typedUsername, null, 'Log-in form');
        $errors['captcha'] = 'The CAPTCHA answer is incorrect. Please try again with the new image.';
    } else {
        $user = null;
        if ($typedUsername !== '' && validate_username_format($typedUsername) === null) {
            $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');   // prepared: ' OR '1'='1 is just text
            $stmt->execute([$typedUsername]);
            $user = $stmt->fetch() ?: null;
        }
        $passwordOk = password_verify($password, $user['password_hash'] ?? DUMMY_HASH) && $user !== null;

        if (!$passwordOk) {
            if ($user !== null) {
                log_event('LOGIN_FAILED', $typedUsername, $user['id_number'], 'Wrong password');
                record_failure($typedUsername, $user);
                // Remember which names failed in THIS browser session, so the
                // attempts notice can follow whichever of them is typed.
                $names = array_values(array_diff($_SESSION['login_failed_names'] ?? [], [username_key($typedUsername)]));
                $names[] = username_key($typedUsername);
                $_SESSION['login_failed_names'] = array_slice($names, -10);
            } else {
                // Design decision: an unregistered username is NOT an attempt.
                // No per-name counter, no lock, no attempts-left notice. It is
                // still logged as LOGIN_FAILED, so it counts toward the IP limit
                // and guessing many names from one network still gets blocked.
                log_event('LOGIN_FAILED', $typedUsername, null, 'Unknown username');
                check_ip_threshold($ip, $typedUsername);
            }
            $errors['form'] = 'Invalid username or password.';   // same message for every mistake
        } elseif (!$user['email_verified_at']) {
            // Correct password but the email was never verified: send a new
            // registration code. (Only someone who knows the password sees this.)
            $sent = otp_issue($user, 'register');
            $_SESSION['otp_flow'] = ['purpose' => 'register', 'user_id' => $user['id_number']];
            if (!$sent['ok']) {
                flash('error', $sent['error']);
            }
            redirect('/verify-otp');
        } else {
            // Step 2: email the log-in OTP. The session is created only after it is verified.
            $sent = otp_issue($user, 'login');
            if (!$sent['ok']) {
                $errors['form'] = $sent['error'];
            } else {
                $_SESSION['otp_flow'] = ['purpose' => 'login', 'user_id' => $user['id_number'], 'username_typed' => $typedUsername];
                redirect('/verify-otp');
            }
        }
    }
}

// ---- What to show (always computed from the database, never from the browser) ----
$state = null;
if (!empty($_SESSION['last_login_username'])) {
    $state = login_state((string)$_SESSION['last_login_username']);
}
// After cookies are cleared the session no longer knows the name, so show a
// lockout that is still RUNNING for this computer. Only then: otherwise the page
// would show another account's counter (e.g. after cancelling the OTP step).
if (!$state) {
    $ipState = latest_state_for_ip($ip);
    if ($ipState && $ipState['locked_until'] && strtotime((string)$ipState['locked_until']) > time()) {
        $state = $ipState;
    }
}
$accountLock = $state && $state['locked_until'] ? max(0, strtotime($state['locked_until']) - time()) : 0;
$ipLock = ip_block_remaining($ip);
$lockSeconds = max($accountLock, $ipLock);
$showForgot = $state && (int)$state['consecutive_failures'] >= FORGOT_LINK_AFTER;
$isLocked = $lockSeconds > 0;

// Attempts left before the next account lock, and how long that lock lasts.
// Counted per registered username; an unknown name never gets a counter.
$attemptsFor = static function (int $failures): array {
    $left = 0;
    do {
        $left++;
    } while (lockout_seconds_for($failures + $left) === 0);
    return [$left, lockout_seconds_for($failures + $left)];
};
$failures = $state ? (int)$state['consecutive_failures'] : 0;
[$attemptsLeft, $nextLockSeconds] = $attemptsFor($failures);
$attemptsPerTier = 3;   // every 3rd consecutive failure locks (settings.php)
// Per-name counters for the names that failed in this browser session. The
// page shows the row only while one of these names is in the Username box.
$nameAttempts = [];
foreach ($_SESSION['login_failed_names'] ?? [] as $key) {
    $st = login_state((string)$key);
    $n = (int)$st['consecutive_failures'];
    $lockedNow = $st['locked_until'] && strtotime((string)$st['locked_until']) > time();
    if ($n > 0 && !$lockedNow) {
        [$left, $next] = $attemptsFor($n);
        $nameAttempts[$key] = ['left' => $left, 'lock' => $next];
    }
}
// Full length of the current lock, so the countdown ring drains from full.
$lockTotal = $ipLock > 0 ? IP_BLOCK_MINUTES * 60 : max($lockSeconds, lockout_seconds_for($failures));
// The network (IP) limit is enforced but not counted down on screen: showing
// how many tries are left would only help someone guessing passwords.
$showAttempts = !$isLocked && ($failures > 0 || $nameAttempts);
$fmtTime = static fn(int $sec): string => sprintf('%d:%02d', intdiv($sec, 60), $sec % 60);
if ($typedUsername === '' && $state && !empty($_SESSION['last_login_username'])) {
    $typedUsername = (string)$_SESSION['last_login_username'];
}

page_start('Log in', ['nav' => 'login', 'brand_icon' => '/images/login-brand.svg', 'disabled_links' => $isLocked ? ['/register'] : [], 'body_class' => 'page-login', 'main_class' => 'page login-main', 'scripts' => ['/js/login.js']]);
?>
<section class="login-page">
  <div class="login-shell">
    <div class="login-story">

      <div class="login-story-main">
        <p class="login-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z" fill="currentColor"/><path d="m9 12.2 2.2 2.2 4.3-4.8" stroke="#06283A" stroke-width="2.2"/></svg>
          Secure <i aria-hidden="true">•</i> Reliable <i aria-hidden="true">•</i> Trusted
        </p>
        <h1>Welcome <span>Back!</span></h1>
        <p class="login-lead">Sign in to your BoardMap account and<br> keep your data safe and secure.</p>
      </div>

      <ul class="login-features">
        <li>
          <span class="login-feature-icon login-feature-security" aria-hidden="true">
            <svg viewBox="0 0 48 52" fill="none">
              <defs><linearGradient id="feat-shield" x1="24" y1="2" x2="24" y2="50" gradientUnits="userSpaceOnUse"><stop stop-color="#6FF7FF"/><stop offset="1" stop-color="#1688FF"/></linearGradient></defs>
              <path d="M24 2.5 44 10v15.6C44 38 35.6 46 24 50 12.4 46 4 38 4 25.6V10L24 2.5Z" fill="#0A3B78" stroke="url(#feat-shield)" stroke-width="3.4" stroke-linejoin="round"/>
              <rect x="15.4" y="23" width="17.2" height="13.6" rx="3" fill="url(#feat-shield)"/>
              <path d="M18.6 23v-3.4a5.4 5.4 0 0 1 10.8 0V23" stroke="#7FF6FF" stroke-width="2.8"/>
              <circle cx="24" cy="28.6" r="1.9" fill="#06244A"/><path d="M24 29.6v3" stroke="#06244A" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </span>
          <span>Advanced<br>Security</span>
        </li>
        <li>
          <span class="login-feature-icon login-feature-access" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none">
              <defs><linearGradient id="feat-bolt" x1="24" y1="6" x2="24" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#E4FBFF"/><stop offset="1" stop-color="#4FC8FF"/></linearGradient></defs>
              <path d="M26.8 5.5 11.6 26.4a1.3 1.3 0 0 0 1.05 2.06h9.3l-2.05 13.3a.9.9 0 0 0 1.62.68L36.7 21.6a1.3 1.3 0 0 0-1.05-2.06h-9.3l2.05-13.3a.9.9 0 0 0-1.6-.74Z" fill="url(#feat-bolt)"/>
            </svg>
          </span>
          <span>Secure<br>Access</span>
        </li>
        <li>
          <span class="login-feature-icon login-feature-monitor" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none">
              <defs><linearGradient id="feat-bars" x1="24" y1="8" x2="24" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#E9F6FF"/><stop offset="1" stop-color="#5AB6FF"/></linearGradient></defs>
              <rect x="10" y="25" width="7" height="13" rx="1.8" fill="url(#feat-bars)"/>
              <rect x="20.5" y="18" width="7" height="20" rx="1.8" fill="url(#feat-bars)"/>
              <rect x="31" y="10" width="7" height="28" rx="1.8" fill="url(#feat-bars)"/>
            </svg>
          </span>
          <span>Real-Time<br>Monitoring</span>
        </li>
      </ul>
    </div>

    <div class="login-aside">
      <div class="login-card">
        <div class="login-card-scroll">
          <div class="login-emblem" aria-hidden="true">
            <svg viewBox="0 0 260 150" fill="none">
              <defs>
                <linearGradient id="login-neon" x1="130" y1="8" x2="130" y2="145" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#A4FFFA"/><stop offset=".45" stop-color="#3BE6FA"/><stop offset="1" stop-color="#1E7BFF"/>
                </linearGradient>
                <linearGradient id="login-body" x1="130" y1="12" x2="130" y2="138" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#1A8DFF"/><stop offset=".55" stop-color="#0E57C6"/><stop offset="1" stop-color="#0A2F7A"/>
                </linearGradient>
                <linearGradient id="login-lock" x1="108" y1="62" x2="152" y2="106" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#8BFFF8"/><stop offset="1" stop-color="#20CDFF"/>
                </linearGradient>
              </defs>
              <g stroke="url(#login-neon)" stroke-width="1.5" opacity=".85">
                <ellipse cx="130" cy="80" rx="115" ry="28" transform="rotate(-16 130 80)"/>
                <ellipse cx="130" cy="80" rx="115" ry="28" transform="rotate(-16 130 80)" stroke-dasharray="90 260" stroke-width="2.4" opacity=".7"/>
              </g>
              <path d="M130 9 194 33v44c0 31-26 55-64 69-38-14-64-38-64-69V33l64-24Z" fill="url(#login-body)" stroke="url(#login-neon)" stroke-width="5" stroke-linejoin="round"/>
              <path d="M130 16 187 37.4v38.9c0 27.6-23.2 49.5-57 62.2-33.8-12.7-57-34.6-57-62.2V37.4L130 16Z" stroke="#9CFBFF" stroke-opacity=".45" stroke-width="1.4"/>
              <rect x="107" y="62" width="46" height="41" rx="9.5" fill="url(#login-lock)" stroke="#B3FFF9" stroke-width="1.2"/>
              <path d="M115.5 62v-8.2a14.5 14.5 0 0 1 29 0V62" stroke="#74F5FF" stroke-width="4.6" stroke-linecap="round"/>
              <circle cx="130" cy="78.5" r="4.4" fill="#06263F"/>
              <path d="M130 81.5v7.2" stroke="#06263F" stroke-width="4" stroke-linecap="round"/>
              <circle cx="67" cy="46" r="2" fill="#8BFFF8" opacity=".9"/>
              <circle cx="205" cy="103" r="1.6" fill="#8BFFF8" opacity=".8"/>
              <circle cx="218" cy="45" r="1.2" fill="#8BFFF8" opacity=".7"/>
            </svg>
          </div>
          <h2 class="login-title">Login to <span>BoardMap</span></h2>
          <p class="login-sub">Enter your credentials to continue</p>

          <?php if ($isLocked): ?>
            <div class="lockout" role="alert" id="lockout" data-seconds="<?= (int)$lockSeconds ?>" data-total="<?= (int)$lockTotal ?>"
                 data-after="<?= e($ipLock > 0 ? 'You can try again now.' : 'You can try again now. ' . $attemptsPerTier . ' attempts left before a ' . lockout_seconds_for($failures + $attemptsPerTier) . '-second lock.') ?>">
              <div class="lockout-ring" aria-hidden="true"><span id="lockout-count"><?= e($fmtTime((int)$lockSeconds)) ?></span></div>
              <div class="lockout-body">
                <b><?= $ipLock > 0 ? 'Your network is temporarily blocked' : 'Log-in temporarily locked' ?></b>
                <p id="lockout-note"><?= $ipLock > 0
                    ? 'Too many failed attempts from your network (' . IP_BLOCK_THRESHOLD . ' in ' . IP_BLOCK_WINDOW_MINUTES . ' minutes).'
                    : 'Too many failed attempts (' . (int)$failures . ' in a row).' ?>
                  Try again in <strong><span id="lockout-text"><?= e($fmtTime((int)$lockSeconds)) ?></span></strong>.</p>
                <div class="lockout-bar" aria-hidden="true"><span></span></div>
              </div>
            </div>
          <?php endif; ?>

          <?php if (!empty($errors['form']) && !$isLocked): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
          <?php endif; ?>

          <?php if ($showAttempts): ?>
            <div class="attempts<?= $failures > 0 && $attemptsLeft === 1 ? ' is-last' : '' ?>" id="attempts" role="status" aria-live="polite"
                 data-names="<?= e(json_encode((object)$nameAttempts)) ?>" data-per-tier="<?= (int)$attemptsPerTier ?>"<?= $failures > 0 ? '' : ' hidden' ?>>
                <div class="attempts-row">
                  <span class="attempts-pips" aria-hidden="true">
                    <?php for ($i = 1; $i <= $attemptsPerTier; $i++): ?><i class="<?= $i <= $attemptsPerTier - $attemptsLeft ? 'used' : '' ?>"></i><?php endfor; ?>
                  </span>
                  <p><b id="attempts-left"><?= (int)$attemptsLeft ?> <?= $attemptsLeft === 1 ? 'attempt' : 'attempts' ?> left</b> before a <span id="attempts-lock"><?= (int)$nextLockSeconds ?></span>-second lock.</p>
                </div>
            </div>
          <?php endif; ?>

          <form method="post" action="/login" novalidate class="login-form" id="login-form">
            <?= csrf_field() ?>
            <div class="login-field login-field-user">
              <label class="sr-only" for="username">Username</label>
              <input id="username" name="username" type="text" autocomplete="username" autocapitalize="none" maxlength="<?= USERNAME_MAX ?>" spellcheck="false" placeholder="Username" value="<?= e($typedUsername) ?>" aria-describedby="err-username">
              <?= field_error('username', $errors) ?>
            </div>
            <div class="login-field login-field-password">
              <label class="sr-only" for="password">Password</label>
              <div class="password-wrap">
                <input id="password" name="password" type="password" autocomplete="current-password" maxlength="<?= PASSWORD_MAX ?>" placeholder="Password" aria-describedby="err-password"<?= field_state('password', $errors) ?>>
                <button type="button" class="toggle-password" data-target="password" aria-controls="password" aria-pressed="false" aria-label="Show password">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.6 12S6.2 5.6 12 5.6 21.4 12 21.4 12 17.8 18.4 12 18.4 2.6 12 2.6 12Z"/><circle cx="12" cy="12" r="3.1"/><path class="eye-slash" d="M4.2 19.8 19.8 4.2"/></svg>
                  <span class="sr-only toggle-label">Show password</span>
                </button>
              </div>
              <?= field_error('password', $errors) ?>
            </div>

            <?= captcha_block('login', $errors, 'compact') ?>

            <div class="login-options">
              <label class="login-remember" for="remember-me">
                <input type="checkbox" id="remember-me" name="remember_username" value="1">
                <span class="login-check" aria-hidden="true"></span>
                Remember Me
              </label>
              <?php if ($showForgot): ?>
                <span class="login-forgot-wrap">Forgot Password? <a class="login-forgot" href="/forgot-password">Reset Here</a></span>
              <?php endif; ?>
            </div>

            <button type="submit" class="login-submit" id="login-button" data-loading-text="Signing in…"<?= $isLocked ? ' disabled' : '' ?>>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h3.4A2.6 2.6 0 0 1 20 6.6v10.8a2.6 2.6 0 0 1-2.6 2.6H14"/><path d="m10 8 4 4-4 4M14 12H4"/></svg>
              Sign In
            </button>
          </form>

          <p class="login-register">Don’t have an account?
            <?php if ($isLocked): ?>
              <span class="link-disabled" id="register-link" aria-disabled="true" data-href="/register">Please register here</span>
            <?php else: ?>
              <a href="/register" id="register-link">Please register here</a>
            <?php endif; ?>
          </p>

          <p class="login-note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.6 4.8 5.7v5.6c0 4.7 3.1 8.5 7.2 10.1 4.1-1.6 7.2-5.4 7.2-10.1V5.7L12 2.6Z"/><path d="m8.8 11.7 2.3 2.3 4.5-4.9"/></svg>
            <span>Your account is protected with<br>advanced security measures.</span>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
page_end();
