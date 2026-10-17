{{-- Owner-only "finish your profile" card. Edits handle + bio INLINE (AJAX, no page load);
     only the header "Edit profile" button goes to the full settings page. Dismiss (✕) persists.
     Rendered only when $showPrompt (owner, no bio yet, not dismissed). --}}
<div class="sp-finish" id="sp-finish"
     data-token="{{ csrf_token() }}"
     data-check-url="{{ route('profile.username-check') }}"
     data-handle-url="{{ route('profile.handle') }}"
     data-bio-url="{{ route('profile.bio') }}">
  <div class="sp-finish-head">
    <span>🍸</span>
    <h3>Finish your profile</h3>
    <form method="POST" action="{{ route('profile.dismiss-prompt') }}" class="js-dismiss-form" data-turbo="false" style="margin-left:auto;">
      @csrf
      <button type="submit" class="sp-finish-x" aria-label="Dismiss">✕</button>
    </form>
  </div>
  <p class="sp-finish-sub">Optional — helps friends recognize you when you share specs.</p>

  {{-- Handle (inline) --}}
  <div class="sp-finish-task">
    <span class="sp-finish-ic">@</span>
    <div class="sp-finish-body">
      <div class="sp-finish-label">Pick a handle <span class="sp-finish-cur" id="sp-fhandle-cur">currently {{ '@'.$user->username }}</span></div>
      <div class="sp-finish-row">
        <span class="sp-finish-input"><span class="at">@</span><input type="text" id="sp-fhandle" value="{{ $user->username }}" autocomplete="off" maxlength="20" spellcheck="false"></span>
        <button type="button" class="sp-btn velvet sp-btn-sm" id="sp-fhandle-save">Save</button>
      </div>
      <span class="sp-finish-status" id="sp-fhandle-status"></span>
    </div>
  </div>

  {{-- Bio (inline) --}}
  <div class="sp-finish-task">
    <span class="sp-finish-ic">✎</span>
    <div class="sp-finish-body">
      <div class="sp-finish-label">Add a short bio</div>
      <div class="sp-finish-row">
        <textarea id="sp-fbio" rows="2" maxlength="160" placeholder="Share a little about yourself…"></textarea>
        <button type="button" class="sp-btn velvet sp-btn-sm" id="sp-fbio-save">Save</button>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  if (window.__spFinishBound) return;   // register once; re-inits per Turbo visit
  window.__spFinishBound = true;
  document.addEventListener('turbo:load', function(){
    var card = document.getElementById('sp-finish');
    if(!card) return;
    var token = card.getAttribute('data-token');
    var checkUrl = card.getAttribute('data-check-url');
    var handleUrl = card.getAttribute('data-handle-url');
    var bioUrl = card.getAttribute('data-bio-url');
    var ac = new AbortController();
    document.addEventListener('turbo:before-cache', function(){ ac.abort(); }, { once: true });

    function post(url, body){
      return fetch(url, {
        method: 'POST', credentials: 'same-origin', signal: ac.signal,
        headers: { 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN':token, 'Content-Type':'application/json' },
        body: JSON.stringify(body),
      }).then(function(r){ return r.json().then(function(j){ return { status:r.status, j:j }; }); });
    }

    /* ---- handle: live availability + inline save ---- */
    var hInput = document.getElementById('sp-fhandle');
    var hStatus = document.getElementById('sp-fhandle-status');
    var hSave = document.getElementById('sp-fhandle-save');
    var original = (hInput && hInput.value || '').toLowerCase();
    var t = null;
    function hShow(msg, good){ hStatus.textContent = msg; hStatus.style.color = good ? 'var(--sp-green)' : 'var(--sp-velvet)'; }
    if(hInput){
      hInput.addEventListener('input', function(){
        clearTimeout(t);
        var v = hInput.value.trim().toLowerCase();
        if(v === original){ hStatus.textContent = ''; return; }
        if(!/^[a-z0-9_]{3,20}$/.test(v)){ hShow('3–20: a–z, 0–9, _', false); return; }
        t = setTimeout(function(){
          fetch(checkUrl + '?username=' + encodeURIComponent(v), { headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', signal: ac.signal })
            .then(function(r){ return r.json(); })
            .then(function(d){ if(hInput.value.trim().toLowerCase() !== v) return; hShow(d.available ? '✓ available' : '✗ taken', d.available); })
            .catch(function(e){ if(e && e.name === 'AbortError') return; });
        }, 250);
      });
      hSave.addEventListener('click', function(){
        var v = hInput.value.trim().toLowerCase();
        if(v === original) return;
        hSave.disabled = true;
        post(handleUrl, { username: v }).then(function(res){
          hSave.disabled = false;
          if(res.status === 200 && res.j.ok){
            original = res.j.username;
            hShow('✓ saved', true);
            document.querySelectorAll('.js-handle-text').forEach(function(el){ el.textContent = '@' + res.j.username; });
            var cur = document.getElementById('sp-fhandle-cur'); if(cur) cur.textContent = 'currently @' + res.j.username;
          } else {
            var msg = (res.j.errors && res.j.errors.username && res.j.errors.username[0]) || 'Could not save';
            hShow('✗ ' + msg, false);
          }
        }).catch(function(e){ if(e && e.name === 'AbortError') return; hSave.disabled = false; hShow('✗ error', false); });
      });
    }

    /* ---- bio: inline save (saving a bio completes the card → hide it) ---- */
    var bInput = document.getElementById('sp-fbio');
    var bSave = document.getElementById('sp-fbio-save');
    if(bSave){
      bSave.addEventListener('click', function(){
        bSave.disabled = true;
        post(bioUrl, { bio: bInput.value }).then(function(res){
          bSave.disabled = false;
          if(res.status === 200 && res.j.ok){
            // reflect the new bio on the page if it wasn't there
            if(res.j.bio){
              var bioEl = document.getElementById('sp-pbio');
              if(!bioEl){
                var handle = document.querySelector('.sp-phandle');
                if(handle){ bioEl = document.createElement('p'); bioEl.className = 'sp-pbio'; bioEl.id = 'sp-pbio'; handle.insertAdjacentElement('afterend', bioEl); }
              }
              if(bioEl) bioEl.textContent = res.j.bio;
            }
            card.style.display = 'none';   // bio set → the prompt's job is done
          }
        }).catch(function(e){ if(e && e.name === 'AbortError') return; bSave.disabled = false; });
      });
    }
  });
})();
</script>
