/*
 * password-meter.js - live Weak / Medium / Strong meter.
 * Same rules as password_strength() in php/validation.php:
 *   Weak   : < 8 characters, fewer than 3 character types, or contains
 *            the username or a very common word
 *   Medium : 8+ characters and 3 of: lower, upper, digit, symbol
 *   Strong : 12+ characters and all 4 types
 * The server re-checks; a Weak password is refused there too.
 */
window.passwordStrength = function (password, username) {
  'use strict';
  var types = (/[a-z]/.test(password) ? 1 : 0) + (/[A-Z]/.test(password) ? 1 : 0) +
              (/\d/.test(password) ? 1 : 0) + (/[^A-Za-z0-9]/.test(password) ? 1 : 0);
  var lower = password.toLowerCase();
  var common = ['password', 'qwerty', '12345', 'boardmap', 'admin', 'letmein'];
  for (var i = 0; i < common.length; i++) { if (lower.indexOf(common[i]) !== -1) return 'Weak'; }
  if (username && username.length >= 3 && lower.indexOf(username.toLowerCase()) !== -1) return 'Weak';
  var min = parseInt(document.body.dataset.passwordMin, 10) || 8;   // from php/settings.php
  if (Array.from(password).length < min || types < 3) return 'Weak';
  return (Array.from(password).length >= 12 && types === 4) ? 'Strong' : 'Medium';
};

(function () {
  'use strict';
  document.querySelectorAll('[data-strength-meter]').forEach(function (input) {
    var meter = document.getElementById(input.dataset.strengthMeter);
    var userField = document.getElementById(input.dataset.usernameField || '');
    if (!meter) return;
    var label = meter.querySelector('b');
    function update() {
      if (!input.value) { meter.hidden = true; return; }
      var level = window.passwordStrength(input.value, userField ? userField.value : '');
      meter.hidden = false;
      meter.dataset.level = level.toLowerCase();
      label.textContent = level + (level === 'Weak' ? ' - not accepted' : '');
    }
    input.addEventListener('input', update);
    if (userField) userField.addEventListener('input', update);
    update();
  });
})();
