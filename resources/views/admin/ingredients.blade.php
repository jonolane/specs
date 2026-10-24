<x-app-layout title="Ingredient review · Specs" seo-description="Admin review queue for custom ingredients.">
<div class="adm" id="adm"
     data-token="{{ csrf_token() }}"
     data-verify-url="{{ route('admin.ingredients.verify') }}"
     data-merge-url="{{ route('admin.ingredients.merge') }}"
     data-reject-url="{{ route('admin.ingredients.reject') }}">

  <div class="adm-head">
    <h1 class="sp-display">Ingredient review</h1>
    <span class="adm-tag">Admin</span>
  </div>
  <p class="adm-lede">Custom names people added that aren’t verified yet. Verifying one makes it a
    suggestion for everyone. Usage is your best signal — and a flagged look-alike is usually a typo to merge.</p>

  <div class="adm-tabs" role="tablist">
    <button class="adm-tab" data-tab="ingredient" aria-selected="true">
      Ingredients <span class="adm-n" data-count="ingredient">{{ $ingredients->count() }}</span>
    </button>
    <button class="adm-tab" data-tab="bottle" aria-selected="false">
      Bottles <span class="adm-n" data-count="bottle">{{ $bottles->count() }}</span>
    </button>
  </div>

  @foreach (['ingredient' => $ingredients, 'bottle' => $bottles] as $kind => $items)
    <div class="adm-list" data-list="{{ $kind }}" @if($kind !== 'ingredient') hidden @endif>
      @forelse ($items as $item)
        <div class="adm-card" data-card>
          <div class="adm-card-top">
            <span class="adm-name">{{ $item['name'] }}</span>
            <span class="adm-kind">{{ $item['kind'] }}</span>
          </div>
          <p class="adm-meta">
            Used in <b>{{ $item['specs'] }} {{ \Illuminate\Support\Str::plural('spec', $item['specs']) }}</b>
            · <b>{{ $item['people'] }} {{ \Illuminate\Support\Str::plural('person', $item['people']) }}</b>
            @if ($item['by']) · added by <b>&commat;{{ $item['by'] }}</b> @endif
          </p>
          @if (count($item['appears']))
            <p class="adm-appears">Appears in: <span>{{ implode(', ', $item['appears']) }}</span></p>
          @endif

          @if ($item['match'])
            <div class="adm-hint">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
              <span>Looks like <b>{{ $item['match'] }}</b> (verified) — likely a typo.</span>
              <button class="adm-btn adm-sm" data-act="mergeto" data-into="{{ $item['match'] }}">Merge into {{ $item['match'] }}</button>
            </div>
          @endif

          <div class="adm-actions"
               data-type="{{ $item['type'] }}" data-id="{{ $item['id'] }}"
               data-name="{{ $item['name'] }}" data-specs="{{ $item['specs'] }}">
            <button class="adm-btn adm-verify" data-act="verify">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg> Verify
            </button>
            <button class="adm-btn" data-act="merge">⤷ Merge into…</button>
            <button class="adm-btn adm-reject" data-act="reject">✕ Reject</button>
          </div>

          <div class="adm-mergebox" hidden>
            <label>Merge into which name?</label>
            <div class="adm-mergerow">
              <input type="text" list="adm-verified-{{ $kind }}" placeholder="Start typing a verified name…"
                     value="{{ $item['match'] ?? '' }}" autocomplete="off" spellcheck="false">
              <button class="adm-btn adm-sm" data-act="confirmmerge">Continue…</button>
              <button class="adm-btn adm-sm" data-act="cancelmerge">Cancel</button>
            </div>
          </div>
        </div>
      @empty
        <div class="adm-empty">Nothing pending here — all caught up. 🍸</div>
      @endforelse
    </div>
  @endforeach

  <datalist id="adm-verified-ingredient">
    @foreach ($verifiedIngredients as $name)<option value="{{ $name }}"></option>@endforeach
  </datalist>
  <datalist id="adm-verified-bottle">
    @foreach ($verifiedBottles as $name)<option value="{{ $name }}"></option>@endforeach
  </datalist>
