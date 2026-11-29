<?php
declare(strict_types=1);

/*
 * Forgot Password (handout section 10).
 *   Step 1  username + CAPTCHA                      (RESET_REQUESTED)
 *   Step 2  "Choose the following question" - only the 3 questions this
 *           account registered; Your Answer + Re-enter Answer must match
 *           BEFORE the hash is checked. A wrong answer counts toward the
 *           same lockout as log-in.
 *   Step 3  reset OTP by email                      (/verify-otp)
 *   Step 4  Change Password                         (/change-password)
 *
 * A username that does not exist behaves exactly like a real one: it shows
 * three (decoy) questions, and every answer is "incorrect". We never say
 * "no such user" and never show the email address.
 */

if (current_user()) {
    redirect('/account');
}

$errors = [];
$recovery = $_SESSION['recovery'] ?? null;
$ip = client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'restart') {
        unset($_SESSION['recovery']);
        redirect('/forgot-password');
    }

    if ($action === 'identify') {
        $typed = post('username');
        if (ip_block_remaining($ip) > 0) {
            $errors['form'] = 'Too many failed attempts from your network. Please wait for the countdown to finish.';
        } elseif (!captcha_verify('forgot', post('captcha'))) {
            log_event('CAPTCHA_FAILED', $typed, null, 'Forgot Password form');
            $errors['captcha'] = 'The CAPTCHA answer is incorrect. Please try again with the new image.';
        } elseif ($typed === '') {
            $errors['username'] = 'Username is required.';
        } else {
            $user = null;
            if (validate_username_format($typed) === null) {
                $stmt = db()->prepare('SELECT id_number, username FROM users WHERE username = ? AND email_verified_at IS NOT NULL');
                $stmt->execute([$typed]);
                $user = $stmt->fetch() ?: null;
            }
            if ($user) {
                $stmt = db()->prepare('SELECT question_no FROM auth_answers WHERE user_id = ? ORDER BY question_no');
                $stmt->execute([$user['id_number']]);
                $questions = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            } else {
                $questions = decoy_questions_for($typed);
            }
            log_event('RESET_REQUESTED', $typed, $user['id_number'] ?? null, 'Forgot Password started');
            $_SESSION['recovery'] = ['username_typed' => $typed, 'user_id' => $user['id_number'] ?? null, 'questions' => $questions];
            redirect('/forgot-password');
        }
    }

    if ($action === 'answer' && $recovery) {
        $typed = $recovery['username_typed'];
        $key = username_key($typed);
        $question = post('question_no');
        $answer = post('answer');
        $confirm = post('answer_confirm');

        if (ip_block_remaining($ip) > 0 || account_lock_remaining($key) > 0) {
            $errors['form'] = 'Too many failed attempts. Please wait for the countdown to finish.';
        } elseif (!ctype_digit($question) || !in_array((int)$question, $recovery['questions'], true)) {
            $errors['question_no'] = 'Please choose one of the questions shown.';   // only this account's questions are accepted
        } elseif ($msg = validate_answer($answer)) {
            $errors['answer'] = $msg;
        } elseif ($confirm === '') {
            $errors['answer_confirm'] = 'Please re-enter your answer.';
        } elseif (normalize_answer($answer) !== normalize_answer($confirm)) {
            $errors['answer_confirm'] = 'Answers do not match.';                    // checked before the hash
        } else {
            $hash = null;
            $user = null;
            if ($recovery['user_id']) {
                $stmt = db()->prepare('SELECT a.answer_hash FROM auth_answers a WHERE a.user_id = ? AND a.question_no = ?');
                $stmt->execute([$recovery['user_id'], (int)$question]);
                $hash = $stmt->fetchColumn() ?: null;
                $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ?');
                $stmt->execute([$recovery['user_id']]);
                $user = $stmt->fetch() ?: null;
            }
            // Same work for real and decoy accounts (timing does not reveal anything).
            $correct = password_verify(normalize_answer($answer), $hash ?? DUMMY_HASH) && $hash !== null && $user !== null;

            if (!$correct) {
                log_event('RECOVERY_ANSWER_FAILED', $typed, $user['id_number'] ?? null, 'Wrong security answer');
                record_failure($typed, $user);           // same lockout as log-in
                $errors['form'] = 'The answer is incorrect.';
            } else {
                $sent = otp_issue($user, 'reset');
                if (!$sent['ok']) {
                    $errors['form'] = $sent['error'];
                } else {
                    $_SESSION['otp_flow'] = ['purpose' => 'reset', 'user_id' => $user['id_number'], 'username_typed' => $typed];
                    redirect('/verify-otp');
                }
            }
        }
    }
}

