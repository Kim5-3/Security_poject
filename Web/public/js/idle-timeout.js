/*
 * idle-timeout.js - warns one minute before the 15-minute idle logout.
 * The REAL timeout is on the server (php/session.php): after 15 minutes
 * without a request the session is destroyed no matter what this script
 * does. This script:
 *   - counts down and shows the warning one minute before,
 *   - treats real user activity on the page (typing, clicking, scrolling,
 *     touching) as activity: it tells the SERVER with a keep-alive request,
 *     at most once a minute, so the server-side timer is reset too,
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

  var PING_EVERY_MS = 60 * 1000;          // at most one keep-alive per minute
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
  // (then the user must answer it) and not more than once a minute.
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
