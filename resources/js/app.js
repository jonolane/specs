import './bootstrap';

// Hotwire Turbo — SPA-style navigation: same-origin link clicks / form submits are
// fetched in the background and the <body> is swapped atomically (with Turbo's own
// progress bar). Importing the package auto-starts Turbo Drive.
import '@hotwired/turbo';
// Keeps Alpine components working across Turbo visits (re-inits on turbo:load,
// cleans cached snapshots on turbo:before-cache). Must load before Alpine.start().
import 'alpine-turbo-drive-adapter';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

/* ------------------------------------------------------------------ *
 * Global handlers — bound ONCE here (app.js lives in <head>, which
 * persists under Turbo), via event delegation so they keep working
 * across visits without stacking duplicate listeners.
 * ------------------------------------------------------------------ */

/* Save / un-save without navigating. Updates the button + heart in place so the
   feed doesn't jump to the top. Falls back to a normal submit on error. */
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form.matches || !form.matches('form.js-save-form')) return;
  e.preventDefault();
  var btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  fetch(form.action, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: new FormData(form),
    credentials: 'same-origin',
  })
    .then(function (r) { if (!r.ok) throw new Error('bad status'); return r.json(); })
    .then(function (data) {
      if (btn) { btn.disabled = false; btn.classList.toggle('is-saved', !!data.saved); }
      var card = form.closest('.sp-card');
      if (card) {
        var heart = card.querySelector('.sp-stats span');
        if (heart) heart.innerHTML = '&hearts; ' + data.saves_count;
      }
    })
    .catch(function () { if (btn) btn.disabled = false; form.submit(); });
});

/* Follow / unfollow without navigating — toggles the button + updates follower counts in
   place. Falls back to a normal submit on error. (Same pattern as the save button.) */
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form.matches || !form.matches('form.js-follow-form')) return;
  e.preventDefault();
  var btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  fetch(form.action, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: new FormData(form),
    credentials: 'same-origin',
  })
    .then(function (r) { if (!r.ok) throw new Error('bad status'); return r.json(); })
    .then(function (data) {
      if (btn) {
        btn.disabled = false;
        var f = !!data.following;
        btn.classList.toggle('is-following', f);
        btn.classList.toggle('sp-btn-outline', f);
        btn.classList.toggle('velvet', !f);
      }
      document.querySelectorAll('.js-followers-count').forEach(function (el) {
        el.textContent = data.followers_count;
      });
    })
    .catch(function () { if (btn) btn.disabled = false; form.submit(); });
});

/* "Send a spec" buttons → open the global send modal (Alpine) with this spec's id/title. */
document.addEventListener('click', function (e) {
  var btn = e.target.closest ? e.target.closest('.js-send-spec') : null;
  if (!btn) return;
  window.dispatchEvent(new CustomEvent('send-spec', {
    detail: { id: btn.getAttribute('data-spec-id'), title: btn.getAttribute('data-spec-title') },
  }));
});

/* Dismiss the owner-only "finish your profile" card — hides it + persists the choice. */
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form.matches || !form.matches('form.js-dismiss-form')) return;
  e.preventDefault();
  var card = document.getElementById('sp-finish');
  if (card) card.style.display = 'none';
  fetch(form.action, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: new FormData(form),
    credentials: 'same-origin',
  }).catch(function () {});
});

/* Theme toggle — shared by the nav icon (desktop/tablet) and the dropdown item
   (phones). Delegated click so it survives Turbo swaps; icons re-synced per visit. */
(function () {
  var SUN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
  var MOON = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
  function effective() {
    var c = document.documentElement.getAttribute('data-theme');
    return c ? c : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }
  function updateUI() {
    var dark = effective() === 'dark';
    document.querySelectorAll('.js-theme-ico').forEach(function (e) { e.innerHTML = dark ? SUN : MOON; });
    document.querySelectorAll('.js-theme-label').forEach(function (e) { e.textContent = dark ? 'Light mode' : 'Dark mode'; });
  }
  function toggle() {
    var next = effective() === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('sp-theme', next); } catch (e) {}
    updateUI();
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('.js-theme-toggle') : null;
    if (btn) toggle();
  });
  document.addEventListener('turbo:load', updateUI);     // re-sync icons on the freshly-swapped body
  document.addEventListener('DOMContentLoaded', updateUI);
  updateUI();
})();

/* Dismiss the app/beta banner. */
document.addEventListener('click', function (e) {
  var x = e.target.closest ? e.target.closest('#sp-appbar-x') : null;
  if (!x) return;
  var bar = document.getElementById('sp-appbar');
  if (bar) bar.style.display = 'none';
});