$recovery = $_SESSION['recovery'] ?? null;
$step = $recovery ? 2 : 1;
$lockSeconds = max(ip_block_remaining($ip), $recovery ? account_lock_remaining(username_key($recovery['username_typed'])) : 0);

page_start('Forgot Password', ['body_class' => 'page-auth', 'main_class' => 'page auth-page page-center', 'scripts' => ['/js/login.js']]);
?>
<section class="container narrow-wide">
  <div class="card auth-card recovery-card">
    <div class="auth-card-head">
      <div class="auth-badge" aria-hidden="true">🔑</div>
      <h1>Reset your password</h1>
      <p class="muted">Prove it’s you with a security question and an email code.</p>
    </div>

    <ol class="progress-steps" aria-label="Recovery progress">
      <li class="<?= $step === 1 ? 'is-current' : 'is-done' ?>"><span>1</span>Account</li>
      <li class="<?= $step === 2 ? 'is-current' : '' ?>"><span>2</span>Question</li>
      <li><span>3</span>Email code</li>
      <li><span>4</span>New password</li>
    </ol>

    <?php if ($lockSeconds > 0): ?>
      <?php
      // Full length of the current lock so the ring drains from full (same as the log-in page).
      $ipLock = ip_block_remaining($ip);
      $lockTotal = $ipLock > 0 ? IP_BLOCK_MINUTES * 60
          : max($lockSeconds, lockout_seconds_for((int)login_state(username_key($recovery['username_typed'] ?? ''))['consecutive_failures']));
      $mmss = sprintf('%d:%02d', intdiv((int)$lockSeconds, 60), (int)$lockSeconds % 60);
      ?>
      <div class="lockout" role="alert" id="lockout" data-seconds="<?= (int)$lockSeconds ?>" data-total="<?= (int)$lockTotal ?>">
        <div class="lockout-ring" aria-hidden="true"><span id="lockout-count"><?= e($mmss) ?></span></div>
        <div class="lockout-body"><b>Temporarily locked</b><p id="lockout-note">Too many failed attempts. Try again in <strong><span id="lockout-text"><?= e($mmss) ?></span></strong>.</p></div>
      </div>
    <?php endif; ?>
    <?php if (!empty($errors['form']) && $lockSeconds === 0): ?>
      <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
      <form method="post" action="/forgot-password" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="identify">
        <div class="field">
          <?= field_label('username', 'Username', true) ?>
          <input id="username" name="username" type="text" autocomplete="username" maxlength="<?= USERNAME_MAX ?>" spellcheck="false"<?= field_state('username', $errors) ?>>
          <?= field_error('username', $errors) ?>
        </div>
        <?= captcha_block('forgot', $errors) ?>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="login-button" data-loading-text="Continuing…"<?= $lockSeconds > 0 ? ' disabled' : '' ?>>Continue</button>
      </form>
    <?php else: ?>
      <p class="recovery-for">Account: <b><?= e($recovery['username_typed']) ?></b></p>
      <form method="post" action="/forgot-password" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="answer">
        <fieldset class="question-choice<?= isset($errors['question_no']) ? ' is-invalid' : '' ?>" aria-describedby="err-question_no">
          <legend>Choose the following question<span class="req" aria-hidden="true">*</span></legend>
          <?php foreach ($recovery['questions'] as $index => $no): ?>
            <label class="choice">
              <input type="radio" name="question_no" value="<?= (int)$no ?>"<?= post('question_no') === (string)$no ? ' checked' : '' ?>>
              <span><?= e(QUESTION_BANK[$no]) ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
        <?= field_error('question_no', $errors) ?>
        <div class="field">
          <?= field_label('answer', 'Your Answer', true) ?>
          <input id="answer" name="answer" type="text" autocomplete="off" maxlength="50"<?= field_state('answer', $errors) ?>>
          <?= field_error('answer', $errors) ?>
        </div>
        <div class="field">
          <?= field_label('answer_confirm', 'Re-enter Answer', true) ?>
          <input id="answer_confirm" name="answer_confirm" type="text" autocomplete="off" maxlength="50"<?= field_state('answer_confirm', $errors) ?>>
          <?= field_error('answer_confirm', $errors) ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="login-button" data-loading-text="Checking…"<?= $lockSeconds > 0 ? ' disabled' : '' ?>>Verify answer</button>
      </form>
      <form method="post" action="/forgot-password" class="center">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="restart">
        <button type="submit" class="btn btn-link">Use a different username</button>
      </form>
    <?php endif; ?>
    <p class="auth-switch">Remembered it? <a href="/login">Back to log in</a></p>
  </div>
</section>
<?php
page_end();
