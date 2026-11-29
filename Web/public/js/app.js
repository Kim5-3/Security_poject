/*
 * app.js - small helpers used on every page.
 * Everything here is convenience only. The server enforces every rule,
 * so the site still works (and stays secure) with JavaScript turned off.
 */
(function () {
  'use strict';

  // Show / Hide password toggle
  document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.dataset.target);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      var label = button.querySelector('.toggle-label');
      if (label) label.textContent = show ? 'Hide password' : 'Show password';
      else button.textContent = show ? 'Hide' : 'Show';
      button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
      button.classList.toggle('is-visible', show);
      input.focus();
    });
  });

  // CAPTCHA refresh button: load a brand-new image (the server makes a new answer)
  document.querySelectorAll('.captcha-refresh').forEach(function (button) {
    button.addEventListener('click', function () {
      var img = button.parentElement.querySelector('.captcha-img');
      if (!img) return;
      img.src = img.dataset.base + '&t=' + Date.now();
      var input = button.closest('.captcha').querySelector('input');
      if (input) { input.value = ''; input.focus(); }
    });
  });

  // Loading state on submit (prevents double submits and shows progress)
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var button = form.querySelector('button[type="submit"][data-loading-text]');
      if (!button || button.disabled) return;
      window.setTimeout(function () {
        // Another script (e.g. register.js) may have stopped the submit because
        // a field is invalid. Then the form is NOT being sent: keep the button usable.
        if (event.defaultPrevented) return;
        button.dataset.label = button.textContent;
        button.textContent = button.dataset.loadingText;
        button.classList.add('is-loading');
        button.disabled = true;
      }, 0);
    });
  });

  // Dashboard sidebar: highlight the clicked section link
  document.querySelectorAll('.dash-sidebar a').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelectorAll('.dash-sidebar a').forEach(function (l) { l.classList.remove('is-active'); });
      link.classList.add('is-active');
    });
  });
})();
