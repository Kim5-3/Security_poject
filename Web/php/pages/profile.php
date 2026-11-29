<?php
declare(strict_types=1);

/*
 * /profile - My Profile, for every signed-in role.
 * Personal details (the encrypted Contact Number is decrypted only here,
 * for its owner), the account's security checklist and recent events.
 */
require APP_ROOT . '/php/account_data.php';

$user = require_login();
$role = user_role($user);
$contact = decrypt_field($user['contact_number_enc']);
$o = account_overview($user);

$fullName = preg_replace('/\s+/', ' ', trim($user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['family_name'] . ' ' . ($user['name_extension'] ?? '')));
$address = implode(', ', [$user['street'], 'Brgy. ' . $user['barangay'], $user['city'], $user['province'], $user['country'] . ' ' . $user['zip_code']]);
$age = age_from_birthdate(new DateTimeImmutable($user['birthdate']));
$roleLabel = ['renter' => 'Renter', 'owner' => 'Boarding House Owner', 'admin' => 'Administrator'][$role];

app_shell_start('My Profile', $user, 'profile', ['scripts' => ['/js/account.js']]);
app_page_head('My Profile', 'Your personal information and account security. Only you can see this page.');
?>
    <section class="lp-profile-card">
      <span class="lp-avatar-lg" aria-hidden="true"><?= e(app_initials($user)) ?></span>
      <div>
        <h2><?= e($fullName) ?></h2>
        <p>@<?= e($user['username']) ?> · <?= e($roleLabel) ?> · ID <?= e($user['id_number']) ?></p>
      </div>
      <ul class="lp-pills">
        <li class="is-ok"><?= app_icon('check') ?>Email verified</li>
        <li class="is-ok"><?= app_icon('shield') ?>Two-step sign-in</li>
      </ul>
    </section>

    <div class="lp-two">
      <section class="lp-panel" aria-labelledby="pi-title">
        <header class="lp-panel-head"><h2 id="pi-title">Personal information</h2></header>
        <dl class="lp-details">
          <div><dt><?= app_icon('calendar') ?>Birthdate</dt><dd><?= e(date('F j, Y', strtotime($user['birthdate']))) ?> <span class="muted">(<?= e($age) ?> years old)</span></dd></div>
          <div><dt><?= app_icon('mail') ?>Email</dt><dd><?= e($user['email']) ?></dd></div>
          <div><dt><?= app_icon('pin') ?>Address</dt><dd><?= e($address) ?></dd></div>
          <div>
            <dt><?= app_icon('phone') ?>Contact number</dt>
            <dd class="app-reveal">
              <span data-masked><?= e(app_mask_contact($contact)) ?></span>
              <span data-full hidden><?= e($contact ?? 'Unavailable') ?></span>
              <?php if ($contact !== null): ?><button type="button" class="lp-mini-btn" aria-pressed="false" data-reveal><?= app_icon('eye') ?><span>Show</span></button><?php endif; ?>
              <span class="lp-tag"><?= app_icon('lock') ?>Encrypted</span>
            </dd>
          </div>
          <div><dt><?= app_icon('calendar') ?>Valid ID expires</dt><dd><?= $user['id_expiry_date'] ? e(date('F j, Y', strtotime($user['id_expiry_date']))) . (strtotime($user['id_expiry_date']) < strtotime('today') ? ' <span class="lp-status lp-status-rejected">Expired</span>' : '') : '<span class="muted">Not provided</span>' ?></dd></div>
          <div><dt><?= app_icon('building') ?>School / Workplace</dt><dd><?= $user['affiliation'] ? e($user['affiliation']) : '<span class="muted">Not provided</span>' ?></dd></div>
          <div><dt><?= app_icon('user') ?>Account type</dt><dd><?= e($user['account_type']) ?><?= $role === 'admin' ? ' · Administrator' : '' ?></dd></div>
          <div><dt><?= app_icon('clock') ?>Member since</dt><dd><?= e(date('F j, Y', strtotime($user['created_at']))) ?></dd></div>
        </dl>
      </section>

      <section class="lp-panel" aria-labelledby="sec-title">
        <header class="lp-panel-head"><h2 id="sec-title">Account security</h2><span class="lp-score"><b><?= e($o['score']) ?></b>/100 · <?= e($o['score_label']) ?></span></header>
        <ul class="lp-checks">
          <?php foreach ($o['checks'] as [$label, $detail, $ok]): ?>
            <li class="<?= $ok ? 'is-ok' : 'is-warn' ?>"><span class="lp-check-mark"><?= app_icon($ok ? 'check' : 'alert') ?></span><div><b><?= e($label) ?></b><small><?= e($detail) ?></small></div></li>
          <?php endforeach; ?>
        </ul>
        <p class="lp-note">Last 30 days: <b><?= e($o['signins30']) ?></b> sign-ins, <b><?= e($o['failed30']) ?></b> failed attempts.<?= $o['previous'] ? ' Previous sign-in ' . e(app_time_ago($o['previous']['created_at'])) . ' from ' . e($o['previous']['ip_address']) . '.' : '' ?></p>
      </section>
    </div>

    <section class="lp-panel" aria-labelledby="ev-title">
      <header class="lp-panel-head"><h2 id="ev-title">Recent security events</h2></header>
      <?php if (!$o['events']): ?>
        <p class="lp-muted-center">No security events yet.</p>
      <?php else: ?>
        <ol class="lp-timeline">
          <?php foreach ($o['events'] as $ev): [$label, $tone, $icon] = account_event_label($ev['event_type']); ?>
            <li class="tone-<?= e($tone) ?>"><span class="lp-tl-icon"><?= app_icon($icon) ?></span><div><b><?= e($label) ?></b><small><?= e(format_pht($ev['created_at'])) ?> · IP <?= e($ev['ip_address']) ?></small></div></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <p class="lp-note"><?= app_icon('alert') ?><span>See something you don’t recognise? Log out, then use <a href="/forgot-password">Forgot Password</a> to set a new password.</span></p>
    </section>
<?php
app_shell_end();
