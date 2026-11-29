<?php
declare(strict_types=1);

/*
 * Security monitoring dashboard (handout section 13).
 * ADMIN ONLY and READ ONLY: no edit, delete or "clear logs" anywhere.
 * Every opening is logged as ADMIN_VIEWED_DASHBOARD (watching the logs is
 * itself logged). Every value printed below goes through e() because log
 * data - especially username_typed - is typed by attackers.
 * js/dashboard.js refreshes the same elements every 60 seconds using
 * textContent only.
 */
require APP_ROOT . '/php/dashboard_data.php';

$admin = require_admin();
log_event('ADMIN_VIEWED_DASHBOARD', $admin['username'], $admin['id_number'], 'Dashboard opened');

$filters = dashboard_filters($_GET);
$data = dashboard_data($filters);
$s = $data['summary'];
$cards = [
    ['login_success', 'Successful log-ins', 'ok', 'check', 'Today'],
    ['login_failed', 'Failed log-ins', 'bad', 'x', 'Today'],
    ['accounts_locked', 'Accounts locked', 'warn', 'lock', 'Right now'],
    ['ips_blocked', 'IPs blocked', 'warn', 'ban', 'Right now'],
    ['otp_sent', 'OTPs sent', 'info', 'send', 'Today'],
    ['otp_failed', 'Failed OTP attempts', 'bad', 'hash', 'Today'],
    ['alerts_sent', 'Alert emails sent', 'info', 'bell', 'Today'],
];
$threat = dashboard_threat_level($s);
$query = http_build_query(array_filter($filters));
$hourTotal = array_sum(array_column($data['hourly'], 'count'));
$filtered = array_filter($filters) !== [];

app_shell_start('Security Monitoring', $admin, 'security', [
    'scripts' => ['/js/vendor/chart.umd.min.js', '/js/dashboard.js'],
    'badges' => ['approvals' => admin_pending_count()],
]);
?>
<div class="app-admin" id="dashboard" data-endpoint="/admin/api/dashboard<?= $query ? '?' . e($query) : '' ?>">
    <section class="app-hero app-hero-admin" id="overview" aria-labelledby="hero-title">
      <div class="app-hero-copy">
        <p class="app-eyebrow"><?= app_icon('shield') ?>Security operations · <?= e($admin['username']) ?></p>
        <h1 id="hero-title">Security <span>monitoring</span></h1>
        <p class="app-hero-lead">Today’s sign-in activity across BoardMap, in Philippine time. Figures refresh automatically every 60 seconds.</p>
        <div class="app-live" aria-live="polite">
          <span class="live-dot" id="live-dot" aria-hidden="true"></span>
          <span>Updated <b id="updated-at"><?= e($data['generated_at']) ?></b></span>
          <span class="app-live-next" id="next-refresh">Next refresh in 60s</span>
        </div>
      </div>
      <div class="app-threat threat-<?= e($threat['level']) ?>" id="threat" aria-live="polite">
        <span class="app-threat-ring" aria-hidden="true"><?= app_icon('shield') ?></span>
        <p class="app-threat-label">Threat level</p>
        <p class="app-threat-value" id="threat-value"><?= e($threat['label']) ?></p>
        <p class="app-threat-why" id="threat-why"><?= e($threat['why']) ?></p>
      </div>
    </section>

    <section class="app-stats app-stats-7" aria-label="Today's summary">
      <?php foreach ($cards as [$key, $label, $tone, $icon, $when]): ?>
        <article class="app-stat">
          <span class="app-stat-icon tone-<?= e($tone) ?>"><?= app_icon($icon) ?></span>
          <p class="app-stat-label"><?= e($label) ?></p>
          <p class="app-stat-value" data-stat="<?= e($key) ?>"><?= e($s[$key]) ?></p>
          <p class="app-stat-foot"><?= e($when) ?></p>
        </article>
      <?php endforeach; ?>
    </section>

    <div class="app-row app-row-wide">
      <section class="app-panel" id="chart" aria-labelledby="chart-title">
        <header class="app-panel-head">
          <div><h2 id="chart-title">Failed log-ins per hour</h2><p>Last 24 hours</p></div>
          <span class="app-tag app-tag-bad">Total <b id="chart-total"><?= e($hourTotal) ?></b></span>
        </header>
        <div class="app-chart-box"><canvas id="failed-chart" data-hourly="<?= e(json_encode($data['hourly'])) ?>" aria-label="Bar chart of failed log-ins per hour for the last 24 hours" role="img"></canvas></div>
      </section>

      <section class="app-panel" id="top-ips" aria-labelledby="ips-title">
        <header class="app-panel-head"><div><h2 id="ips-title">Top IP addresses</h2><p>Most failures, last 24 hours</p></div></header>
        <div class="app-table-wrap">
          <table class="app-table">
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

    <section class="app-panel" id="flags" aria-labelledby="flags-title">
      <header class="app-panel-head"><div><h2 id="flags-title">Security flags</h2><p>Attack patterns found by <code>php scripts/monitor.php</code></p></div><span class="app-tag"><?= app_icon('flag') ?>Latest 25</span></header>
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

    <section class="app-panel" id="events" aria-labelledby="events-title">
      <header class="app-panel-head"><div><h2 id="events-title">Event log</h2><p>Latest 50 events<?= $filtered ? ' matching your filters' : '' ?> · read-only</p></div><span class="app-tag"><?= app_icon('lock') ?>Append-only</span></header>
      <form class="app-filters" method="get" action="/admin/dashboard" id="filter-form">
        <div class="app-field"><label for="f-from">From</label><input id="f-from" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
        <div class="app-field"><label for="f-to">To</label><input id="f-to" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
        <div class="app-field"><label for="f-type">Event type</label>
          <select id="f-type" name="type"><option value="">All events</option>
            <?php foreach (LOG_EVENT_TYPES as $t): ?><option value="<?= e($t) ?>"<?= selected($filters['type'], $t) ?>><?= e($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="app-field"><label for="f-user">Username</label><input id="f-user" type="search" name="username" maxlength="100" value="<?= e($filters['username']) ?>" placeholder="Any"></div>
        <div class="app-field"><label for="f-ip">IP address</label><input id="f-ip" type="search" name="ip" maxlength="45" value="<?= e($filters['ip']) ?>" placeholder="Any"></div>
        <div class="app-filter-actions"><button class="app-btn app-btn-primary" type="submit"><?= app_icon('search') ?>Apply</button><a class="app-btn app-btn-ghost" href="/admin/dashboard">Reset</a></div>
      </form>
      <div class="app-table-wrap">
        <table class="app-table events-table">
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
<?php
app_shell_end();