</div>

{{-- Confirmation modal (reused for all three actions) --}}
<div class="adm-scrim" id="adm-scrim" aria-hidden="true">
  <div class="adm-modal" role="dialog" aria-modal="true" aria-labelledby="adm-confirm-title">
    <h3 id="adm-confirm-title" class="sp-display"></h3>
    <p id="adm-confirm-body"></p>
    <div class="adm-modal-actions">
      <button class="adm-btn" id="adm-confirm-cancel">Cancel</button>
      <button class="adm-btn adm-verify" id="adm-confirm-ok">Confirm</button>
    </div>
  </div>
</div>

<style>
  .adm{ max-width:720px; margin:0 auto; padding:2.2rem 1.25rem 4.5rem; }
  .adm-head{ display:flex; align-items:center; gap:.6rem; }
  .adm-head h1{ font-size:1.7rem; margin:0; }
  .adm-tag{ font-size:10px; letter-spacing:.14em; text-transform:uppercase; font-weight:800; color:var(--sp-brass);
    border:1px solid color-mix(in srgb,var(--sp-brass) 40%,var(--sp-border)); background:color-mix(in srgb,var(--sp-brass) 12%,transparent);
    border-radius:99px; padding:3px 9px; }
  .adm-lede{ color:var(--sp-text-2); font-size:.9rem; margin:.5rem 0 1.4rem; max-width:60ch; }

  .adm-tabs{ display:flex; gap:.5rem; margin-bottom:1.2rem; }
  .adm-tab{ border:1px solid var(--sp-border); background:var(--sp-surface); color:var(--sp-text-2); font:inherit;
    font-weight:600; font-size:.9rem; padding:.55rem 1rem; border-radius:99px; cursor:pointer; display:flex; align-items:center; gap:.5rem; }
  .adm-tab[aria-selected="true"]{ background:var(--sp-text); color:var(--sp-bg); border-color:var(--sp-text); }
  .adm-n{ font-size:12px; background:color-mix(in srgb,var(--sp-velvet) 20%,transparent); color:var(--sp-velvet);
    border-radius:99px; padding:1px 8px; font-weight:700; }
  .adm-tab[aria-selected="true"] .adm-n{ background:color-mix(in srgb,var(--sp-bg) 25%,transparent); color:var(--sp-bg); }

  .adm-card{ background:var(--sp-surface); border:1px solid var(--sp-border); border-radius:var(--sp-radius);
    box-shadow:var(--sp-shadow); padding:1.1rem 1.1rem 1rem; margin-bottom:1rem; transition:opacity .25s ease; }
  .adm-card.resolved{ opacity:.5; pointer-events:none; }
  .adm-card-top{ display:flex; align-items:baseline; gap:.6rem; flex-wrap:wrap; }
  .adm-name{ font-family:var(--sp-font-display); font-weight:600; font-size:1.35rem; }
  .adm-kind{ font-size:10px; letter-spacing:.09em; text-transform:uppercase; font-weight:700; color:var(--sp-green);
    border:1px solid color-mix(in srgb,var(--sp-green) 40%,var(--sp-border)); border-radius:99px; padding:2px 8px; }
  .adm-meta{ color:var(--sp-text-3); font-size:.82rem; margin:.45rem 0 0; }
  .adm-meta b{ color:var(--sp-text-2); font-weight:600; }
  .adm-appears{ color:var(--sp-text-3); font-size:.8rem; margin:.3rem 0 0; }
  .adm-appears span{ color:var(--sp-text-2); }

  .adm-hint{ display:flex; align-items:center; gap:.55rem; margin:.8rem 0 0; padding:.6rem .75rem;
    border-radius:var(--sp-radius-sm); font-size:.82rem; line-height:1.4;
    background:color-mix(in srgb,var(--sp-brass) 12%,transparent); border:1px solid color-mix(in srgb,var(--sp-brass) 38%,var(--sp-border)); color:var(--sp-text-2); }
  .adm-hint svg{ flex:none; color:var(--sp-brass); }
  .adm-hint b{ color:var(--sp-text); }
  .adm-hint button{ margin-left:auto; white-space:nowrap; }

  .adm-actions{ display:flex; gap:.55rem; margin-top:.9rem; flex-wrap:wrap; }
  .adm-btn{ font:inherit; font-size:.84rem; font-weight:600; padding:.55rem .9rem; border-radius:var(--sp-radius-sm);
    border:1px solid var(--sp-border); background:transparent; color:var(--sp-text-2); cursor:pointer; display:inline-flex; align-items:center; gap:.4rem; }
  .adm-btn:hover{ border-color:var(--sp-border-hi); color:var(--sp-text); }
  .adm-btn:disabled{ opacity:.5; cursor:default; }
  .adm-btn.adm-verify{ background:var(--sp-green); border-color:var(--sp-green); color:#fff; }
  .adm-btn.adm-verify:hover{ filter:brightness(1.06); color:#fff; }
  .adm-btn.adm-reject{ color:var(--sp-velvet); border-color:color-mix(in srgb,var(--sp-velvet) 35%,var(--sp-border)); }
  .adm-btn.adm-reject:hover{ background:color-mix(in srgb,var(--sp-velvet) 10%,transparent); }
  .adm-btn.adm-danger{ background:var(--sp-velvet); border-color:var(--sp-velvet); color:#fff; }
  .adm-btn.adm-danger:hover{ filter:brightness(1.07); color:#fff; }
  .adm-btn.adm-sm{ padding:.4rem .7rem; font-size:.8rem; }

  .adm-mergebox{ margin-top:.8rem; padding:.75rem; border:1px dashed var(--sp-border-hi); border-radius:var(--sp-radius-sm); background:var(--sp-surface-2, var(--sp-bg)); }
  .adm-mergebox label{ font-size:11px; letter-spacing:.07em; text-transform:uppercase; color:var(--sp-text-3); font-weight:700; }
  .adm-mergerow{ display:flex; gap:.5rem; margin-top:.5rem; flex-wrap:wrap; }
  .adm-mergerow input{ flex:1; min-width:140px; background:var(--sp-surface); border:1px solid var(--sp-border);
    border-radius:var(--sp-radius-sm); color:var(--sp-text); padding:.55rem .7rem; font:inherit; font-size:.9rem; }

  .adm-outcome{ margin-top:.8rem; font-size:.88rem; font-weight:600; }
  .adm-outcome.ok{ color:var(--sp-green); }
  .adm-outcome.gone{ color:var(--sp-text-3); }
  .adm-empty{ text-align:center; color:var(--sp-text-3); padding:2.5rem 0; font-size:.9rem; }

  .adm-scrim{ position:fixed; inset:0; background:rgba(0,0,0,.55); display:none; align-items:center; justify-content:center; padding:1.25rem; z-index:60; }
  .adm-scrim.open{ display:flex; }
  .adm-modal{ background:var(--sp-surface); border:1px solid var(--sp-border); border-radius:var(--sp-radius);
    box-shadow:var(--sp-shadow); width:100%; max-width:420px; padding:1.4rem; }
  .adm-modal h3{ font-size:1.25rem; margin:0 0 .6rem; }
  .adm-modal p{ color:var(--sp-text-2); font-size:.9rem; line-height:1.55; margin:0 0 1.25rem; }
  .adm-modal p b{ color:var(--sp-text); }
  .adm-modal-actions{ display:flex; justify-content:flex-end; gap:.6rem; }
</style>

<script>
(function(){
  if (window.__admReviewBound) return;   // register once; re-inits per Turbo visit
  window.__admReviewBound = true;

  var VERIFIED = @json(['ingredient' => $verifiedIngredients, 'bottle' => $verifiedBottles]);
  function keyFor(s){ return s.trim().replace(/\s+/g,' ').toLowerCase(); }
  function isVerified(kind, name){
    var k = keyFor(name);
    return (VERIFIED[kind] || []).some(function(v){ return keyFor(v) === k; });
  }
  function esc(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  document.addEventListener('turbo:load', function(){
    var root = document.getElementById('adm');
    if (!root) return;

    var token = root.getAttribute('data-token');
    var urls = {
      verify: root.getAttribute('data-verify-url'),
      merge: root.getAttribute('data-merge-url'),
      reject: root.getAttribute('data-reject-url'),
    };
    var ac = new AbortController();
    document.addEventListener('turbo:before-cache', function(){ ac.abort(); closeModal(); }, { once: true });

    /* ---- tabs ---- */
    root.querySelectorAll('.adm-tab').forEach(function(tab){
      tab.addEventListener('click', function(){
        var kind = tab.getAttribute('data-tab');
        root.querySelectorAll('.adm-tab').forEach(function(t){ t.setAttribute('aria-selected', String(t === tab)); });
        root.querySelectorAll('[data-list]').forEach(function(l){ l.hidden = (l.getAttribute('data-list') !== kind); });
      });
    });

    /* ---- confirm modal ---- */
    var scrim = document.getElementById('adm-scrim');
    var mTitle = document.getElementById('adm-confirm-title');
    var mBody = document.getElementById('adm-confirm-body');
    var mOk = document.getElementById('adm-confirm-ok');
    var mCancel = document.getElementById('adm-confirm-cancel');
    var pending = null;

    window.__admCloseModal = closeModal;
    function closeModal(){ scrim.classList.remove('open'); scrim.setAttribute('aria-hidden','true'); pending = null; }
    function openModal(opts){
      mTitle.textContent = opts.title;
      mBody.innerHTML = opts.body;
      mOk.textContent = opts.okLabel;
      mOk.className = 'adm-btn ' + (opts.okClass || 'adm-verify');
      pending = opts.onOk;
      scrim.classList.add('open'); scrim.setAttribute('aria-hidden','false');
    }
    mCancel.addEventListener('click', closeModal);
    scrim.addEventListener('click', function(e){ if (e.target === scrim) closeModal(); });
    mOk.addEventListener('click', function(){ var fn = pending; if (fn) fn(); });

    function post(url, data){
      return fetch(url, {
        method: 'POST', credentials: 'same-origin', signal: ac.signal,
        headers: { 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN':token, 'Content-Type':'application/json' },
        body: JSON.stringify(data),
      }).then(function(r){ return r.json().then(function(j){ return { status:r.status, j:j }; }); });
    }

    function resolveCard(card, text, cls){
      card.classList.add('resolved');
      ['.adm-actions', '.adm-mergebox', '.adm-hint'].forEach(function(sel){
        var el = card.querySelector(sel); if (el) el.remove();
      });
      var o = document.createElement('div'); o.className = 'adm-outcome ' + cls; o.textContent = text;
      card.appendChild(o);
      var list = card.closest('[data-list]');
      var badge = list ? root.querySelector('[data-count="' + list.getAttribute('data-list') + '"]') : null;
      if (badge) badge.textContent = Math.max(0, (parseInt(badge.textContent, 10) || 0) - 1);
    }

    function specPhrase(n){ return '<b>' + n + (n === 1 ? ' spec' : ' specs') + '</b>'; }

    /* ---- per-card actions ---- */
    root.querySelectorAll('[data-card]').forEach(function(card){
      var meta = card.querySelector('.adm-actions');
      var type = meta.getAttribute('data-type');
      var id = parseInt(meta.getAttribute('data-id'), 10);
      var name = meta.getAttribute('data-name');
      var specs = parseInt(meta.getAttribute('data-specs'), 10) || 0;
      var kind = card.closest('[data-list]').getAttribute('data-list');
      var mergebox = card.querySelector('.adm-mergebox');

      function fail(btn){ return function(res){
        if (btn) btn.disabled = false;
        closeModal();
        var msg = (res && res.j && res.j.error) || 'Something went wrong — try again.';
        var o = document.createElement('div'); o.className = 'adm-outcome gone'; o.textContent = '⚠ ' + msg;
        card.appendChild(o); setTimeout(function(){ o.remove(); }, 4000);
      }; }

      function doVerify(){
        openModal({
          title: 'Verify “' + name + '”?',
          body: '<b>' + esc(name) + '</b> will start appearing as a suggestion for everyone on the New Spec form.',
          okLabel: 'Verify', okClass: 'adm-verify',
          onOk: function(){
            mOk.disabled = true;
            post(urls.verify, { type: type, id: id }).then(function(res){
              mOk.disabled = false;
              if (res.status === 200 && res.j.ok) { closeModal(); resolveCard(card, '✓ Verified — now suggested to everyone.', 'ok'); }
              else fail()(res);
            }).catch(function(e){ if (e.name !== 'AbortError') fail()(null); });
          },
        });
      }

      function doReject(){
        openModal({
          title: 'Reject “' + name + '”?',
          body: 'It will be removed from the vocabulary so it’s never suggested. '
              + (specs > 0 ? specPhrase(specs) + ' currently use it — their text is kept, just unlinked. ' : '')
              + '<b>Nothing in anyone’s recipe is deleted.</b>',
          okLabel: 'Reject', okClass: 'adm-danger',
          onOk: function(){
            mOk.disabled = true;
            post(urls.reject, { type: type, id: id }).then(function(res){
              mOk.disabled = false;
              if (res.status === 200 && res.j.ok) { closeModal(); resolveCard(card, '✕ Rejected — removed from the vocabulary.', 'gone'); }
              else fail()(res);
            }).catch(function(e){ if (e.name !== 'AbortError') fail()(null); });
          },
        });
      }

      function doMerge(into){
        into = (into || '').trim();
        if (!into) return;
        var exists = isVerified(kind, into);
        var body = exists
          ? specPhrase(specs) + ' using <b>' + esc(name) + '</b> will be repointed to <b>' + esc(into) + '</b>, and <b>' + esc(name) + '</b> will be deleted.'
          : '<b>' + esc(into) + '</b> isn’t a verified name yet. It will be created as verified, then '
            + specPhrase(specs) + ' using <b>' + esc(name) + '</b> will be repointed to it and <b>' + esc(name) + '</b> deleted.';
        openModal({
          title: 'Merge “' + name + '” into “' + into + '”?',
          body: body,
          okLabel: exists ? 'Merge' : 'Create & merge', okClass: 'adm-verify',
          onOk: function(){
            mOk.disabled = true;
            post(urls.merge, { type: type, id: id, into: into }).then(function(res){
              mOk.disabled = false;
              if (res.status === 200 && res.j.ok) { closeModal(); resolveCard(card, '→ Merged into ' + res.j.target + ' · ' + res.j.repointed + ' spec(s) repointed.', 'ok'); }
              else fail()(res);
            }).catch(function(e){ if (e.name !== 'AbortError') fail()(null); });
          },
        });
      }

      card.addEventListener('click', function(e){
        var btn = e.target.closest('[data-act]'); if (!btn) return;
        var act = btn.getAttribute('data-act');
        if (act === 'verify') doVerify();
        else if (act === 'reject') doReject();
        else if (act === 'merge') { mergebox.hidden = false; var i = mergebox.querySelector('input'); if (i) i.focus(); }
        else if (act === 'cancelmerge') { mergebox.hidden = true; }
        else if (act === 'mergeto') doMerge(btn.getAttribute('data-into'));
        else if (act === 'confirmmerge') doMerge(mergebox.querySelector('input').value);
      });
    });
  });
})();
</script>
</x-app-layout>
