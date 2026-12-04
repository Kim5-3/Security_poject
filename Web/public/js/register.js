/*
 * register.js - instant feedback on the registration (and change-password) form.
 * Mirrors php/validation.php so mistakes show up while typing, directly
 * under the field. It is NOT the real check: the server validates again.
 */
(function () {
  'use strict';

  function $(id) { return document.getElementById(id); }

  // Limits come from php/settings.php through data attributes on <body>
  // (one source of truth); the numbers after || are only a fallback.
  var limits = document.body.dataset;
  var USERNAME_MIN = parseInt(limits.usernameMin, 10) || 6;
  var USERNAME_MAX = parseInt(limits.usernameMax, 10) || 20;
  var PASSWORD_MIN = parseInt(limits.passwordMin, 10) || 8;
  var NAME_MIN = parseInt(limits.nameMin, 10) || 2;
  var NAME_MAX = parseInt(limits.nameMax, 10) || 50;

  function showError(name, message) {
    var box = document.querySelector('[data-error-for="' + name + '"]');
    var input = $(name);
    if (box) { box.textContent = message || ''; box.hidden = !message; }
    if (input) {
      input.classList.toggle('is-invalid', !!message);
      if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
    }
  }

  // ---- Same rules and messages as php/validation.php ----
  function nameError(value, label, required) {
    if (value === '') return required ? label + ' is required.' : '';
    if (/\d/.test(value)) return 'Numbers are not allowed in ' + label + '.';
    if (/[^\p{L} ]/u.test(value)) return 'Special characters are not allowed in ' + label + '.';
    if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
    var len = Array.from(value).length;
    if (len < NAME_MIN || len > NAME_MAX) return label + ' must be ' + NAME_MIN + ' to ' + NAME_MAX + ' characters.';
    var letters = value.replace(/\s/g, '');
    if (letters.length > 1 && letters === letters.toUpperCase() && letters !== letters.toLowerCase()) return 'Do not use all capital letters.';
    if (/(\p{L})\1\1/iu.test(value)) return 'Three consecutive identical letters are not allowed.';
    var words = value.split(' ');
    for (var i = 0; i < words.length; i++) {
      var first = words[i].charAt(0), rest = words[i].slice(1);
      if (first !== first.toUpperCase()) return 'First letter of your name must be capital.';
      if (rest !== rest.toLowerCase()) return 'Only the first letter of each word may be capital.';
    }
    return '';
  }

  function placeError(value, label) {
    if (value === '') return label + ' is required.';
    if (!/^[\p{L} ]+$/u.test(value)) return label + ' may contain letters and spaces only.';
    if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
    var len = Array.from(value).length;
    if (len < 2 || len > 50) return label + ' must be 2 to 50 characters.';
    var words = value.split(' ');
    for (var i = 0; i < words.length; i++) {
      if (words[i].charAt(0) !== words[i].charAt(0).toUpperCase() || words[i].slice(1) !== words[i].slice(1).toLowerCase()) {
        return label + ' must be in Title Case (for example: Agusan Del Norte).';
      }
    }
    return '';
  }

  function answerError(value) {
    if (value === '') return 'Answer is required.';
    if (!/^[\p{L} ]+$/u.test(value)) return 'Answer may contain letters and spaces only.';
    if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
    var len = Array.from(value).length;
    if (len < 2 || len > 50) return 'Answer must be 2 to 50 characters.';
    return '';
  }

  function usernameError(value) {
    if (value === '') return 'Username is required.';
    if (!/^[A-Za-z0-9]+$/.test(value)) return 'Username may contain letters and digits only.';
    if (!/^[A-Za-z]/.test(value)) return 'Username must start with a letter.';
    if (value.length < USERNAME_MIN || value.length > USERNAME_MAX) return 'Username must be ' + USERNAME_MIN + ' to ' + USERNAME_MAX + ' characters.';
    return '';
  }

  function ageFrom(dateString) {
    var b = new Date(dateString + 'T00:00:00');
    if (isNaN(b.getTime())) return null;
    var t = new Date();
    var age = t.getFullYear() - b.getFullYear();
    var m = t.getMonth() - b.getMonth();
    if (m < 0 || (m === 0 && t.getDate() < b.getDate())) age--;
    return { age: age, future: b > t };
  }

  var rules = {
    id_number: function (v) { return v === '' ? 'ID Number is required.' : (/^\d{4}-\d{4}$/.test(v) ? '' : 'ID Number must follow the format xxxx-xxxx.'); },
    first_name: function (v) { return nameError(v, 'First Name', true); },
    middle_name: function (v) { return nameError(v, 'Middle Name', false); },
    family_name: function (v) { return nameError(v, 'Family Name', true); },
    street: function (v) {
      if (v === '') return 'Purok / Street is required.';
      if (!/^[\p{L}0-9 ]+$/u.test(v)) return 'Purok / Street may contain letters, digits and spaces only.';
      if (v.indexOf('  ') !== -1) return 'Double space is not allowed.';
      return (v.length < 3 || v.length > 50) ? 'Purok / Street must be 3 to 50 characters.' : '';
    },
    barangay: function (v) { return placeError(v, 'Barangay'); },
    city: function (v) { return placeError(v, 'Municipality / City'); },
    province: function (v) { return placeError(v, 'Province'); },
    country: function (v) { return placeError(v, 'Country'); },
    zip_code: function (v) { return v === '' ? 'ZIP Code is required.' : (/^\d{4}$/.test(v) ? '' : 'ZIP Code must be exactly 4 digits.'); },
    email: function (v) {
      if (v === '') return 'Email is required.';
      if (/\s/.test(v)) return 'Email must not contain spaces.';
      if (v.length > 100) return 'Email must be at most 100 characters.';
      return /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v) ? '' : 'Please enter a valid email address.';
    },
    username: usernameError,
    contact_number: function (v) { return v === '' ? 'Contact Number is required.' : (/^09\d{9}$/.test(v) ? '' : 'Contact number must be 11 digits and start with 09.'); },
    id_expiry_date: function (v) {
      if (v === '') return 'Valid ID Expiration Date is required.';
      var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v);
      var d = m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
      if (!d || d.getMonth() !== +m[2] - 1) return 'Please enter a valid date for the Valid ID Expiration Date.';
      var today = new Date(); today.setHours(0, 0, 0, 0);
      if (d < today) return 'Your valid ID is already expired. Please use an ID that has not expired.';
      var max = new Date(today); max.setFullYear(max.getFullYear() + 15);
      return d > max ? 'Valid ID Expiration Date cannot be more than 15 years from today.' : '';
    },
    affiliation: function (v) {
      v = v.replace(/\s+/g, ' ').trim();
      if (v === '') return 'School / Workplace / Business is required.';
      if (v.length < 2 || v.length > 100) return 'School / Workplace / Business must be 2 to 100 characters.';
      return /^[\p{L}\p{N} .,'&()\/-]+$/u.test(v) && /\p{L}/u.test(v) ? '' : "School / Workplace / Business may only use letters, numbers, spaces and . , ' & ( ) / -";
    },
    answer_1: answerError, answer_2: answerError, answer_3: answerError,
    birthdate: function (v) {
      if (v === '') return 'Birthdate is required.';
      var r = ageFrom(v);
      if (!r || r.age > 120) return 'Please enter a valid birthdate.';
      if (r.future) return 'Birthdate cannot be in the future.';
      return r.age < 18 ? 'You must be at least 18 years old to register.' : '';
    }
  };

  Object.keys(rules).forEach(function (name) {
    var input = $(name);
    if (!input) return;
    var validate = function () { showError(name, rules[name](input.value.trim())); };
    input.addEventListener('blur', validate);
    input.addEventListener('input', function () { if (input.classList.contains('is-invalid')) validate(); });
  });

  // ID Number: insert the hyphen automatically (xxxx-xxxx)
  var idInput = $('id_number');
  if (idInput) {
    idInput.addEventListener('input', function () {
      var digits = idInput.value.replace(/\D/g, '').slice(0, 8);
      idInput.value = digits.length > 4 ? digits.slice(0, 4) + '-' + digits.slice(4) : digits;
    });
  }

  // Age is calculated automatically and is read-only
  var birth = $('birthdate'), age = $('age');
  function updateAge() {
    if (!birth || !age) return;
    var r = birth.value ? ageFrom(birth.value) : null;
    age.value = r && !r.future && r.age >= 0 && r.age <= 120 ? r.age + ' years old' : '';
  }
  if (birth) { birth.addEventListener('change', updateAge); birth.addEventListener('input', updateAge); updateAge(); }

  // Name extension: the "Other" text box only appears when Other is chosen
  var ext = $('name_extension'), otherField = $('ext-other-field');
  function toggleOther() { if (ext && otherField) otherField.hidden = ext.value !== 'Other'; }
  if (ext) { ext.addEventListener('change', toggleOther); toggleOther(); }

  // Security questions: a question chosen in one dropdown is disabled in the others
  var selects = Array.prototype.slice.call(document.querySelectorAll('.question-select'));
  function syncQuestions() {
    var chosen = selects.map(function (s) { return s.value; });
    selects.forEach(function (s, i) {
      Array.prototype.forEach.call(s.options, function (opt) {
        opt.disabled = opt.value !== '' && chosen.indexOf(opt.value) !== -1 && chosen[i] !== opt.value;
      });
    });
  }
  selects.forEach(function (s) { s.addEventListener('change', syncQuestions); });
  syncQuestions();

  // Re-enter Password must match
  document.querySelectorAll('[data-match]').forEach(function (confirm) {
    var original = $(confirm.dataset.match);
    var text = confirm.dataset.mismatchText || 'Passwords do not match.';
    function check() {
      if (!confirm.value) return;
      showError(confirm.name, confirm.value === original.value ? '' : text);
    }
    confirm.addEventListener('input', check);
    original.addEventListener('input', check);
  });

  // Username availability while typing (debounced). The server re-checks on submit.
  var username = $('username'), status = $('username-status'), timer = null;
  if (username && status && username.type !== 'hidden') {
    username.addEventListener('input', function () {
      window.clearTimeout(timer);
      var value = username.value.trim();
      var formatError = usernameError(value);
      if (formatError) { status.hidden = true; return; }
      status.hidden = false;
      status.className = 'availability is-checking';
      status.textContent = 'Checking availability…';
      timer = window.setTimeout(function () {
        fetch('/api/username-available?username=' + encodeURIComponent(value), { headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (username.value.trim() !== value) return;
            status.className = 'availability ' + (data.available ? 'is-available' : 'is-taken');
            status.textContent = (data.available ? '✓ ' : '✕ ') + data.message;
          })
          .catch(function () { status.hidden = true; });
      }, 350);
    });
  }

  // Runs every check that belongs inside `scope` (one step, or the whole form),
  // shows the messages, and returns the first field that is wrong (or null).
  function validateWithin(scope) {
    var firstBad = null;
    function inScope(el) { return el && scope.contains(el); }
    function flag(el) { if (!firstBad) firstBad = el; }

    Object.keys(rules).forEach(function (name) {
      var input = $(name);
      if (!inScope(input)) return;
      var msg = rules[name](input.value.trim());
      showError(name, msg);
      if (msg) flag(input);
    });
    selects.forEach(function (s) {
      if (!inScope(s)) return;
      showError(s.name, s.value === '' ? 'Please choose a question.' : '');
      if (s.value === '') flag(s);
    });
    var pw = $('password');
    if (inScope(pw)) {
      if (window.passwordStrength && window.passwordStrength(pw.value, username ? username.value : '') === 'Weak') {
        showError('password', pw.value.length < PASSWORD_MIN ? 'Password must be at least ' + PASSWORD_MIN + ' characters.' : 'Password is too weak. Use at least 3 of: upper case, lower case, number, symbol - and avoid your username.');
        flag(pw);
      }
      var again = $('password_confirm');
      if (again) {
        var againMsg = again.value === '' ? 'Please re-enter your password.' : (again.value !== pw.value ? 'Passwords do not match.' : '');
        showError('password_confirm', againMsg);
        if (againMsg) flag(again);
      }
    }
    var consent = $('privacy_consent');
    if (inScope(consent)) {
      if (!consent.checked) {
        showError('privacy_consent', 'You must agree to the Privacy Notice to register.');
        flag(consent);
      } else { showError('privacy_consent', ''); }
    }
    return firstBad;
  }

  var form = $('register-form');
  if (!form) return;

  // ---- Step-by-step wizard -------------------------------------------------
  // One section at a time: Personal -> Address -> BoardMap -> Account ->
  // Questions -> Verify. "Next" only moves on when the current step is valid.
  // Without JavaScript none of this runs and the whole form shows at once.
  var steps = Array.prototype.slice.call(form.querySelectorAll('.form-section'));
  var stepper = $('reg-stepper');
  var backBtn = $('step-back'), nextBtn = $('step-next'), submitBtn = $('step-submit');
  var wizard = steps.length > 1 && nextBtn && backBtn && submitBtn;
  var current = 0;

  function showStep(index, focusFirst) {
    current = Math.max(0, Math.min(index, steps.length - 1));
    steps.forEach(function (s, i) { s.hidden = i !== current; });
    if (stepper) {
      Array.prototype.forEach.call(stepper.children, function (li, i) {
        li.classList.toggle('is-done', i < current);
        li.classList.toggle('is-current', i === current);
        if (i === current) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
      });
    }
    var last = current === steps.length - 1;
    backBtn.hidden = current === 0;
    nextBtn.hidden = last;
    submitBtn.hidden = !last;
    var scroller = form.querySelector('.register-scroll');
    if (scroller) scroller.scrollTop = 0;
    if (focusFirst) {
      var first = steps[current].querySelector('input:not([type="hidden"]):not([readonly]):not([tabindex="-1"]), select');
      if (first) first.focus({ preventScroll: true });
    }
  }

  function stepOf(el) {
    for (var i = 0; i < steps.length; i++) { if (steps[i].contains(el)) return i; }
    return -1;
  }

  function goNext() {
    var bad = validateWithin(steps[current]);
    if (bad) { bad.focus(); return; }
    showStep(current + 1, true);
  }

  if (wizard) {
    form.classList.add('is-wizard');
    steps.forEach(function (s, i) {
      var legend = s.querySelector('legend');
      if (legend) legend.setAttribute('data-eyebrow', 'Step ' + (i + 1) + ' of ' + steps.length);
    });
    if (stepper) stepper.hidden = false;
    nextBtn.addEventListener('click', goNext);
    backBtn.addEventListener('click', function () { showStep(current - 1, true); });
    // After a server-side rejection, open the first step that has an error.
    var serverBad = form.querySelector('.is-invalid, [aria-invalid="true"]');
    var start = serverBad ? stepOf(serverBad) : 0;
    showStep(start < 0 ? 0 : start, false);
  }

  // On submit: run every rule; if something is wrong, show it and jump to the first error.
  form.addEventListener('submit', function (event) {
    // Enter key on an earlier step means "Next", not "Create Account".
    if (wizard && current < steps.length - 1) {
      event.preventDefault();
      goNext();
      return;
    }
    var firstBad = validateWithin(form);
    if (firstBad) {
      event.preventDefault();
      if (wizard) showStep(stepOf(firstBad), false);
      firstBad.focus();
      if (!wizard) firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
})();
