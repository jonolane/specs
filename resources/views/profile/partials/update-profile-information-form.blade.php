<section class="sp-panelbox">
    <h2 class="sp-ph2">{{ __('Profile information') }}</h2>
    <p class="sp-hint">{{ __("Update your account's name and email address.") }}</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}" data-turbo="false">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-turbo="false">
        @csrf
        @method('patch')

        {{-- Avatar — preview updates on pick, but nothing is saved until "Save" below. --}}
        <div style="display:flex; align-items:center; gap:16px; margin:2px 0 20px;">
            <span class="sp-avatar" id="avatar-preview" style="width:72px; height:72px; font-size:30px;">
                @if ($user->avatar)
                    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" />
                @else
                    {{ strtoupper(substr($user->name ?? '?', 0, 1)) }}
                @endif
            </span>
            <div style="display:flex; flex-direction:column; gap:7px;">
                <label class="sp-btn sp-btn-outline sp-btn-sm" style="cursor:pointer; align-self:flex-start;">
                    {{ $user->avatar ? __('Change photo') : __('Upload photo') }}
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" style="display:none;" id="avatar-input">
                </label>
            </div>
        </div>
        <x-input-error :messages="$errors->get('avatar')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="name">
            <span>{{ __('Name') }}</span>
            <input id="name" class="sp-input" type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" />
        </label>
        <x-input-error :messages="$errors->get('name')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="username">
            <span>{{ __('Username') }}</span>
            <input id="username" class="sp-input" type="text" name="username" value="{{ old('username', $user->username) }}" required autocomplete="off" />
        </label>
        <p class="sp-hint" style="margin:-8px 0 12px;">Your public handle, shown as <b>{{ '@'.($user->username ?? 'handle') }}</b> on your specs. Lowercase letters, numbers, and underscores.</p>
        <p id="sp-handle-status" class="sp-hint" style="margin:-8px 0 12px; display:none; font-family:var(--sp-font-mono); font-size:12px;"></p>
        <x-input-error :messages="$errors->get('username')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="email">
            <span>{{ __('Email') }}</span>
            <input id="email" class="sp-input" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username" />
        </label>
        <x-input-error :messages="$errors->get('email')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="bio">
            <span>{{ __('Bio') }} <span style="color:var(--sp-text-3); font-weight:400;">· {{ __('optional') }}</span></span>
            <textarea id="bio" class="sp-input" name="bio" rows="2" maxlength="160" autocomplete="off" placeholder="Share a little about yourself…">{{ old('bio', $user->bio) }}</textarea>
        </label>
        <p class="sp-hint" style="margin:-8px 0 12px;">Up to 160 characters.</p>
        <x-input-error :messages="$errors->get('bio')" class="mb-3 -mt-2" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="sp-hint" style="margin-bottom:12px;">
                {{ __('Your email address is unverified.') }}
                <button form="send-verification" class="sp-link" style="background:none; border:0; cursor:pointer;">
                    {{ __('Re-send the verification email.') }}
                </button>
            </p>

            @if (session('status') === 'verification-link-sent')
                <p class="sp-hint" style="color:var(--sp-green); margin-bottom:12px;">
                    {{ __('A new verification link has been sent to your email address.') }}
                </p>
            @endif
        @endif

        <button type="submit" class="sp-btn velvet">{{ __('Save') }}</button>
    </form>

    {{-- Live handle availability check (Turbo-safe: registered once, re-inits per visit). --}}
    <script>
    (function(){
      if (window.__spHandleCheckBound) return;
      window.__spHandleCheckBound = true;
      document.addEventListener('turbo:load', function(){
        var input = document.getElementById('username');
        var status = document.getElementById('sp-handle-status');
        if(!input || !status) return;
        var url = @json(route('profile.username-check'));
        var original = input.value.trim().toLowerCase();
        var ac = new AbortController();
        document.addEventListener('turbo:before-cache', function(){ ac.abort(); }, { once: true });
        var t = null;
        function show(msg, ok){ status.style.display=''; status.textContent=msg; status.style.color = ok ? 'var(--sp-green)' : 'var(--sp-velvet)'; }
        function clear(){ status.style.display='none'; status.textContent=''; }
        input.addEventListener('input', function(){
          clearTimeout(t);
          var v = input.value.trim().toLowerCase();
          if(v === original || v === ''){ clear(); return; }
          if(!/^[a-z0-9_]{3,20}$/.test(v)){ show('3–20 chars: lowercase letters, numbers, underscores.', false); return; }
          t = setTimeout(function(){
            fetch(url + '?username=' + encodeURIComponent(v), { headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', signal: ac.signal })
              .then(function(r){ return r.json(); })
              .then(function(d){ if(input.value.trim().toLowerCase() !== v) return; d.available ? show('✓ @'+v+' is available', true) : show('✗ @'+v+' is taken', false); })
              .catch(function(e){ if(e && e.name === 'AbortError') return; });
          }, 250);
        });
      });
    })();
    </script>

    {{-- Avatar: live preview only — the file isn't uploaded until the form is saved. --}}
    <script>
    (function(){
      if (window.__spAvatarPreviewBound) return;
      window.__spAvatarPreviewBound = true;
      document.addEventListener('turbo:load', function(){
        var input = document.getElementById('avatar-input');
        var prev = document.getElementById('avatar-preview');
        if(!input || !prev) return;
        input.addEventListener('change', function(){
          var f = input.files && input.files[0];
          if(!f) return;
          input.value = '';   // cleared; the cropper supplies the final (cropped) file on Apply
          window.openAvatarCropper(f, function(cropped){
            var dt = new DataTransfer(); dt.items.add(cropped); input.files = dt.files;  // so it submits on Save
            var r = new FileReader();
            r.onload = function(e){ prev.innerHTML = '<img src="' + e.target.result + '" alt="" />'; };
            r.readAsDataURL(cropped);
          });
        });
      });
    })();
    </script>
</section>
