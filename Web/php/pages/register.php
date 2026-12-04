<?php
declare(strict_types=1);

/*
 * Registration (handout section 4).
 * Works with JavaScript OFF: the form posts here, every rule is checked by
 * php/validation.php, and errors are shown under their own field.
 */

if (current_user()) {
    redirect('/account');
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    unset($old['password'], $old['password_confirm'], $old['answer_1'], $old['answer_2'], $old['answer_3'], $old['captcha']);

    // Protection 8 - honeypot. Humans never see the "website" field; bots fill
    // every field. If it has a value we refuse SILENTLY: no error, nothing saved.
    if (post('website') !== '') {
        log_event('HONEYPOT_TRIGGERED', post('username'), null, 'Registration honeypot field was filled');
        redirect('/register');
    }

    $captchaOk = captcha_verify('register', post('captcha'));
    if (!$captchaOk) {
        log_event('CAPTCHA_FAILED', post('username'), null, 'Registration form');
    }

    [$clean, $errors] = validate_registration($_POST);
    if (!$captchaOk) {
        $errors['captcha'] = 'The CAPTCHA answer is incorrect. Please try again with the new image.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Password: one-way hash (Argon2id). The plain password is never stored.
            $passwordHash = password_hash($clean['password'], PASSWORD_ARGON2ID);
            $pdo->prepare(
                'INSERT INTO users (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
                    street, barangay, city, province, country, zip_code, email, username, password_hash, role,
                    contact_number_enc, account_type, id_expiry_date, affiliation, privacy_consent_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'user\', ?, ?, ?, ?, ?, ?)'
            )->execute([
                $clean['id_number'], $clean['first_name'], $clean['middle_name'] ?: null, $clean['family_name'],
                $clean['name_extension'], $clean['birthdate'], $clean['age'],
                $clean['street'], $clean['barangay'], $clean['city'], $clean['province'], $clean['country'], $clean['zip_code'],
                $clean['email'], $clean['username'], $passwordHash,
                encrypt_field($clean['contact_number']),               // protection 13: AES-256-GCM
                $clean['account_type'],
                $clean['id_expiry_date'],
                $clean['affiliation'],
                now_sql(),                                              // privacy consent date and time
                now_sql(),
            ]);
            // Security answers: lower-cased, then hashed like passwords.
            $insertAnswer = $pdo->prepare('INSERT INTO auth_answers (user_id, question_no, answer_hash) VALUES (?, ?, ?)');
            foreach ($clean['answers'] as $entry) {
                $insertAnswer->execute([$clean['id_number'], $entry['question'], password_hash(normalize_answer($entry['answer']), PASSWORD_ARGON2ID)]);
            }
            // The first password goes into the history too (so it cannot be "changed" to itself later).
            $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)')->execute([$clean['id_number'], $passwordHash]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {   // a duplicate that appeared after validation (two tabs at once)
                $errors['id_number'] = 'This ID Number, email or username was just registered. Please check your details.';
            } else {
                throw $e;
            }
        }

        if (!$errors) {
            log_event('REGISTERED', $clean['username'], $clean['id_number'], 'Account saved, waiting for email verification');
            $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ?');
            $stmt->execute([$clean['id_number']]);
            $user = $stmt->fetch();
            $sent = otp_issue($user, 'register');
            $_SESSION['otp_flow'] = ['purpose' => 'register', 'user_id' => $user['id_number']];
            if (!$sent['ok']) {
                flash('error', $sent['error']);
            }
            redirect('/verify-otp');
        }
    }
}

$o = static fn(string $k): string => is_string($old[$k] ?? null) ? $old[$k] : '';
$maxBirth = date('Y-m-d');

page_start('Create your account', ['nav' => 'register', 'brand_icon' => '/images/login-brand.svg', 'body_class' => 'page-register', 'scripts' => ['/js/password-meter.js', '/js/register.js']]);
?>

