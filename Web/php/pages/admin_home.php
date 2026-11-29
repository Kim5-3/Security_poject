<?php
declare(strict_types=1);

/*
 * /admin - Administrator dashboard: six figures, the oldest submissions
 * waiting for review, and a short link to Security Monitoring.
 * ADMIN ONLY. Read-only.
 */
require APP_ROOT . '/php/dashboard_data.php';

$admin = require_admin();
$pdo = db();
$u = $pdo->query("SELECT COUNT(*) AS users, SUM(account_type = 'Boarding House Owner' AND role <> 'admin') AS owners FROM users")->fetch();
$st = array_column($pdo->query('SELECT status, COUNT(*) AS n FROM boarding_houses GROUP BY status')->fetchAll(), 'n', 'status');
$pending = $pdo->query(
    "SELECT b.*, u.first_name, u.family_name FROM boarding_houses b JOIN users u ON u.id_number = b.owner_id
     WHERE b.status = 'pending' ORDER BY b.submitted_at ASC, b.id ASC LIMIT 5"
)->fetchAll();
$covers = listing_covers(array_column($pending, 'id'));
$stmt = $pdo->prepare('SELECT COUNT(*) FROM login_state WHERE locked_until > ?');
$stmt->execute([now_sql()]);
$sec = ['failed' => count_events_since('LOGIN_FAILED', date('Y-m-d 00:00:00')), 'locked' => (int)$stmt->fetchColumn()];
$pendingCount = (int)($st['pending'] ?? 0);

app_shell_start('Admin Dashboard', $admin, 'dashboard', ['badges' => ['approvals' => $pendingCount]]);
app_page_head(app_greeting() . ', ' . $admin['first_name'], 'Review boarding house submissions and keep BoardMap safe.');
?>
    <section class="lp-kpis lp-kpis-6" aria-label="Overview">
      <article class="lp-kpi"><span class="lp-kpi-icon tone-navy"><?= app_icon('user') ?></span><p>Total Registered Users</p><b><?= e($u['users']) ?></b></article>
      <article class="lp-kpi"><span class="lp-kpi-icon tone-teal"><?= app_icon('building') ?></span><p>Total Owners</p><b><?= e((int)$u['owners']) ?></b></article>
      <article class="lp-kpi"><span class="lp-kpi-icon tone-navy"><?= app_icon('home') ?></span><p>Total Boarding Houses</p><b><?= e(array_sum($st)) ?></b></article>
      <a class="lp-kpi lp-kpi-link" href="/admin/approvals"><span class="lp-kpi-icon tone-warn"><?= app_icon('clock') ?></span><p>Pending Approvals</p><b><?= e($pendingCount) ?></b></a>
      <a class="lp-kpi lp-kpi-link" href="/admin/listings?status=approved"><span class="lp-kpi-icon tone-ok"><?= app_icon('check') ?></span><p>Approved Boarding Houses</p><b><?= e($st['approved'] ?? 0) ?></b></a>
      <a class="lp-kpi lp-kpi-link" href="/admin/listings?status=rejected"><span class="lp-kpi-icon tone-bad"><?= app_icon('x') ?></span><p>Rejected Boarding Houses</p><b><?= e($st['rejected'] ?? 0) ?></b></a>
    </section>

    <div class="lp-two lp-two-wide">
      <section class="lp-panel" aria-labelledby="q-title">
        <header class="lp-panel-head"><h2 id="q-title">Waiting for review</h2><a class="lp-link" href="/admin/approvals">Open approvals<?= app_icon('arrow') ?></a></header>
        <?php if (!$pending): ?>
          <p class="lp-muted-center">Nothing to review. All submissions are handled.</p>
        <?php else: ?>
          <ul class="lp-rows">
            <?php foreach ($pending as $l): ?>
              <li>
                <?= listing_cover_html($covers[(int)$l['id']] ?? null, $l['name'], 'lp-thumb') ?>
                <div class="lp-row-main"><b><?= e($l['name']) ?></b><small><?= e($l['first_name'] . ' ' . $l['family_name']) ?> · submitted <?= e(app_time_ago($l['submitted_at'])) ?></small></div>
                <span class="lp-row-price"><?= e(peso($l['monthly_price'])) ?><small>/mo</small></span>
                <a class="btn btn-ghost btn-sm" href="/listings/view?id=<?= e($l['id']) ?>#review">Review</a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <section class="lp-panel lp-sec-card" aria-labelledby="s-title">
        <header class="lp-panel-head"><h2 id="s-title">Security today</h2></header>
        <dl class="lp-facts">
          <div><dt>Failed log-ins</dt><dd><?= e($sec['failed']) ?></dd></div>
          <div><dt>Accounts locked now</dt><dd><?= e($sec['locked']) ?></dd></div>
        </dl>
        <a class="btn btn-ghost btn-block" href="/admin/dashboard"><?= app_icon('shield') ?>Open Security Monitoring</a>
      </section>
    </div>
<?php
app_shell_end();
