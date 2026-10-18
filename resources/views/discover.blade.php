<x-app-layout title="Discover · Specs" seo-description="Find people on Specs to follow and swap cocktail recipes with.">
  <div class="sp-wrap sp-discover" style="max-width:680px; padding-top:2rem; padding-bottom:3rem;"
       data-search-url="{{ route('discover.search') }}">
    <h1 class="sp-h1 sp-display" style="font-size:2rem;">Discover</h1>
    <p class="sp-muted" style="margin:.4rem 0 1.5rem;">Find people to follow and swap specs with.</p>

    @if (config('specs.social'))
      <div class="sp-usearch">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="sp-people-search" autocomplete="off" placeholder="Search people — name or &commat;handle&hellip;">
      </div>

      {{-- search results (shown only while typing) --}}
      <div id="sp-people-results" style="display:none; margin-top:.5rem;"></div>

      {{-- default view: invite + suggestions --}}
      <div id="sp-people-default">
        @auth
          <div class="sp-invite" style="margin-top:1.25rem;" data-invite-url="{{ route('invite.show', auth()->user()->username) }}">
            <h3>Bring a friend to the bar</h3>
            <p>Share your invite link — whoever joins from it becomes your friend automatically, and you'll start swapping specs right away.</p>
            <div class="sp-invite-row">
              <span class="sp-invite-link">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg>
                {{ preg_replace('#^https?://#', '', route('invite.show', auth()->user()->username)) }}
              </span>
              <button type="button" class="sp-btn velvet sp-btn-sm js-copy-invite">Copy link</button>
              <button type="button" class="sp-btn sp-btn-outline sp-btn-sm js-share-invite">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v13"/></svg>
                Share
              </button>
            </div>
          </div>
        @endauth

        @if ($suggestions->count())
          <h2 class="sp-h1" style="font-size:1.1rem; margin:1.75rem 0 .5rem;">People to follow</h2>
          @foreach ($suggestions as $person)
            @include('partials._user-row', ['person' => $person])
          @endforeach
        @endif
      </div>
    @endif

    <div class="sp-drinklink">
      <span><b style="color:var(--sp-text);">More ways to discover are coming soon</b> — collections, featured bartenders &amp; more. For now, the whole drink catalog lives in the Library.</span>
      <a href="{{ route('specs.index') }}">Browse the Library &rarr;</a>
    </div>
  </div>

  <script>
  (function(){
    if (window.__spDiscoverBound) return;   // register the turbo:load hook once
    window.__spDiscoverBound = true;
    document.addEventListener('turbo:load', function(){
      var root = document.querySelector('.sp-discover'); if(!root) return;
      var ac = new AbortController();
      document.addEventListener('turbo:before-cache', function(){ ac.abort(); }, { once: true });

      /* --- debounced people search --- */
      var input = document.getElementById('sp-people-search');
      var results = document.getElementById('sp-people-results');
      var dflt = document.getElementById('sp-people-default');
      var url = root.getAttribute('data-search-url');
      if(input && results && dflt){
        var t = null;
        input.addEventListener('input', function(){
          clearTimeout(t);
          var q = input.value.trim();
          if(q === ''){ results.style.display='none'; results.innerHTML=''; dflt.style.display=''; return; }
          t = setTimeout(function(){
            fetch(url + '?q=' + encodeURIComponent(q), { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', signal: ac.signal })
              .then(function(r){ return r.text(); })
              .then(function(h){ if(input.value.trim() !== q) return; results.innerHTML = h; results.style.display=''; dflt.style.display='none'; })
              .catch(function(e){ if(e && e.name === 'AbortError') return; });
          }, 220);
        }, { signal: ac.signal });
      }

      /* --- invite: copy / share your profile link --- */
      var inviteBox = root.querySelector('[data-invite-url]');
      var inviteUrl = inviteBox ? inviteBox.getAttribute('data-invite-url') : '';
      var copyBtn = root.querySelector('.js-copy-invite');
      var shareBtn = root.querySelector('.js-share-invite');

      if(copyBtn){
        copyBtn.addEventListener('click', function(){
          var confirm = function(){
            copyBtn.textContent = '✓ Copied';
            copyBtn.classList.add('is-copied');
            setTimeout(function(){ copyBtn.textContent = 'Copy link'; copyBtn.classList.remove('is-copied'); }, 1600);
          };
          if(navigator.clipboard && navigator.clipboard.writeText){
            navigator.clipboard.writeText(inviteUrl).then(confirm).catch(function(){});
          }
        }, { signal: ac.signal });
      }

      /* Web Share API is really a mobile feature — only offer it where it actually works,
         where it opens the full native share sheet (Messages, Mail, apps, AirDrop, …). */
      if(shareBtn){
        if(navigator.share){
          shareBtn.addEventListener('click', function(){ navigator.share({ title: 'Specs', url: inviteUrl }).catch(function(){}); }, { signal: ac.signal });
        } else {
          shareBtn.style.display = 'none';
        }
      }
    });
  })();
  </script>
</x-app-layout>
