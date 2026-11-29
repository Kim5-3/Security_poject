/*
 * dashboard.js - draws the Chart.js bar chart and refreshes the whole
 * dashboard every 60 seconds from /admin/api/dashboard (admin session
 * required on the server).
 *
 * XSS safety: log values are attacker-controlled (e.g. a username typed as
 * <script>alert(1)</script>). Every value is inserted with textContent,
 * which shows it as plain text and never runs it. innerHTML is never used
 * with log data.
 */
(function () {
  'use strict';
  var root = document.getElementById('dashboard');
  if (!root) return;
  var REFRESH_SECONDS = 60;
  var chart = null;

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function toneFor(type) {
    if (['LOGIN_SUCCESS', 'ACCOUNT_VERIFIED', 'REGISTERED', 'PASSWORD_CHANGED', 'LOGOUT', 'LISTING_APPROVED'].indexOf(type) !== -1) return 'ok';
    if (['LOGIN_FAILED', 'OTP_FAILED', 'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_ACCESS_DENIED', 'RECOVERY_ANSWER_FAILED', 'HONEYPOT_TRIGGERED', 'EMAIL_FAILED', 'ROLE_ACCESS_DENIED', 'LISTING_ACCESS_DENIED', 'UPLOAD_REJECTED'].indexOf(type) !== -1) return 'bad';
    if (type.indexOf('LOCKOUT') === 0 || ['IP_BLOCKED', 'LOGIN_BLOCKED', 'SESSION_TIMEOUT', 'LISTING_REJECTED'].indexOf(type) !== -1) return 'warn';
    return 'info';
  }

  // ---- Chart -------------------------------------------------------------
  function drawChart(hourly) {
    var canvas = document.getElementById('failed-chart');
    if (!canvas || typeof window.Chart === 'undefined') return;
    var labels = hourly.map(function (h) { return h.label; });
    var values = hourly.map(function (h) { return h.count; });
    if (chart) {
      chart.data.labels = labels;
      chart.data.datasets[0].data = values;
      chart.update();
      return;
    }
    var ctx = canvas.getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 280);
    grad.addColorStop(0, 'rgba(255, 92, 138, 0.95)');
    grad.addColorStop(1, 'rgba(255, 92, 138, 0.18)');
    chart = new window.Chart(canvas, {
      type: 'bar',
      data: { labels: labels, datasets: [{ label: 'Failed log-ins', data: values, backgroundColor: grad, hoverBackgroundColor: '#FF7AA2', borderRadius: 5, maxBarThickness: 20 }] },
      options: {
        responsive: true, maintainAspectRatio: false, animation: { duration: 300 },
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#0B1B33', borderColor: 'rgba(120, 200, 255, .35)', borderWidth: 1, titleColor: '#EAF6FF', bodyColor: '#BFD3E6', padding: 10, callbacks: { title: function (items) { return 'Hour starting ' + items[0].label; } } }
        },
        scales: {
          x: { grid: { display: false }, border: { color: 'rgba(120, 170, 220, .25)' }, ticks: { color: '#7F97B2', maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
          y: { beginAtZero: true, border: { display: false }, ticks: { precision: 0, color: '#7F97B2' }, grid: { color: 'rgba(120, 170, 220, .12)' } }
        }
      }
    });
  }

  // ---- Render sections from JSON -----------------------------------------
  function render(data) {
    Object.keys(data.summary).forEach(function (key) {
      var node = root.querySelector('[data-stat="' + key + '"]');
      if (node) node.textContent = data.summary[key];
    });
    drawChart(data.hourly);
    var total = document.getElementById('chart-total');
    if (total) total.textContent = data.hourly.reduce(function (s, h) { return s + h.count; }, 0);

    var ips = document.getElementById('top-ips-body');
    ips.replaceChildren();
    if (!data.top_ips.length) {
      var tr0 = el('tr'); var td0 = el('td', 'empty', 'No failed attempts in the last 24 hours.'); td0.colSpan = 3; tr0.appendChild(td0); ips.appendChild(tr0);
    }
    data.top_ips.forEach(function (row) {
      var tr = el('tr');
      var tdIp = el('td'); tdIp.appendChild(el('code', '', row.ip)); tdIp.appendChild(el('small', 'muted block', row.usernames + ' username(s)'));
      var tdCount = el('td', 'num'); tdCount.appendChild(el('b', '', row.failures));
      var tdStatus = el('td'); tdStatus.appendChild(el('span', 'badge ' + (row.blocked ? 'badge-bad' : 'badge-muted'), row.blocked ? 'Blocked' : 'Not blocked'));
      tr.append(tdIp, tdCount, tdStatus);
      ips.appendChild(tr);
    });

    var flags = document.getElementById('flags-list');
    flags.replaceChildren();
    if (!data.flags.length) flags.appendChild(el('li', 'empty', 'No flags yet. Run the monitoring script to scan the activity log.'));
    data.flags.forEach(function (f) {
      var li = el('li', 'flag flag-' + String(f.severity).toLowerCase());
      li.appendChild(el('span', 'flag-sev', f.severity));
      var div = el('div');
      div.appendChild(el('b', '', f.pattern));
      div.appendChild(document.createTextNode(' · '));
      div.appendChild(el('code', '', f.target));
      div.appendChild(el('small', 'block muted', f.details + ' · ' + f.created_at));
      li.appendChild(div);
      flags.appendChild(li);
    });

    var events = document.getElementById('events-body');
    events.replaceChildren();
    if (!data.events.length) {
      var trE = el('tr'); var tdE = el('td', 'empty', 'No events match these filters.'); tdE.colSpan = 6; trE.appendChild(tdE); events.appendChild(trE);
    }
    data.events.forEach(function (ev) {
      var tr = el('tr');
      var cells = [
        ['Time', el('td', 'nowrap', ev.created_at)],
        ['Event', (function () { var td = el('td'); td.appendChild(el('span', 'badge badge-' + toneFor(ev.event_type), ev.event_type)); return td; })()],
        ['Username', ev.username_typed === null ? (function () { var td = el('td'); td.appendChild(el('span', 'muted', '-')); return td; })() : el('td', '', ev.username_typed)],
        ['IP', (function () { var td = el('td'); td.appendChild(el('code', '', ev.ip_address)); return td; })()],
        ['Details', el('td', '', ev.details)],
        ['Browser', (function () { var ua = String(ev.user_agent || ''); var td = el('td', 'ua', ua.length > 60 ? ua.slice(0, 59) + '…' : ua); td.title = ua; return td; })()]
      ];
      cells.forEach(function (c) { c[1].dataset.label = c[0]; tr.appendChild(c[1]); });
      events.appendChild(tr);
    });

    if (data.threat) {
      var threat = document.getElementById('threat');
      threat.className = 'app-threat threat-' + String(data.threat.level).replace(/[^a-z]/g, '');
      document.getElementById('threat-value').textContent = data.threat.label;
      document.getElementById('threat-why').textContent = data.threat.why;
    }

    document.getElementById('updated-at').textContent = data.generated_at;
  }

  // ---- Auto refresh -------------------------------------------------------
  var countdown = REFRESH_SECONDS;
  var next = document.getElementById('next-refresh');
  var dot = document.getElementById('live-dot');

  function refresh() {
    dot.classList.add('is-loading');
    fetch(root.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) {
        if (r.status === 401 || r.status === 403) { window.location.href = '/login'; throw new Error('session'); }
        return r.json();
      })
      .then(function (data) { render(data); dot.classList.remove('is-error'); })
      .catch(function () { dot.classList.add('is-error'); next.textContent = 'Refresh failed - retrying'; })
      .finally(function () { dot.classList.remove('is-loading'); });
  }

  window.setInterval(function () {
    countdown -= 1;
    if (countdown <= 0) { countdown = REFRESH_SECONDS; refresh(); }
    next.textContent = 'Next refresh in ' + countdown + 's';
  }, 1000);

  // First draw from the server-rendered data (no extra request)
  try {
    drawChart(JSON.parse(document.getElementById('failed-chart').dataset.hourly));
  } catch (e) { /* chart stays empty; the next refresh draws it */ }
})();
