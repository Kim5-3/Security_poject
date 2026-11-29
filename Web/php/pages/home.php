<?php
declare(strict_types=1);

/* Home page. Visitors see what the system does; logged-in users see a shortcut to their page. */

$user = current_user();
page_start('Home', ['brand_icon' => '/images/login-brand.svg', 'nav' => 'home', 'body_class' => 'page-home', 'main_class' => 'page home-page']);
?>
<section class="hero">
  <div class="hero-media" aria-hidden="true">
    <img class="hero-photo" src="/images/hero-house-city.png" alt="" width="1204" height="678" fetchpriority="high">
  </div>
  <span class="hero-emblem" aria-hidden="true"></span>
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="hero-badge">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>
        BoardMap · Cabadbaran City boarding house finder
      </p>
      <?php if ($user): ?>
        <h1>Welcome back, <?= e($user['first_name']) ?>.</h1>
        <p class="lead">You are signed in securely. Your session ends automatically after <?= IDLE_TIMEOUT_MINUTES ?> minutes of inactivity.</p>
        <div class="hero-actions">
          <?php if ($user['role'] === 'admin'): ?>
            <a class="btn btn-glow btn-lg" href="/admin/dashboard">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>
              Open security dashboard
            </a>
          <?php endif; ?>
          <a class="btn btn-outline btn-lg" href="/account">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.3"/><path d="M5.5 19.5c.7-3.1 3.1-4.8 6.5-4.8s5.8 1.7 6.5 4.8"/></svg>
            Go to my account
          </a>
        </div>
      <?php else: ?>
        <h1>Your BoardMap account,<br><span>protected at every step.</span></h1>
        <p class="lead">Register once, verify your email, and sign in with a one-time code. Every attempt to break in is blocked, recorded and reported to you.</p>
        <div class="hero-actions">
          <a class="btn btn-glow btn-lg" href="/register">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="8" r="3.2"/><path d="M4.6 19c.6-3 2.9-4.6 5.4-4.6s4.8 1.6 5.4 4.6"/><path d="M17.5 8.5h5M20 6v5"/></svg>
            Create an account
          </a>
          <a class="btn btn-outline btn-lg" href="/login">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h3.5A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5H14"/><path d="m10 8 4 4-4 4M14 12H4"/></svg>
            Log in
            <span class="btn-arrow" aria-hidden="true">→</span>
          </a>
          <span class="hero-next" aria-hidden="true">→</span>
        </div>
      <?php endif; ?>
    </div>
    <div class="hero-panel">
      <div class="security-card">
        <div class="security-card-head">
          <span class="security-shield" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.8 4.6 6v5.7c0 4.7 3.1 8.6 7.4 10.2 4.3-1.6 7.4-5.5 7.4-10.2V6L12 2.8Z"/><path d="m8.6 12 2.5 2.5 4.4-4.7"/></svg>
          </span>
          <h2>Account Security Status</h2>
        </div>
        <ul class="security-list">
          <li><span class="security-check" aria-hidden="true">✓</span>Email verified</li>
          <li><span class="security-check" aria-hidden="true">✓</span>Two-step sign in</li>
          <li><span class="security-check" aria-hidden="true">✓</span>Password encrypted &amp; hashed</li>
          <li><span class="security-check security-check-warn" aria-hidden="true">!</span>3 failed tries → locked</li>
        </ul>
      </div>
    </div>
  </div>
  <svg class="hero-wave" viewBox="0 0 1672 150" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 58 C 300 132, 640 150, 940 142 C 1240 134, 1460 92, 1672 34" fill="none" stroke="rgba(120,235,245,.38)" stroke-width="2"/>
    <path d="M0 58 C 300 132, 640 150, 940 142 C 1240 134, 1460 92, 1672 34 L 1672 150 L 0 150 Z" fill="#020B1E"/>
  </svg>
</section>

<section class="security-features">
  <div class="container">
    <div class="section-mark" aria-hidden="true">
      <span></span>
      <span class="section-mark-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.8 4.6 6v5.7c0 4.7 3.1 8.6 7.4 10.2 4.3-1.6 7.4-5.5 7.4-10.2V6L12 2.8Z"/><path d="m8.6 12 2.5 2.5 4.4-4.7"/></svg>
      </span>
      <span></span>
    </div>
    <h2 class="section-title">How BoardMap Security <em>protects</em> you</h2>
    <p class="section-sub">Advanced security features to keep your account and data safe.</p>
    <div class="feature-grid">
      <article class="feature-card">
        <span class="feature-icon feature-icon-blue" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="m4.2 8 7 5.1a1.5 1.5 0 0 0 1.6 0l7-5.1"/></svg>
        </span>
        <div class="feature-body">
          <h3>Email verification</h3>
          <p>A 6-digit code proves the inbox is yours before the account works. Codes expire in <?= OTP_EXPIRY_MINUTES ?> minutes.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
      <article class="feature-card">
        <span class="feature-icon feature-icon-teal" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z"/><rect x="9.5" y="11.4" width="5" height="4.2" rx="1"/><path d="M10.4 11.4v-1a1.6 1.6 0 0 1 3.2 0v1"/></svg>
        </span>
        <div class="feature-body">
          <h3>Two-step log-in</h3>
          <p>Your password is only step one. A fresh code is emailed every time you sign in.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
      <article class="feature-card">
        <span class="feature-icon feature-icon-purple" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.4V12l3.1 1.9"/></svg>
        </span>
        <div class="feature-body">
          <h3>Progressive lockout</h3>
          <p>3, 6 and 9 wrong tries lock sign-in for 15, 30 and 60 seconds - and we email you.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
      <article class="feature-card">
        <span class="feature-icon feature-icon-green" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5.6" r="2.2"/><circle cx="5.6" cy="17.2" r="2.2"/><circle cx="18.4" cy="17.2" r="2.2"/><path d="m10.9 7.5-4.1 7.4M13.1 7.5l4.1 7.4M7.8 17.2h8.4"/></svg>
        </span>
        <div class="feature-body">
          <h3>Network blocking</h3>
          <p><?= IP_BLOCK_THRESHOLD ?> failures from one network in <?= IP_BLOCK_WINDOW_MINUTES ?> minutes blocks it for <?= IP_BLOCK_MINUTES ?> minutes.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
      <article class="feature-card">
        <span class="feature-icon feature-icon-violet" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5.4c0 4.4 2.9 8.1 7 9.6 4.1-1.5 7-5.2 7-9.6V6l-7-3Z"/><path d="M9.9 9.5a2.2 2.2 0 1 1 3.4 1.9c-.8.5-1.3 1-1.3 2"/><path d="M12 16.4h.01"/></svg>
        </span>
        <div class="feature-body">
          <h3>Safe recovery</h3>
          <p>Forgot your password? Answer your own security question, then confirm with an email code.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
      <article class="feature-card">
        <span class="feature-icon feature-icon-cyan" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16"/><rect x="6.5" y="12" width="3" height="5.2" rx="1"/><rect x="10.8" y="8.4" width="3" height="8.8" rx="1"/><rect x="15.1" y="4.8" width="3" height="12.4" rx="1"/></svg>
        </span>
        <div class="feature-body">
          <h3>Active monitoring</h3>
          <p>Every security event is logged and scanned for attack patterns by our administrators.</p>
        </div>
        <span class="feature-arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 7l5 5-5 5"/></svg>
        </span>
      </article>
    </div>
  </div>
</section>
<?php
page_end();
