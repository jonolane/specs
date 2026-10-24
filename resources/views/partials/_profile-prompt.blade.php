{{-- Owner-only "finish your profile" card. All fields stage locally and persist together on ONE
     "Save" at the bottom (AJAX, no page load). Dismiss (✕) persists.
     Rendered only when $showPrompt (owner, no bio yet, not dismissed). --}}
<div class="sp-finish" id="sp-finish"
     data-token="{{ csrf_token() }}"
     data-check-url="{{ route('profile.username-check') }}"
     data-handle-url="{{ route('profile.handle') }}"
     data-bio-url="{{ route('profile.bio') }}"
     data-avatar-url="{{ route('profile.avatar') }}">
  <div class="sp-finish-head">
    <span>🍸</span>
    <h3>Finish your profile</h3>
    <form method="POST" action="{{ route('profile.dismiss-prompt') }}" class="js-dismiss-form" data-turbo="false" style="margin-left:auto;">
      @csrf
      <button type="submit" class="sp-finish-x" aria-label="Dismiss">✕</button>
    </form>
  </div>
  <p class="sp-finish-sub">Optional — helps friends recognize you when you share specs.</p>

  @unless ($user->avatar)
  {{-- Photo (staged; uploaded on Save). The circular preview is where cropping will live later. --}}
  <div class="sp-finish-task">
    <span class="sp-finish-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg></span>
    <div class="sp-finish-body">
      <div class="sp-finish-label">Add a photo</div>
      <div class="sp-finish-row" style="align-items:center; gap:12px;">
        <span class="sp-avatar" id="sp-favatar-preview" style="width:56px; height:56px; font-size:22px; flex:none;">
          {{ strtoupper(substr($user->name ?? '?', 0, 1)) }}
        </span>
        <label class="sp-btn sp-btn-outline sp-btn-sm" style="cursor:pointer;">
          <span id="sp-favatar-btntext">Choose photo</span>
          <input type="file" id="sp-favatar" accept="image/png,image/jpeg,image/webp" style="display:none;">
        </label>
      </div>
    </div>
  </div>
  @endunless

  {{-- Handle --}}
  <div class="sp-finish-task">
    <span class="sp-finish-ic">@</span>
    <div class="sp-finish-body">
      <div class="sp-finish-label">Pick a handle <span class="sp-finish-cur" id="sp-fhandle-cur">currently {{ '@'.$user->username }}</span></div>
      <div class="sp-finish-row">
        <span class="sp-finish-input"><span class="at">@</span><input type="text" id="sp-fhandle" value="{{ $user->username }}" autocomplete="off" maxlength="20" spellcheck="false"></span>
      </div>
      <span class="sp-finish-status" id="sp-fhandle-status"></span>
    </div>
  </div>

  {{-- Bio --}}
  <div class="sp-finish-task">
    <span class="sp-finish-ic">✎</span>
    <div class="sp-finish-body">
      <div class="sp-finish-label">Add a short bio</div>
      <div class="sp-finish-row">
        <textarea id="sp-fbio" rows="2" maxlength="160" placeholder="Share a little about yourself…">{{ $user->bio }}</textarea>
      </div>
    </div>
  </div>

  {{-- One Save for the whole card (status left, button right) --}}
  <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:16px;">
    <span class="sp-finish-status" id="sp-fsave-status"></span>
    <button type="button" class="sp-btn velvet sp-btn-sm" id="sp-fsave">Save</button>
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
    var avatarUrl = card.getAttribute('data-avatar-url');
    var ac = new AbortController();
    document.addEventListener('turbo:before-cache', function(){ ac.abort(); }, { once: true });

    function postJson(url, body){
      return fetch(url, {
        method: 'POST', credentials: 'same-origin', signal: ac.signal,
        headers: { 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN':token, 'Content-Type':'application/json' },
        body: JSON.stringify(body),
      }).then(function(r){ return r.json().then(function(j){ return { status:r.status, j:j }; }); });
    }

    /* ---- handle: live availability (actual save happens on the one Save button) ---- */
    var hInput = document.getElementById('sp-fhandle');
    var hStatus = document.getElementById('sp-fhandle-status');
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
    }

    /* ---- avatar: stage the file locally + show a circular preview; it uploads on Save ---- */
    var avInput = document.getElementById('sp-favatar');
    var avPreview = document.getElementById('sp-favatar-preview');
    var avBtnText = document.getElementById('sp-favatar-btntext');
    var stagedAvatar = null;
    if(avInput){
      avInput.addEventListener('change', function(){
        var f = (avInput.files && avInput.files[0]) || null;
        avInput.value = '';
        if(!f) return;
        window.openAvatarCropper(f, function(cropped){
          stagedAvatar = cropped;
          if(avPreview){
            var r = new FileReader();
            r.onload = function(e){ avPreview.innerHTML = '<img src="' + e.target.result + '" alt="" style="width:100%;height:100%;object-fit:cover;">'; };
            r.readAsDataURL(cropped);
          }
          if(avBtnText) avBtnText.textContent = 'Change photo';
        });
      });
    }

    /* ---- one Save: handle (if changed) + bio + avatar (if staged), then hide ---- */
    var bInput = document.getElementById('sp-fbio');
    var save = document.getElementById('sp-fsave');
    var sStatus = document.getElementById('sp-fsave-status');
    function sShow(msg, color){ if(sStatus){ sStatus.textContent = msg; sStatus.style.color = color; } }
    if(save){
      save.addEventListener('click', function(){
        save.disabled = true;
        sShow('Saving…', 'var(--sp-text-3)');

        var tasks = [];

        var hv = hInput ? hInput.value.trim().toLowerCase() : original;
        if(hInput && hv !== original){
          tasks.push(postJson(handleUrl, { username: hv }).then(function(res){
            if(res.status === 200 && res.j.ok){
              original = res.j.username;
              document.querySelectorAll('.js-handle-text').forEach(function(el){ el.textContent = '@' + res.j.username; });
            } else {
              throw (res.j.errors && res.j.errors.username && res.j.errors.username[0]) || 'Handle could not be saved';
            }
          }));
        }

        tasks.push(postJson(bioUrl, { bio: bInput ? bInput.value : '' }).then(function(res){
          if(!(res.status === 200 && res.j.ok)) throw 'Bio could not be saved';
        }));

        if(stagedAvatar){
          var fd = new FormData(); fd.append('avatar', stagedAvatar);
          tasks.push(fetch(avatarUrl, {
            method:'POST', credentials:'same-origin', signal: ac.signal,
            headers:{ 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN':token },
            body: fd,
          }).then(function(r){ return r.json().then(function(j){ return { status:r.status, j:j }; }); })
            .then(function(res){ if(!(res.status === 200 && res.j.ok)) throw (res.j.errors && res.j.errors.avatar && res.j.errors.avatar[0]) || 'Photo could not be uploaded'; }));
        }

        Promise.all(tasks).then(function(){
          sShow('✓ Saved', 'var(--sp-green)');
          setTimeout(function(){ card.style.display = 'none'; }, 700);
        }).catch(function(err){
          if(err && err.name === 'AbortError') return;
          save.disabled = false;
          sShow('✗ ' + (typeof err === 'string' ? err : 'Could not save'), 'var(--sp-velvet)');
        });
      });
    }
  });
})();
</script>
