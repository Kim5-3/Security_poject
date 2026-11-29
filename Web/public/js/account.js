/*
 * account.js - Renter / Owner dashboard.
 * Show / Hide for the contact number (it is masked by default so it is not
 * read over the user's shoulder). The full value is already on this page,
 * which only its owner can open; this only toggles which span is visible.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    var box = btn.closest('.app-reveal');
    var masked = box.querySelector('[data-masked]');
    var full = box.querySelector('[data-full]');
    var label = btn.querySelector('span');
    btn.addEventListener('click', function () {
      var show = full.hidden;
      full.hidden = !show;
      masked.hidden = show;
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      label.textContent = show ? 'Hide' : 'Show';
    });
  });
})();
