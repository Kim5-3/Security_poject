/*
 * listings.js - small helpers for the listing pages. Nothing here is a
 * security check: the server validates every photo, every field and every
 * permission again. Page data is only inserted with textContent / attributes.
 */
(function () {
  'use strict';

  // Gallery: clicking a thumbnail shows it as the main photo.
  var main = document.getElementById('gallery-main');
  document.querySelectorAll('[data-gallery]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (!main) return;
      ev.preventDefault();
      main.src = '/photo?id=' + encodeURIComponent(a.getAttribute('data-gallery'));
      main.alt = a.getAttribute('data-alt') || '';
      document.querySelectorAll('[data-gallery]').forEach(function (b) { b.classList.toggle('is-active', b === a); });
    });
  });

  // Photo picker: list chosen files and warn early about size / count.
  var form = document.querySelector('form[data-max-photos]');
  var input = document.getElementById('photos');
  if (form && input) {
    var picked = document.getElementById('photo-picked');
    var err = document.getElementById('photo-client-error');
    var maxPhotos = parseInt(form.getAttribute('data-max-photos'), 10);
    var maxBytes = parseInt(form.getAttribute('data-max-bytes'), 10);
    var check = function () {
      var files = Array.prototype.slice.call(input.files || []);
      var kept = form.querySelectorAll('input[name="remove_photos[]"]').length - form.querySelectorAll('input[name="remove_photos[]"]:checked').length;
      var msg = '';
      files.forEach(function (f) {
        if (!msg && f.size > maxBytes) msg = 'Photo "' + f.name + '" is larger than ' + Math.round(maxBytes / 1048576) + ' MB.';
        if (!msg && !/^image\/(jpeg|png|webp)$/.test(f.type)) msg = 'Photo "' + f.name + '" is not a JPG, PNG or WebP image.';
      });
      if (!msg && kept + files.length > maxPhotos) msg = 'A boarding house can have at most ' + maxPhotos + ' photos.';
      picked.textContent = files.length ? files.length + ' photo' + (files.length === 1 ? '' : 's') + ' chosen: ' + files.map(function (f) { return f.name; }).join(', ') : 'No new photos chosen';
      err.textContent = msg;
      err.hidden = !msg;
      return !msg;
    };
    input.addEventListener('change', check);
    form.addEventListener('change', function (ev) { if (ev.target.name === 'remove_photos[]') check(); });
    form.addEventListener('submit', function (ev) { if (!check()) { ev.preventDefault(); input.focus(); } });
  }

  // Delete: ask first.
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
})();