<section class="register-page">
  <div class="register-shell">

    <div class="register-body">
      <aside class="register-story">
        <h1>Create your<br><span>account</span></h1>
        <p class="register-lead">Join BoardMap and get access to secure and personalized features.</p>

        <div class="register-why">
          <h2>
            <svg class="why-head-icon" viewBox="0 0 24 26" aria-hidden="true"><defs><linearGradient id="why-shield" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5BF5C9"/><stop offset="1" stop-color="#17B58A"/></linearGradient></defs><path d="M12 1.5 22 5.4v7.4c0 6.1-4.2 10.4-10 12.2C6.2 23.2 2 18.9 2 12.8V5.4L12 1.5Z" fill="url(#why-shield)"/><path d="m7.4 13 3.2 3.2 6-6.6" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Why choose BoardMap?
          </h2>
          <ul>
            <li><svg class="why-icon" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="why-lock" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7CF27E"/><stop offset="1" stop-color="#1FAE4B"/></linearGradient></defs><path d="M7.2 10.6V7.8a4.8 4.8 0 0 1 9.6 0v2.8" fill="none" stroke="#5EE07A" stroke-width="2.4"/><rect x="3.6" y="10" width="16.8" height="12.4" rx="3" fill="url(#why-lock)"/><circle cx="12" cy="15.4" r="1.8" fill="#0B4A22"/><path d="M12 16v2.6" stroke="#0B4A22" stroke-width="1.8" stroke-linecap="round"/></svg>Your data is secure and protected</li>
            <li><svg class="why-icon" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="why-bolt" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E8FF6A"/><stop offset="1" stop-color="#2FD27A"/></linearGradient></defs><path d="M13.9 1.6 4.4 13.4a.8.8 0 0 0 .62 1.3h5.3l-1.3 7.3a.6.6 0 0 0 1.07.47l9.5-11.8a.8.8 0 0 0-.62-1.3h-5.3l1.3-7.3a.6.6 0 0 0-1.07-.47Z" fill="url(#why-bolt)"/></svg>Easy and fast registration</li>
            <li><svg class="why-icon" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="why-user" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#D9C8FF"/><stop offset="1" stop-color="#8F7BE8"/></linearGradient></defs><circle cx="12" cy="7.6" r="4.6" fill="url(#why-user)"/><path d="M3.4 21.6c.9-4.6 4.3-7.2 8.6-7.2s7.7 2.6 8.6 7.2Z" fill="url(#why-user)"/><circle cx="17.6" cy="17.4" r="3.6" fill="#5B4BC4" stroke="#C9BDFF" stroke-width="1.2"/><path d="M17.6 15.8v3.2M16 17.4h3.2" stroke="#fff" stroke-width="1.3" stroke-linecap="round"/></svg>Access personalized features</li>
          </ul>
        </div>
      </aside>

      <section class="register-panel" aria-label="BoardMap registration form">
        <form class="register-form" method="post" action="/register" novalidate id="register-form">
          <?= csrf_field() ?>
          <!-- Step indicator. Hidden until register.js turns the form into a
               step-by-step wizard; with JavaScript off every section shows at once. -->
          <ol class="reg-stepper" id="reg-stepper" hidden>
            <?php foreach (['Personal', 'Address', 'BoardMap', 'Account', 'Questions', 'Verify'] as $n => $label): ?>
              <li data-step="<?= $n ?>"><span class="step-dot"><?= $n + 1 ?></span><span class="step-label"><?= e($label) ?></span></li>
            <?php endforeach; ?>
          </ol>
          <div class="register-scroll">
          <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">Please correct the highlighted fields below.</div>
          <?php endif; ?>

          <!-- 1. Personal information -->
          <fieldset class="form-section" id="sec-personal">
            <legend><span class="section-no">1</span><span class="legend-text">Personal Information</span></legend>
            <p class="step-intro">Tell us who you are. Use your name exactly as it appears on your valid ID.</p>
            <div class="reg-grid">
              <div class="field ico ico-id col-6">
                <?= field_label('id_number', 'ID Number', true) ?>
                <input id="id_number" name="id_number" type="text" inputmode="numeric" placeholder="xxxx-xxxx" maxlength="9" value="<?= e($o('id_number')) ?>"<?= field_state('id_number', $errors) ?>>
                <?= field_error('id_number', $errors) ?>
              </div>
              <div class="field ico ico-user col-3">
                <?= field_label('first_name', 'First Name', true) ?>
                <input id="first_name" name="first_name" type="text" autocomplete="given-name" maxlength="<?= NAME_MAX ?>" placeholder="Enter first name" value="<?= e($o('first_name')) ?>"<?= field_state('first_name', $errors) ?>>
                <?= field_error('first_name', $errors) ?>
              </div>
              <div class="field ico ico-user col-3">
                <?= field_label('middle_name', 'Middle Name', false) ?>
                <input id="middle_name" name="middle_name" type="text" autocomplete="additional-name" maxlength="<?= NAME_MAX ?>" placeholder="Enter middle name" value="<?= e($o('middle_name')) ?>"<?= field_state('middle_name', $errors) ?>>
                <?= field_error('middle_name', $errors) ?>
              </div>
              <div class="field ico ico-user col-3">
                <?= field_label('family_name', 'Family Name', true) ?>
                <input id="family_name" name="family_name" type="text" autocomplete="family-name" maxlength="<?= NAME_MAX ?>" placeholder="Enter family name" value="<?= e($o('family_name')) ?>"<?= field_state('family_name', $errors) ?>>
                <?= field_error('family_name', $errors) ?>
              </div>
              <div class="field col-3">
                <?= field_label('name_extension', 'Name Extension', false) ?>
                <div class="ext-pair">
                  <select id="name_extension" name="name_extension"<?= field_state('name_extension', $errors) ?>>
                    <option value="">None</option>
                    <?php foreach (NAME_EXTENSION_OPTIONS as $ext): ?>
                      <option value="<?= e($ext) ?>"<?= selected($o('name_extension'), $ext) ?>><?= e($ext) ?></option>
                    <?php endforeach; ?>
                    <option value="Other"<?= selected($o('name_extension'), 'Other') ?>>Other</option>
                  </select>
                  <div class="ext-other" id="ext-other-field"<?= $o('name_extension') === 'Other' ? '' : ' hidden' ?>>
                    <label for="name_extension_other" class="sr-only">Other extension</label>
                    <input id="name_extension_other" name="name_extension_other" type="text" maxlength="4" placeholder="I, II, III" value="<?= e($o('name_extension_other')) ?>"<?= field_state('name_extension_other', $errors) ?>>
                  </div>
                </div>
                <?= field_error('name_extension', $errors) ?>
                <?= field_error('name_extension_other', $errors) ?>
              </div>
              <div class="field ico ico-calendar col-3">
                <?= field_label('birthdate', 'Birthdate', true) ?>
                <input id="birthdate" name="birthdate" type="date" max="<?= e($maxBirth) ?>" value="<?= e($o('birthdate')) ?>"<?= field_state('birthdate', $errors) ?>>
                <?= field_error('birthdate', $errors) ?>
              </div>
              <div class="field ico ico-hash col-3">
                <label for="age">Age</label>
                <input id="age" type="text" readonly tabindex="-1" placeholder="Auto-calculated">
                <p class="age-note"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="8" cy="8" r="6.6"/><path d="M8 7.2v4.1M8 5.1v.1" stroke-linecap="round"/></svg>From your birthdate. The server checks it again.</p>
              </div>
            </div>
          </fieldset>

          <!-- 2. Address -->
          <fieldset class="form-section" id="sec-address">
            <legend><span class="section-no">2</span><span class="legend-text">Address</span></legend>
            <p class="step-intro">Your current home address. Use Title Case, for example: Agusan Del Norte.</p>
            <div class="reg-grid">
              <div class="field ico ico-pin col-3">
                <?= field_label('street', 'Purok / Street', true) ?>
                <input id="street" name="street" type="text" autocomplete="address-line1" placeholder="Enter street address" maxlength="50" value="<?= e($o('street')) ?>"<?= field_state('street', $errors) ?>>
                <?= field_error('street', $errors) ?>
              </div>
              <div class="field ico ico-house col-3">
                <?= field_label('barangay', 'Barangay', true) ?>
                <input id="barangay" name="barangay" type="text" placeholder="Enter barangay" maxlength="50" value="<?= e($o('barangay')) ?>"<?= field_state('barangay', $errors) ?>>
                <?= field_error('barangay', $errors) ?>
              </div>
              <div class="field ico ico-city col-3">
                <?= field_label('city', 'Municipality / City', true) ?>
                <input id="city" name="city" type="text" autocomplete="address-level2" placeholder="Enter municipality or city" maxlength="50" value="<?= e($o('city')) ?>"<?= field_state('city', $errors) ?>>
                <?= field_error('city', $errors) ?>
              </div>
              <div class="field ico ico-map col-3">
                <?= field_label('province', 'Province', true) ?>
                <input id="province" name="province" type="text" autocomplete="address-level1" placeholder="Enter province" maxlength="50" value="<?= e($o('province')) ?>"<?= field_state('province', $errors) ?>>
                <?= field_error('province', $errors) ?>
              </div>
              <div class="field ico ico-globe ico-select col-3">
                <?= field_label('country', 'Country', true) ?>
                <select id="country" name="country" autocomplete="country-name"<?= field_state('country', $errors) ?>>
                  <?php foreach (COUNTRY_OPTIONS as $country): ?>
                    <option value="<?= e($country) ?>"<?= selected($o('country') ?: 'Philippines', $country) ?>><?= e($country) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= field_error('country', $errors) ?>
              </div>
              <div class="field ico ico-mail col-3">
                <?= field_label('zip_code', 'ZIP Code', true) ?>
                <input id="zip_code" name="zip_code" type="text" inputmode="numeric" autocomplete="postal-code" placeholder="Enter ZIP code" maxlength="4" value="<?= e($o('zip_code')) ?>"<?= field_state('zip_code', $errors) ?>>
                <?= field_error('zip_code', $errors) ?>
              </div>
            </div>
          </fieldset>

          <!-- 3. BoardMap details -->
          <fieldset class="form-section" id="sec-boardmap">
            <legend><span class="section-no">3</span><span class="legend-text">BoardMap Details</span></legend>
            <p class="step-intro">How we can reach you, and the valid ID you will present.</p>
            <div class="reg-grid">
              <div class="field ico ico-phone col-3">
                <?= field_label('contact_number', 'Contact Number', true) ?>
                <input id="contact_number" name="contact_number" type="tel" inputmode="numeric" autocomplete="tel" maxlength="11" placeholder="09xxxxxxxxx" value="<?= e($o('contact_number')) ?>"<?= field_state('contact_number', $errors) ?>>
                <?= field_error('contact_number', $errors) ?>
              </div>
              <div class="field ico ico-people ico-select col-3">
                <?= field_label('account_type', 'Account Type', true) ?>
                <select id="account_type" name="account_type"<?= field_state('account_type', $errors) ?>>
                  <option value="">Select account type</option>
                  <?php foreach (ACCOUNT_TYPES as $type): ?>
                    <option value="<?= e($type) ?>"<?= selected($o('account_type'), $type) ?>><?= e($type) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= field_error('account_type', $errors) ?>
              </div>
              <div class="field ico ico-calendar col-3">
                <?= field_label('id_expiry_date', 'Valid ID Expiration Date', true) ?>
                <input id="id_expiry_date" name="id_expiry_date" type="date" min="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+' . ID_EXPIRY_MAX_YEARS . ' years'))) ?>" value="<?= e($o('id_expiry_date')) ?>"<?= field_state('id_expiry_date', $errors) ?>>
                <?= field_error('id_expiry_date', $errors) ?>
              </div>
              <div class="field ico ico-city col-3">
                <?= field_label('affiliation', 'School / Workplace / Business', true) ?>
                <input id="affiliation" name="affiliation" type="text" maxlength="<?= AFFILIATION_MAX ?>" autocomplete="organization" placeholder="e.g. CSU Cabadbaran" value="<?= e($o('affiliation')) ?>"<?= field_state('affiliation', $errors) ?>>
                <?= field_error('affiliation', $errors) ?>
              </div>
            </div>
          </fieldset>

          <!-- 4. Account -->
          <fieldset class="form-section" id="sec-account">
            <legend><span class="section-no">4</span><span class="legend-text">Account &amp; Password</span></legend>
            <p class="step-intro">You will use these to log in. Choose a strong password you do not use anywhere else.</p>
            <div class="reg-grid">
              <div class="field ico ico-mail col-3">
                <?= field_label('email', 'Email', true) ?>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" maxlength="100" value="<?= e($o('email')) ?>"<?= field_state('email', $errors) ?>>
                <?= field_error('email', $errors) ?>
              </div>
              <div class="field ico ico-at col-3">
                <?= field_label('username', 'Username', true) ?>
                <input id="username" name="username" type="text" autocomplete="username" placeholder="Choose a username" maxlength="20" value="<?= e($o('username')) ?>"<?= field_state('username', $errors) ?>>
                <p class="availability" id="username-status" aria-live="polite" hidden></p>
                <?= field_error('username', $errors) ?>
              </div>
              <div class="field ico ico-lock col-3">
                <?= field_label('password', 'Password', true) ?>
                <?= password_input('password', 'password', 'new-password', $errors, ['placeholder' => 'Strong password', 'data-strength-meter' => 'password-meter', 'data-username-field' => 'username']) ?>
                <div class="meter" id="password-meter" aria-live="polite" hidden><div class="meter-bar"><span></span></div><p class="meter-label">Strength: <b>-</b></p></div>
                <?= field_error('password', $errors) ?>
              </div>
              <div class="field ico ico-lock col-3">
                <?= field_label('password_confirm', 'Re-enter Password', true) ?>
                <?= password_input('password_confirm', 'password_confirm', 'new-password', $errors, ['placeholder' => 'Repeat password', 'data-match' => 'password']) ?>
                <?= field_error('password_confirm', $errors) ?>
              </div>
            </div>
          </fieldset>

          <!-- 5. Authentication questions -->
          <fieldset class="form-section" id="sec-questions">
            <legend><span class="section-no">5</span><span class="legend-text">Security Questions</span></legend>
            <p class="section-help">Choose <b>three different</b> questions. They are not case-sensitive.</p>
            <div class="reg-grid">
              <?php for ($i = 1; $i <= AUTH_QUESTION_COUNT; $i++): ?>
                <div class="field col-3">
                  <?= field_label("question_$i", "Question $i", true) ?>
                  <select id="question_<?= $i ?>" name="question_<?= $i ?>" class="question-select"<?= field_state("question_$i", $errors) ?>>
                    <option value="">Choose a question</option>
                    <?php foreach (QUESTION_BANK as $no => $text): ?>
                      <option value="<?= $no ?>"<?= selected($o("question_$i"), (string)$no) ?>><?= e($text) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?= field_error("question_$i", $errors) ?>
                </div>
                <div class="field col-3">
                  <?= field_label("answer_$i", "Answer $i", true) ?>
                  <input id="answer_<?= $i ?>" name="answer_<?= $i ?>" type="text" autocomplete="off" maxlength="50"<?= field_state("answer_$i", $errors) ?>>
                  <?= field_error("answer_$i", $errors) ?>
                </div>
              <?php endfor; ?>
            </div>
          </fieldset>

          <!-- 6. Consent and CAPTCHA -->
          <fieldset class="form-section" id="sec-consent">
            <legend><span class="section-no">6</span><span class="legend-text">Privacy &amp; Verification</span></legend>
            <p class="step-intro">Last step: agree to the Privacy Notice and type the characters you see in the image.</p>
            <div class="consent-captcha">
              <div class="consent-wrap">
                <div class="consent-box<?= isset($errors['privacy_consent']) ? ' is-invalid' : '' ?>">
                  <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" aria-describedby="err-privacy_consent">
                  <label for="privacy_consent">I have read the <a href="/privacy" target="_blank" rel="noopener">Privacy Notice</a> and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).<span class="req" aria-hidden="true">*</span></label>
                </div>
                <?= field_error('privacy_consent', $errors) ?>
              </div>
              <?= captcha_block('register', $errors) ?>
            </div>

            <!-- Protection 8: honeypot. Moved off-screen by CSS, hidden from screen
                 readers and skipped by Tab. A person never fills it; a bot does. -->
            <div class="hp-field" aria-hidden="true">
              <label for="website">Website</label>
              <input id="website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
            </div>
          </fieldset>
          </div><!-- /register-scroll -->

          <div class="form-actions">
            <button type="button" class="btn btn-step-back" id="step-back" hidden>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
              <span>Back</span>
            </button>
            <button type="button" class="btn btn-register btn-step-next" id="step-next" hidden>
              <span>Next</span>
              <span class="btn-end" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg></span>
            </button>
            <button type="submit" id="step-submit" class="btn btn-register btn-lg" data-loading-text="Creating account...">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9.5" cy="7.6" r="4" fill="currentColor"/><path d="M2.6 20.4c.8-4.1 3.6-6.4 6.9-6.4s6.1 2.3 6.9 6.4Z" fill="currentColor"/><path d="M19 8.4v6M16 11.4h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
              <span>Create Account</span>
              <span class="btn-end" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg></span>
            </button>
          </div>
        </form>
      </section>
    </div>
  </div>
</section>

<?php
page_end();
