<?php
declare(strict_types=1);

/*
 * Security monitoring dashboard (handout section 13).
 * ADMIN ONLY and READ ONLY: no edit, delete or "clear logs" anywhere.
 * Every opening is logged as ADMIN_VIEWED_DASHBOARD (watching the logs is
 * itself logged). Every value printed below goes through e() because log
 * data - especially username_typed - is typed by attackers.
 */
require APP_ROOT . '/php/dashboard_data.php';

$admin = require_admin();
log_event('ADMIN_VIEWED_DASHBOARD', $admin['username'], $admin['id_number'], 'Dashboard opened');

$filters = dashboard_filters($_GET);
$data = dashboard_data($filters);
$s = $data['summary'];
$cards = [
    ['login_success', 'Successful log-ins', 'ok', '✓'],
    ['login_failed', 'Failed log-ins', 'bad', '✕'],
    ['accounts_locked', 'Accounts locked now', 'warn', '⏱'],
    ['ips_blocked', 'IPs blocked now', 'warn', '⛔'],
    ['otp_sent', 'OTPs sent', 'info', '✉'],
    ['otp_failed', 'Failed OTP attempts', 'bad', '#'],
    ['alerts_sent', 'Alert emails sent', 'info', '!'],
];
$query = http_build_query(array_filter($filters));

