<?php
$home = rtrim($base, '/');
$loginHref = ($home ?: '') . '/login';
$registerHref = ($home ?: '') . '/register';
$privacyHref = ($home ?: '') . '/privacy';
$dashboardHref = $landingUser ? ($home ?: '') . '/dashboard/' . rawurlencode($landingUser['role']) : $loginHref;
$firstName = $landingUser ? explode(' ', trim((string)$landingUser['full_name']))[0] : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f8fb">
  <meta name="description" content="BoardMap-Security helps protect accounts with email verification, login safeguards, and account security monitoring.">
  <title>BoardMap-Security · Account protection, made clear</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/app.css">
  <link rel="stylesheet" href="assets/theme.css">
</head>
<body class="public-page">
  <header class="public-header">
    <a class="public-brand" href="<?= htmlspecialchars(($home ?: '') . '/', ENT_QUOTES, 'UTF-8') ?>">
      <img src="assets/boardmap_logo.png" alt="">
      <span>BoardMap<small>SECURITY</small></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="public-nav" aria-label="Open navigation"><span></span><span></span></button>
    <nav class="public-nav" id="public-nav" aria-label="Main navigation">
      <a href="#home">Home</a><a href="#about">About</a><a href="#protection">Security features</a><a href="#contact">Contact</a>
      <div class="public-nav-actions">
        <a class="button button-quiet" href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?>"><?= $landingUser ? 'My dashboard' : 'Sign in' ?></a>
        <?php if (!$landingUser): ?><a class="button button-primary" href="<?= htmlspecialchars($registerHref, ENT_QUOTES, 'UTF-8') ?>">Get started</a><?php endif; ?>
      </div>
    </nav>
  </header>

  <main>
    <section class="public-hero" id="home">
      <div class="hero-copy">
        <p class="eyebrow"><span class="eyebrow-mark"></span> A clearer way to protect your account</p>
        <h1>Your account.<br><span>Your security.</span><br>Your control.</h1>
        <p class="hero-description">BoardMap-Security brings sign-in protection, email verification, and account recovery together in one straightforward experience.</p>
        <div class="hero-actions">
          <a class="button button-primary button-large" href="<?= htmlspecialchars($dashboardHref === $loginHref ? $registerHref : $dashboardHref, ENT_QUOTES, 'UTF-8') ?>"><?= $landingUser ? 'Open your dashboard' : 'Create your account' ?><span aria-hidden="true">↗</span></a>
          <a class="button button-outline button-large" href="<?= htmlspecialchars($dashboardHref === $loginHref ? $loginHref : $dashboardHref, ENT_QUOTES, 'UTF-8') ?>"><?= $landingUser ? 'Account overview' : 'Sign in' ?></a>
        </div>
        <div class="hero-proof"><span class="proof-icon" aria-hidden="true">✓</span><span>Protected sign-in with CAPTCHA, email codes, and progressive lockouts</span></div>
      </div>
      <div class="hero-visual" aria-label="Illustration of account security">
        <div class="visual-grid"></div>
        <div class="visual-orbit orbit-one"></div><div class="visual-orbit orbit-two"></div>
        <div class="security-window">
          <div class="window-top"><span class="window-dots"><i></i><i></i><i></i></span><span>ACCOUNT SECURITY</span><span class="window-menu">···</span></div>
          <div class="window-user"><span class="avatar-mark"><?= $landingUser ? htmlspecialchars(mb_strtoupper(mb_substr($firstName, 0, 1)), ENT_QUOTES, 'UTF-8') : 'BM' ?></span><span><b><?= $landingUser ? htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') . '’s account' : 'Your account' ?></b><small>Security overview</small></span><span class="window-check" aria-label="Security overview">✓</span></div>
          <div class="security-row"><span class="security-row-icon">01</span><span><b>Email verification</b><small>One-time email code</small></span><span class="row-state">ENABLED</span></div>
          <div class="security-row"><span class="security-row-icon">02</span><span><b>Sign-in safeguards</b><small>CAPTCHA and timed lockout</small></span><span class="row-state">ACTIVE</span></div>
          <div class="security-row"><span class="security-row-icon">03</span><span><b>Account recovery</b><small>Recovery questions and reset code</small></span><span class="row-state">READY</span></div>
          <div class="window-foot"><span class="window-shield" aria-hidden="true">◆</span><span>Security controls are checked by the server.</span></div>
        </div>
        <div class="visual-caption"><span class="caption-line"></span> ACCOUNT PROTECTION, MADE CLEAR</div>
      </div>
    </section>

    <section class="trust-strip" aria-label="Security controls">
      <span>BUILT AROUND PRACTICAL ACCOUNT PROTECTION</span>
      <div><b>01</b> Verify identity</div><div><b>02</b> Slow repeated attacks</div><div><b>03</b> Review security events</div>
    </section>

    <section class="content-section about-section" id="about">
      <div class="section-heading"><p class="eyebrow">THE PURPOSE</p><h2>Security should be visible<br>and understandable.</h2></div>
      <div class="about-copy"><p>BoardMap-Security is an account-protection system built around the steps that matter: verifying an email address, protecting sign-in, recovering access, and recording security events.</p><p>Each check is enforced by the server. The interface explains what is happening without overstating what any security system can guarantee.</p><a class="text-link" href="<?= htmlspecialchars($privacyHref, ENT_QUOTES, 'UTF-8') ?>">Read the privacy notice <span aria-hidden="true">↗</span></a></div>
    </section>

    <section class="protection-section" id="protection">
      <div class="section-heading section-heading-center"><p class="eyebrow">ACCOUNT PROTECTION</p><h2>Clear safeguards at every step.</h2><p>Security features work together throughout account setup, sign-in, and recovery.</p></div>
      <div class="feature-grid">
        <article class="feature-item"><span class="feature-number">01</span><div class="feature-symbol" aria-hidden="true">＋</div><h3>Secure registration</h3><p>Validated account details and recovery questions help establish a protected account.</p></article>
        <article class="feature-item"><span class="feature-number">02</span><div class="feature-symbol" aria-hidden="true">✉</div><h3>Email verification</h3><p>A single-use email code confirms the address before the account can sign in.</p></article>
        <article class="feature-item"><span class="feature-number">03</span><div class="feature-symbol" aria-hidden="true">⌁</div><h3>Progressive sign-in protection</h3><p>CAPTCHA checks, timed account lockouts, and network limits respond to repeated failures.</p></article>
        <article class="feature-item"><span class="feature-number">04</span><div class="feature-symbol" aria-hidden="true">▣</div><h3>Password security</h3><p>Passwords are stored using a password hashing algorithm, not as readable text.</p></article>
        <article class="feature-item"><span class="feature-number">05</span><div class="feature-symbol" aria-hidden="true">↺</div><h3>Account recovery</h3><p>Recovery questions and an email code support a controlled password reset.</p></article>
        <article class="feature-item"><span class="feature-number">06</span><div class="feature-symbol" aria-hidden="true">◷</div><h3>Security monitoring</h3><p>Access-controlled event records help administrators review authentication activity.</p></article>
      </div>
    </section>

    <section class="steps-section" id="how-it-works">
      <div class="section-heading"><p class="eyebrow">HOW IT WORKS</p><h2>Three steps to a<br>protected account.</h2></div>
      <ol class="steps-list"><li><span>01</span><div><h3>Create your account</h3><p>Enter the required details and choose your recovery questions.</p></div></li><li><span>02</span><div><h3>Verify your identity</h3><p>Confirm your email address with a short-lived verification code.</p></div></li><li><span>03</span><div><h3>Sign in securely</h3><p>Complete the sign-in checks before reaching your role-specific account area.</p></div></li></ol>
    </section>

    <section class="closing-section" id="contact">
      <div><p class="eyebrow">BOARDMAP-SECURITY</p><h2>Take control of your account.</h2><p>Start with a verified account and clear security controls.</p></div>
      <a class="button button-light" href="<?= htmlspecialchars($dashboardHref === $loginHref ? $registerHref : $dashboardHref, ENT_QUOTES, 'UTF-8') ?>"><?= $landingUser ? 'Go to dashboard' : 'Get started' ?><span aria-hidden="true">↗</span></a>
    </section>
  </main>

  <footer class="public-footer">
    <a class="public-brand footer-brand" href="#home"><img src="assets/boardmap_logo.png" alt=""><span>BoardMap<small>SECURITY</small></span></a>
    <p>Account security with clear, practical safeguards.</p>
    <div><a href="<?= htmlspecialchars($privacyHref, ENT_QUOTES, 'UTF-8') ?>">Privacy notice</a><span>© <?= date('Y') ?> BoardMap-Security</span></div>
  </footer>
  <script src="assets/landing.js" defer></script>
</body>
</html>

