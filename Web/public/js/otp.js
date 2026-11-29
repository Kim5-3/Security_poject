/*
 * otp.js - OTP page helpers: expiry countdown, resend cooldown, digits only.
 * The server decides when a code expires and when a resend is allowed;
 * these timers only display what the server said.
 */
(function () {
  'use strict';
  var input = document.getElementById('otp');
  if (input) {
    input.addEventListener('input', function () {
      input.value = input.value.replace(/\D/g, '').slice(0, 6);
      if (input.value.length === 6) input.classList.add('is-complete'); else input.classList.remove('is-complete');
    });
  }

  var timer = document.getElementById('otp-timer');
  var remaining = document.getElementById('otp-remaining');
  if (timer && remaining) {
    var left = parseInt(timer.dataset.seconds, 10) || 0;
    var t = window.setInterval(function () {
      left -= 1;
      if (left <= 0) {
        window.clearInterval(t);
        timer.innerHTML = '';
        var span = document.createElement('span');
        span.className = 'text-danger';
        span.textContent = 'This code has expired. Please request a new code.';
        timer.appendChild(span);
        return;
      }
      remaining.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
      if (left <= 60) remaining.classList.add('text-danger');
    }, 1000);
  }

  var resend = document.getElementById('resend-button');
  if (resend) {
    var wait = parseInt(resend.dataset.wait, 10) || 0;
    if (wait > 0) {
      var r = window.setInterval(function () {
        wait -= 1;
        var c = document.getElementById('resend-count');
        if (c) c.textContent = wait;
        if (wait <= 0) {
          window.clearInterval(r);
          resend.disabled = false;
          resend.textContent = 'Resend code';
        }
      }, 1000);
    }
  }
})();
