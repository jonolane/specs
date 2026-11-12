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

/* ---------------------------------------------------------------------------
   Avatar cropper — window.openAvatarCropper(file, onApply).
   Circular viewport: drag to pan, slider to zoom; exports a square JPEG File.
   Everything (refs, state, listeners) is per-open and torn down on close, so
   it's safe across Turbo navigations. Degrades to the raw file if the modal
   markup isn't present.
--------------------------------------------------------------------------- */
(function () {
  var VIEW = 240, OUT = 512, MAXZOOM = 4;

  window.openAvatarCropper = function (file, onApply) {
    var modal = document.getElementById('avatar-cropper');
    var stage = document.getElementById('cropper-stage');
    var imgEl = document.getElementById('cropper-img');
    var zoom = document.getElementById('cropper-zoom');
    var applyBtn = document.getElementById('cropper-apply');
    var cancelBtn = document.getElementById('cropper-cancel');
    if (!modal || !stage || !imgEl || !zoom || !applyBtn || !cancelBtn) { onApply(file); return; }

    var ac = new AbortController();
    var opt = { signal: ac.signal };
    var nat = { w: 0, h: 0 }, minS = 1, s = 1, tx = 0, ty = 0;

    function clamp() {
      var w = nat.w * s, h = nat.h * s;
      tx = Math.min(0, Math.max(VIEW - w, tx));
      ty = Math.min(0, Math.max(VIEW - h, ty));
    }
    function render() { imgEl.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + s + ')'; }
    function setZoom(v) {
      var cx = VIEW / 2, cy = VIEW / 2, ix = (cx - tx) / s, iy = (cy - ty) / s;
      s = minS * (1 + v * (MAXZOOM - 1));
      tx = cx - ix * s; ty = cy - iy * s;
      clamp(); render();
    }

    var url = URL.createObjectURL(file);
    function close() {
      ac.abort();
      modal.classList.remove('open');
      document.documentElement.classList.remove('sp-scroll-lock');
      document.body.classList.remove('sp-scroll-lock');
      URL.revokeObjectURL(url);
      imgEl.removeAttribute('src');
      imgEl.onload = null;
    }
    function apply() {
      var c = document.createElement('canvas'); c.width = OUT; c.height = OUT;
      c.getContext('2d').drawImage(imgEl, -tx / s, -ty / s, VIEW / s, VIEW / s, 0, 0, OUT, OUT);
      c.toBlob(function (blob) {
        var cropped = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
        close();
        onApply(cropped);
      }, 'image/jpeg', 0.9);
    }

    imgEl.onload = function () {
      nat.w = imgEl.naturalWidth; nat.h = imgEl.naturalHeight;
      imgEl.style.width = nat.w + 'px'; imgEl.style.height = nat.h + 'px';
      minS = VIEW / Math.min(nat.w, nat.h);
      s = minS; zoom.value = 0;
      tx = (VIEW - nat.w * s) / 2; ty = (VIEW - nat.h * s) / 2;
      clamp(); render();
      document.documentElement.classList.add('sp-scroll-lock');
      document.body.classList.add('sp-scroll-lock');
      modal.classList.add('open');
    };
    imgEl.src = url;

    applyBtn.addEventListener('click', apply, opt);
    cancelBtn.addEventListener('click', close, opt);
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) close(); }, opt);
    zoom.addEventListener('input', function () { setZoom(parseFloat(zoom.value)); }, opt);

    var dragging = false, lx = 0, ly = 0;
    function P(e) { var t = e.touches ? e.touches[0] : e; return { x: t.clientX, y: t.clientY }; }
    function start(e) { dragging = true; var p = P(e); lx = p.x; ly = p.y; }
    function move(e) { if (!dragging) return; var p = P(e); tx += p.x - lx; ty += p.y - ly; lx = p.x; ly = p.y; clamp(); render(); e.preventDefault(); }
    function endDrag() { dragging = false; }
    stage.addEventListener('mousedown', start, opt);
    stage.addEventListener('touchstart', start, { signal: ac.signal, passive: false });
    window.addEventListener('mousemove', move, opt);
    window.addEventListener('touchmove', move, { signal: ac.signal, passive: false });
    window.addEventListener('mouseup', endDrag, opt);
    window.addEventListener('touchend', endDrag, opt);
  };
})();

