/*
 * idle-timeout.js - shows a countdown warning before the idle logout
 * (IDLE_TIMEOUT_SECONDS / IDLE_WARNING_SECONDS in php/settings.php).
 * The REAL timeout is on the server (php/session.php): after that time
 * without a request the session is destroyed no matter what this script
 * does. This script:
 *   - counts down and shows the warning before the limit,
 *   - treats real user activity on the page (typing, clicking, scrolling,
 *     touching) as activity: it tells the SERVER with a keep-alive request,
 *     throttled to a fraction of the limit, so the server timer resets too,
 *   - moves the user to the log-in page when the time is up.
 * Only the server decides; if the session already expired, the keep-alive
 * gets 401 and the page goes to log-in.
 */
(function () {
  'use strict';
  var body = document.body;
  var total = parseInt(body.dataset.idleSeconds, 10);
  var warnAt = parseInt(body.dataset.idleWarning, 10);
  if (!total || !warnAt) return;

  // At most one keep-alive per minute, or more often for a short limit, so
  // real activity always reaches the server before the session expires.
  var PING_EVERY_MS = Math.min(60, Math.max(1, Math.floor(total / 5))) * 1000;
  var modal = document.getElementById('idle-modal');
  var countEl = document.getElementById('idle-count');
  var stay = document.getElementById('idle-stay');
  var lastActivity = Date.now();          // last time the SERVER saw us
  var lastPing = Date.now();
  var pending = false;
  var shown = false;

  function secondsLeft() { return total - Math.floor((Date.now() - lastActivity) / 1000); }

  function keepAlive(onDone) {
    if (pending) return;
    pending = true;
    fetch('/session/keepalive', {
      method: 'POST',
      headers: { 'X-CSRF-Token': body.dataset.csrf, Accept: 'application/json' },
      credentials: 'same-origin'
    }).then(function (r) {
      pending = false;
      if (r.status === 401 || r.status === 403) { window.location.href = '/login'; return; }
      lastActivity = Date.now();
      lastPing = Date.now();
      if (onDone) onDone();
    }).catch(function () { pending = false; });
  }

  // Real activity resets the timer - but only while the warning is not up
  // (then the user must answer it), throttled to PING_EVERY_MS.
  function onActivity() {
    if (shown) return;
    if (Date.now() - lastPing >= PING_EVERY_MS) keepAlive();
  }
  ['keydown', 'mousedown', 'scroll', 'touchstart', 'wheel'].forEach(function (type) {
    window.addEventListener(type, onActivity, { passive: true });
  });

  window.setInterval(function () {
    var left = secondsLeft();
    if (left <= -2) {
      // Slightly after the server limit, so the server has already ended the session.
      window.location.href = '/account';
      return;
    }
    if (left <= warnAt) {
      if (!shown) { modal.hidden = false; shown = true; stay.focus(); }
      countEl.textContent = Math.max(0, left);
    }
  }, 1000);

  stay.addEventListener('click', function () {
    keepAlive(function () { modal.hidden = true; shown = false; });
  });
})();