page_start('Security dashboard', [
    'user' => $admin, 'body_class' => 'page-dashboard', 'main_class' => 'dashboard-main',
    'scripts' => ['/js/vendor/chart.umd.min.js', '/js/idle-timeout.js', '/js/dashboard.js'],
]);
?>
<div class="dash">
  <aside class="dash-sidebar" aria-label="Dashboard sections">
    <p class="dash-sidebar-title">Monitoring</p>
    <nav>
      <a href="#overview" class="is-active"><span aria-hidden="true">▦</span>Overview</a>
      <a href="#chart"><span aria-hidden="true">▮</span>Failed log-ins</a>
      <a href="#top-ips"><span aria-hidden="true">⌖</span>Top IP addresses</a>
      <a href="#flags"><span aria-hidden="true">⚑</span>Security flags</a>
      <a href="#events"><span aria-hidden="true">≡</span>Recent events</a>
    </nav>
    <div class="dash-sidebar-foot">
      <span class="badge badge-muted">Read-only</span>
      <p>Logs can only be viewed. Nothing here edits or deletes a record.</p>
    </div>
  </aside>

  <div class="dash-content" id="dashboard" data-endpoint="/admin/api/dashboard<?= $query ? '?' . e($query) : '' ?>">
    <header class="dash-head" id="overview">
      <div>
        <p class="eyebrow">Admin · <?= e($admin['username']) ?></p>
        <h1>Security monitoring</h1>
        <p class="muted">Today’s activity, Philippine time. Auto-refreshes every 60 seconds.</p>
      </div>
      <div class="refresh-status" aria-live="polite">
        <span class="live-dot" id="live-dot" aria-hidden="true"></span>
        <span>Updated <b id="updated-at"><?= e($data['generated_at']) ?></b></span>
        <span class="muted small" id="next-refresh">Next refresh in 60s</span>
      </div>
    </header>

    <section class="stat-grid" aria-label="Today's summary">
      <?php foreach ($cards as [$key, $label, $tone, $icon]): ?>
        <article class="stat-card stat-<?= e($tone) ?>">
          <span class="stat-icon" aria-hidden="true"><?= e($icon) ?></span>
          <p class="stat-label"><?= e($label) ?></p>
          <p class="stat-value" data-stat="<?= e($key) ?>"><?= e($s[$key]) ?></p>
        </article>
      <?php endforeach; ?>
    </section>

    <div class="dash-row">
      <section class="card panel panel-chart" id="chart">
        <div class="panel-head"><h2>Failed log-ins per hour</h2><span class="muted small">Last 24 hours</span></div>
        <div class="chart-box"><canvas id="failed-chart" data-hourly="<?= e(json_encode($data['hourly'])) ?>" aria-label="Bar chart of failed log-ins per hour for the last 24 hours" role="img"></canvas></div>
        <p class="muted small chart-total">Total in 24 h: <b id="chart-total"><?= e(array_sum(array_column($data['hourly'], 'count'))) ?></b></p>
      </section>

      <section class="card panel" id="top-ips">
        <div class="panel-head"><h2>Top IP addresses</h2><span class="muted small">Most failures, 24 h</span></div>
        <div class="table-wrap">
          <table class="table table-compact">
            <thead><tr><th>IP address</th><th class="num">Failures</th><th>Status</th></tr></thead>
            <tbody id="top-ips-body">
              <?php if (!$data['top_ips']): ?>
                <tr><td colspan="3" class="empty">No failed attempts in the last 24 hours.</td></tr>
              <?php endif; ?>
              <?php foreach ($data['top_ips'] as $row): ?>
                <tr>
                  <td><code><?= e($row['ip']) ?></code><small class="muted block"><?= e($row['usernames']) ?> username(s)</small></td>
                  <td class="num"><b><?= e($row['failures']) ?></b></td>
                  <td><?= $row['blocked'] ? '<span class="badge badge-bad">Blocked</span>' : '<span class="badge badge-muted">Not blocked</span>' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <section class="card panel" id="flags">
      <div class="panel-head"><h2>Security flags</h2><span class="muted small">Written by <code>php scripts/monitor.php</code></span></div>
      <ul class="flag-list" id="flags-list">
        <?php if (!$data['flags']): ?>
          <li class="empty">No flags yet. Run the monitoring script to scan the activity log.</li>
        <?php endif; ?>
        <?php foreach ($data['flags'] as $f): ?>
          <li class="flag flag-<?= e(strtolower($f['severity'])) ?>">
            <span class="flag-sev"><?= e($f['severity']) ?></span>
            <div><b><?= e($f['pattern']) ?></b> · <code><?= e($f['target']) ?></code><small class="block muted"><?= e($f['details']) ?> · <?= e($f['created_at']) ?></small></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="card panel" id="events">
      <div class="panel-head"><h2>Recent events</h2><span class="muted small">Latest 50</span></div>
      <form class="filters" method="get" action="/admin/dashboard" id="filter-form">
        <div class="field"><label for="f-from">From</label><input id="f-from" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
        <div class="field"><label for="f-to">To</label><input id="f-to" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
        <div class="field"><label for="f-type">Event type</label>
          <select id="f-type" name="type"><option value="">All events</option>
            <?php foreach (LOG_EVENT_TYPES as $t): ?><option value="<?= e($t) ?>"<?= selected($filters['type'], $t) ?>><?= e($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="f-user">Username</label><input id="f-user" type="search" name="username" maxlength="100" value="<?= e($filters['username']) ?>"></div>
        <div class="field"><label for="f-ip">IP address</label><input id="f-ip" type="search" name="ip" maxlength="45" value="<?= e($filters['ip']) ?>"></div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit">Apply</button><a class="btn btn-ghost" href="/admin/dashboard">Reset</a></div>
      </form>
      <div class="table-wrap">
        <table class="table events-table">
          <thead><tr><th>Time (PHT)</th><th>Event</th><th>Username typed</th><th>IP address</th><th>Details</th><th>Browser / device</th></tr></thead>
          <tbody id="events-body">
            <?php if (!$data['events']): ?>
              <tr><td colspan="6" class="empty">No events match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($data['events'] as $ev): ?>
              <tr>
                <td data-label="Time" class="nowrap"><?= e($ev['created_at']) ?></td>
                <td data-label="Event"><span class="badge badge-<?= e(event_tone($ev['event_type'])) ?>"><?= e($ev['event_type']) ?></span></td>
                <td data-label="Username"><?= $ev['username_typed'] !== null ? e($ev['username_typed']) : '<span class="muted">-</span>' ?></td>
                <td data-label="IP"><code><?= e($ev['ip_address']) ?></code></td>
                <td data-label="Details"><?= e($ev['details']) ?></td>
                <td data-label="Browser" class="ua" title="<?= e($ev['user_agent']) ?>"><?= e(mb_strimwidth($ev['user_agent'], 0, 60, '…')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>
<?php
page_end();