/* Full-navigation form submits (data-turbo="false") don't get Turbo's progress bar — show a matching
   top bar for feedback (e.g. profile save with a photo upload). It rides until the page navigates;
   a full page load clears it. Registered after the AJAX submit handlers so defaultPrevented wins. */
(function () {
  function showLoadBar() {
    var old = document.querySelector('.sp-loadbar'); if (old) old.remove();
    var bar = document.createElement('div'); bar.className = 'sp-loadbar';
    document.body.appendChild(bar);
  }
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;                          // AJAX forms (save/follow/dismiss) handled in place
    var form = e.target;
    if (!form || !form.getAttribute) return;
    if (form.getAttribute('data-turbo') !== 'false') return; // Turbo forms get Turbo's own bar
    showLoadBar();
  });
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { var b = document.querySelector('.sp-loadbar'); if (b) b.remove(); } // bfcache restore
  });
})();

/* Image load state — fade spec photos in once loaded (shimmer skeleton shows until then; see app.css).
   Turbo-safe: re-scans on every visit, binds each <img> once, and marks already-cached images instantly. */
(function () {
  // Exposed as window.spMarkImages so dynamically-appended cards (infinite scroll, chip filter) can
  // mark their images too — otherwise those images stay at opacity:0 (endless shimmer) forever.
  function markImages(root) {
    (root || document).querySelectorAll('.sp-thumb img, .sp-card-img img, .sp-spec-hero img').forEach(function (img) {
      if (img.dataset.spLoadBound) return;
      img.dataset.spLoadBound = '1';
      if (img.complete && img.naturalWidth > 0) {
        img.classList.add('is-loaded');
      } else {
        img.addEventListener('load', function () { img.classList.add('is-loaded'); }, { once: true });
        img.addEventListener('error', function () { img.classList.add('is-loaded'); }, { once: true });
      }
    });
  }
  window.spMarkImages = markImages;
  document.addEventListener('turbo:load', function () { markImages(); });
  document.addEventListener('DOMContentLoaded', function () { markImages(); });
})();

/* My Shelf photo — inline "Add photo" shortcut for photo-less specs (replace/remove live on Edit). */
(function () {
  var CAM = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L19 6h0a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="12.5" r="3.2"/></svg>';
  var FILE = '<input type="file" accept="image/jpeg,image/png,image/webp" hidden>';

  function csrf() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
  function toast(message, type) { window.dispatchEvent(new CustomEvent('toast', { detail: { message: message, type: type || 'success', key: (type || 's') + '-' + Date.now() } })); }
  function addLabel(wrap) {
    wrap.style.pointerEvents = '';
    wrap.innerHTML = '<label class="sp-shelf-addphoto" title="Add a photo">' + CAM + '<span>Add photo</span>' + FILE + '</label>';
  }
  // Pull a human message out of an error response (specific validation detail if present, else '').
  function errMsg(r) {
    return r.json().catch(function () { return {}; }).then(function (j) {
      var m = (j && j.errors && j.errors.image && j.errors.image[0]) || (j && j.message) || '';
      return (m && m !== 'Server Error' && m !== 'The given data was invalid.') ? m : '';
    });
  }

  // Add — a file chosen inside a shelf photo wrapper.
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input || !input.matches || !input.matches('.js-shelf-photo input[type=file]')) return;
    var wrap = input.closest('.js-shelf-photo');
    var file = input.files && input.files[0];
    if (!wrap || !file) return;
    var textEl = input.closest('.sp-shelf-addphoto') && input.closest('.sp-shelf-addphoto').querySelector('span');
    if (textEl) textEl.textContent = 'Uploading…';
    wrap.style.pointerEvents = 'none';

    var fd = new FormData(); fd.append('image', file);
    fetch(wrap.getAttribute('data-upload'), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: fd,
    }).then(function (r) { if (r.ok) return r.json(); return errMsg(r).then(function (m) { throw new Error(m); }); })
      .then(function () { wrap.style.pointerEvents = ''; wrap.innerHTML = '<span class="sp-shelf-added">✓ Added</span>'; toast('Photo added'); })
      .catch(function (err) { addLabel(wrap); toast((err && err.message) ? err.message : 'Couldn’t upload — please try again.', 'error'); });
  });
})();
