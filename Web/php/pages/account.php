<?php
declare(strict_types=1);

/*
 * The user's own page (protected). require_login() runs before anything is
 * shown. The encrypted Contact Number is decrypted here ONLY for its owner.
 */

$user = require_login();
$contact = decrypt_field($user['contact_number_enc']);

$stmt = db()->prepare(
    "SELECT event_type, ip_address, created_at FROM activity_log
     WHERE user_id = ? AND event_type IN ('LOGIN_SUCCESS','LOGIN_FAILED','OTP_FAILED','PASSWORD_CHANGED','LOCKOUT_TIER_1','LOCKOUT_TIER_2','LOCKOUT_TIER_3','ALERT_EMAIL_SENT','SESSION_INVALIDATED')
     ORDER BY id DESC LIMIT 8"
);
$stmt->execute([$user['id_number']]);
$events = $stmt->fetchAll();

$fullName = trim($user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['family_name'] . ' ' . ($user['name_extension'] ?? ''));
$fullName = preg_replace('/\s+/', ' ', $fullName);
$address = implode(', ', [$user['street'], 'Brgy. ' . $user['barangay'], $user['city'], $user['province'], $user['country'] . ' ' . $user['zip_code']]);
$labels = [
    'LOGIN_SUCCESS' => ['Successful log-in', 'ok'], 'LOGIN_FAILED' => ['Failed log-in', 'bad'],
    'OTP_FAILED' => ['Wrong one-time code', 'bad'], 'PASSWORD_CHANGED' => ['Password changed', 'info'],
    'LOCKOUT_TIER_1' => ['Account locked (tier 1)', 'warn'], 'LOCKOUT_TIER_2' => ['Account locked (tier 2)', 'warn'],
    'LOCKOUT_TIER_3' => ['Account locked (tier 3)', 'warn'], 'ALERT_EMAIL_SENT' => ['Security alert emailed', 'info'], 'SESSION_INVALIDATED' => ['Session ended after a password change', 'info'],
];

page_start('My account', ['user' => $user, 'body_class' => 'page-account', 'scripts' => ['/js/idle-timeout.js']]);
?>
<section class="container account-layout">
  <div class="account-hero card">
    <div class="avatar" aria-hidden="true"><?= e(mb_substr($user['first_name'], 0, 1) . mb_substr($user['family_name'], 0, 1)) ?></div>
    <div>
      <p class="eyebrow">My account</p>
      <h1><?= e($fullName) ?></h1>
      <p class="muted">@<?= e($user['username']) ?> · <?= e($user['account_type']) ?><?= $user['role'] === 'admin' ? ' · Administrator' : '' ?></p>
    </div>
    <div class="account-badges">
      <span class="badge badge-ok">✓ Email verified</span>
      <span class="badge badge-info">🔐 Two-step sign in</span>
    </div>
  </div>

  <?php if ($user['role'] === 'admin'): ?>
    <div class="alert alert-info">You are an administrator. <a href="/admin/dashboard">Open the security monitoring dashboard →</a></div>
  <?php endif; ?>

  <div class="account-grid">
    <article class="card">
      <h2 class="card-title">Personal information</h2>
      <dl class="details">
        <div><dt>ID Number</dt><dd><?= e($user['id_number']) ?></dd></div>
        <div><dt>Birthdate</dt><dd><?= e(date('F j, Y', strtotime($user['birthdate']))) ?> (<?= e(age_from_birthdate(new DateTimeImmutable($user['birthdate']))) ?> years old)</dd></div>
        <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Address</dt><dd><?= e($address) ?></dd></div>
      </dl>
    </article>

    <article class="card">
      <h2 class="card-title">BoardMap details</h2>
      <dl class="details">
        <div><dt>Contact Number <span class="badge badge-muted">🔒 encrypted</span></dt><dd><?= e($contact ?? 'Unavailable') ?></dd></div>
        <div><dt>Account type</dt><dd><?= e($user['account_type']) ?></dd></div>
      </dl>
    </article>

    <article class="card card-span">
      <h2 class="card-title">Recent security activity</h2>
      <?php if (!$events): ?>
        <p class="empty">No security events yet.</p>
      <?php else: ?>
        <ul class="timeline">
          <?php foreach ($events as $ev): [$label, $tone] = $labels[$ev['event_type']] ?? [$ev['event_type'], 'info']; ?>
            <li><span class="dot dot-<?= e($tone) ?>"></span><div><b><?= e($label) ?></b><small><?= e(format_pht($ev['created_at'])) ?> · IP <?= e($ev['ip_address']) ?></small></div></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="small muted">See something you don’t recognise? <a href="/forgot-password">Reset your password</a> after logging out.</p>
    </article>
  </div>
</section>
<?php
page_end();
