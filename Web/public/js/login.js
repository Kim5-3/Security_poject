/*
 * login.js - Lockout countdown and Remember Me on the Log-in page.
 * Remember Me stores the username only (never the password); the lockout
 * seconds come from the SERVER. Re-enabling the button with browser tools
 * does not help: the server still refuses until the lockout expires.
 */
(function () {
  'use strict';

  // ---- Remember Me (username only) -------------------------------------
  var KEY = 'boardmap.login.username';
  var input = document.getElementById('username');
  var remember = document.getElementById('remember-me');
  var form = document.getElementById('login-form');

  if (input && remember) {
    try {
      var saved = window.localStorage.getItem(KEY);
      if (saved) {
        if (!input.value) input.value = saved;
        remember.checked = true;
      }
    } catch (e) { /* storage can be blocked in private mode */ }
  }
  if (form && input && remember) {
    form.addEventListener('submit', function () {
      try {
        if (remember.checked && input.value.trim() !== '') window.localStorage.setItem(KEY, input.value.trim());
        else window.localStorage.removeItem(KEY);
      } catch (e) { /* ignore */ }
    });
  }

  // ---- Attempts-left notice follows the typed username -------------------
  // The server lists the names that failed in this browser session and their
  // counts. The notice shows only while one of those names is typed.
  var notice = document.getElementById('attempts');
  if (notice && input) {
    var names = {};
    try { names = JSON.parse(notice.dataset.names || '{}'); } catch (e) { names = {}; }
    var perTier = parseInt(notice.dataset.perTier, 10) || 3;
    var row = notice.querySelector('.attempts-row');
    var leftText = document.getElementById('attempts-left');
    var lockText = document.getElementById('attempts-lock');
    var pips = notice.querySelectorAll('.attempts-pips i');

    input.addEventListener('input', function () {
      var info = names[input.value.trim().toLowerCase()];
      if (info && row) {
        leftText.textContent = info.left + (info.left === 1 ? ' attempt' : ' attempts') + ' left';
        lockText.textContent = info.lock;
        pips.forEach(function (pip, i) { pip.classList.toggle('used', i + 1 <= perTier - info.left); });
      }
      notice.classList.toggle('is-last', !!info && info.left === 1);
      notice.hidden = !info;
    });
  }

  // ---- Lockout countdown ------------------------------------------------
  var box = document.getElementById('lockout');
  if (!box) return;
  var seconds = parseInt(box.dataset.seconds, 10) || 0;
  var total = Math.max(seconds, parseInt(box.dataset.total, 10) || 0);
  var count = document.getElementById('lockout-count');
  var text = document.getElementById('lockout-text');
  var button = document.getElementById('login-button');
  // The server decides when the lock ends; this only counts down on screen.
  var endsAt = Date.now() + seconds * 1000;

  function fmt(sec) { return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2); }

  function tick() {
    seconds = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
    if (count) count.textContent = fmt(seconds);
    if (text) text.textContent = fmt(seconds);
    box.style.setProperty('--progress', total ? (seconds / total) : 0);
    if (seconds <= 0) {
      window.clearInterval(timer);
      box.classList.add('is-over');
      if (count) count.textContent = '✓';
      var title = box.querySelector('b');
      if (title) title.textContent = 'Lock ended';
      var note = document.getElementById('lockout-note');
      if (note) note.textContent = box.dataset.after || 'You can try again now.';
      if (button) button.disabled = false;
      // Re-enable every link the server disabled during the lock (header
      // "Register" and the card's "Please register here").
      document.querySelectorAll('.link-disabled[data-href]').forEach(function (span) {
        var link = document.createElement('a');
        link.href = span.dataset.href;
        if (span.id) link.id = span.id;
        link.textContent = span.textContent;
        span.replaceWith(link);
      });
    }
  }
  var timer = window.setInterval(tick, 250);
  tick();
})();
