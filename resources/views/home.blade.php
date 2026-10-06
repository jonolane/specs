{{-- Home feed — matches the finished artifact. Read-only for guests.
     Stats are placeholders (0) wired to future functionality. --}}
<x-app-layout>
  @php
    $stripColors = ['var(--sp-velvet)', 'var(--sp-green-solid)', 'var(--sp-brass)'];
    $glassSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 3h14l-6 8v7"/><path d="M8 21h8"/></svg>';
    $glassSvgLg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 3h14l-6 8v7"/><path d="M8 21h8"/></svg>';
    $flameSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c1 3-2 4-2 7a2 2 0 0 0 4 0c0-1 0-1 .5-2 1.5 2 2.5 3.5 2.5 6a5 5 0 1 1-10 0c0-4 3-6 5-11z"/></svg>';
  @endphp

  <div class="sp-wrap">

    {{-- Hero + Trending --}}
    <section class="sp-hero">
      <div>
        <span class="sp-badge">🔥 Trending by the fire</span>
        <h1 class="sp-title">What the bar is <em>pouring</em> tonight</h1>
        <p class="sp-sub">A living library of cocktail specs from real people — save the ones you love, share your own, and let the fire tell you what's good this week.</p>

        <div class="sp-search" id="sp-search" data-search-url="{{ route('specs.search') }}">
          <form action="{{ route('specs.index') }}" method="GET" class="sp-searchbar">
            <input name="q" id="sp-search-input" autocomplete="off" placeholder="Search specs — &ldquo;mezcal&rdquo;, &ldquo;Whiskey Sour&rdquo;, &ldquo;Negroni&rdquo;&hellip;" />
            <button class="velvet" type="submit">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
              Search
            </button>
          </form>
          <div class="sp-search-menu" id="sp-search-menu" role="listbox"></div>
        </div>

        {{-- Stats (placeholders — wired to future functionality) --}}
        <div class="sp-meta">
          <span><b>{{ $stats['public'] }}</b> public specs</span>
          <span><b>{{ $stats['saves'] }}</b> saves</span>
          <span><b>{{ $stats['week'] }}</b> new this week</span>
        </div>

        <div style="margin-top:30px;">
          <x-fireplace />
        </div>
      </div>

      <aside class="sp-panel">
        <div class="sp-panel-head">
          <h3>Trending Tonight</h3>
          <a href="{{ route('specs.index') }}">Browse all &rarr;</a>
        </div>
        @forelse ($trending as $i => $spec)
          <div class="sp-trow">
            <span class="sp-tnum">{{ $i + 1 }}</span>
            <span class="sp-tthumb" style="background:{{ $stripColors[$i % 3] }}"><x-glass-icon :glass="$spec->glass" :size="18" /></span>
            <span class="sp-tmeta">
              <div class="tn">{{ $spec->title }}</div>
              <div class="ta">{{ '@'.($spec->user->username ?? 'unknown') }}</div>
            </span>
            <a href="{{ route('specs.show', $spec) }}" class="sp-tbtn">View spec</a>
          </div>
        @empty
          <div class="sp-trow"><span class="ta" style="color:var(--sp-text-3);font-size:13px;">No public specs yet — be the first to add one.</span></div>
        @endforelse
      </aside>
    </section>

    <div class="sp-divider"></div>

    {{-- Latest pours — live activity feed of individual specs (the grouped catalog lives in The Library) --}}
    <div class="sp-sechead">
      <div>
        <h2>Latest pours</h2>
        <p>Fresh specs from the bar. Browse the full, grouped catalog in <a href="{{ route('specs.index') }}" class="sp-link">The Library →</a></p>
      </div>
    </div>

    @php $filterMode = ($showCat ?? false) ? 'cat' : 'tag'; $filterVals = ($showCat ?? false) ? $categories : ($tags ?? collect()); @endphp
    <div class="sp-chips" id="sp-filter-chips" data-mode="{{ $filterMode }}">
      <button type="button" class="sp-chip active velvet" data-val="All">All</button>
      @foreach ($filterVals as $v)
        <button type="button" class="sp-chip" data-val="{{ $v }}">{{ $v }}</button>
      @endforeach
    </div>

    <section class="sp-feed">
      @forelse ($library as $spec)
        <article class="sp-card" data-cat="{{ $spec->category }}" data-tags="{{ implode('|', $spec->tags ?? []) }}">
          @if ($loop->first)<span class="sp-ribbon velvet">Top Shelf</span>@endif
          <div class="sp-cardstrip" style="background-image:repeating-conic-gradient({{ $stripColors[$loop->index % 3] }} 0% 25%, transparent 0% 50%);background-size:20px 20px;"></div>
          <div class="sp-cardtop">
            <span class="sp-cat">{{ ($showCat ?? false) ? ($spec->category ?? 'Spec') : (!empty($spec->tags) ? $spec->tags[0] : 'Spec') }}</span>
            @if ($loop->iteration <= 3 && ! $loop->first)
              <span style="font-family:var(--sp-font-mono);font-size:12px;font-weight:700;color:var(--sp-brass);display:flex;align-items:center;gap:5px;">{!! $flameSvg !!} #{{ $loop->iteration }} trending</span>
            @endif
          </div>
          <div>
            <a href="{{ route('specs.show', $spec) }}" class="sp-cname">{{ $spec->title }}</a>
            <div class="sp-byline">
              <span class="who">{{ '@'.($spec->user->username ?? 'unknown') }}</span>
              <span class="sep">·</span>
              <span style="display:inline-flex;align-items:center;gap:5px;color:var(--sp-text-3);"><x-glass-icon :glass="$spec->glass" :size="12" /> {{ $spec->glass ?? '—' }}</span>
            </div>
          </div>
          <div class="sp-specrows">
            @foreach ($spec->ingredients->take(4) as $ing)
              <div class="m">{{ $ing->formatted_amount }}</div><div class="i">{{ $ing->display_name }}</div>
            @endforeach
          </div>
          <div class="sp-method{{ ($spec->method || $spec->garnish) ? ' has-content' : '' }}">
            @if ($spec->method)<span><b>Method</b>{{ $spec->method }}</span>@endif
            @if ($spec->garnish)<span><b>Garnish</b>{{ $spec->garnish }}</span>@endif
          </div>
          <div class="sp-cardfoot sp-foot-top">
            <div class="sp-stats"><span>&hearts; {{ $spec->saves_count }}</span></div>
          </div>
          <div class="sp-cardfoot">
            @auth
              @php $saved = in_array($spec->id, $savedIds ?? []); @endphp
              <form method="POST" action="{{ route('specs.save', $spec) }}" style="width:100%;" class="js-save-form">
                @csrf
                <button type="submit" class="sp-save {{ $saved ? 'is-saved' : '' }}">
                  <span class="lbl-off">＋ Add to shelf</span>
                  <span class="lbl-on"><span class="on-rest">✓ On your shelf</span><span class="on-hover">✕ Remove from shelf</span></span>
                </button>
              </form>
            @else
              <a href="{{ route('login') }}" class="sp-save">＋ Add to shelf</a>
            @endauth
          </div>
        </article>
      @empty
        <p style="color:var(--sp-text-3);grid-column:1/-1;">No public specs yet.</p>
      @endforelse
      <p id="sp-filter-empty" style="display:none;color:var(--sp-text-3);grid-column:1/-1;">No specs in this category yet.</p>
    </section>

    <div style="padding-bottom:60px;">{{ $library->links() }}</div>

  <script>
  // Home category filter — fade/scale the feed in place instead of navigating away.
  (function(){
    var chipsBox = document.getElementById('sp-filter-chips');
    var chips = Array.prototype.slice.call(document.querySelectorAll('#sp-filter-chips .sp-chip'));
    var cards = Array.prototype.slice.call(document.querySelectorAll('.sp-feed .sp-card'));
    var empty = document.getElementById('sp-filter-empty');
    if(!chips.length || !cards.length) return;

    var mode = chipsBox ? chipsBox.getAttribute('data-mode') : 'cat';
    var OUT_MS = 240;   // must match the .sp-filtered-out fade duration in app.css
    var runId = 0;

    function cardMatches(card, val){
      if(val === 'All') return true;
      if(mode === 'cat') return card.getAttribute('data-cat') === val;
      var tags = (card.getAttribute('data-tags') || '').split('|');
      return tags.indexOf(val) > -1;
    }
    function setActive(chip){
      chips.forEach(function(c){ c.classList.remove('active','velvet'); });
      chip.classList.add('active','velvet');
    }
    function apply(cat){
      var my = ++runId;
      var matching = [];

      // Phase 1 — fade out everything that doesn't match.
      cards.forEach(function(card){
        if(cardMatches(card, cat)) matching.push(card);
        else card.classList.add('sp-filtered-out');
      });

      // Phase 2 — once the fade-out finishes, collapse the hidden cards and
      // slide the matching set in (from the right on desktop; staggered).
      setTimeout(function(){
        if(my !== runId) return;   // a newer click superseded this one
        cards.forEach(function(card){
          if(matching.indexOf(card) === -1) card.style.display = 'none';
        });
        matching.forEach(function(card, i){
          card.classList.remove('sp-filtered-out');
          card.style.display = '';
          card.classList.remove('sp-enter');
          void card.offsetWidth;   // restart the entrance animation
          card.style.animationDelay = Math.min(i, 8) * 45 + 'ms';
          card.classList.add('sp-enter');
        });
        if(empty) empty.style.display = matching.length ? 'none' : '';
      }, OUT_MS);
    }
    chips.forEach(function(chip){
      chip.addEventListener('click', function(){ setActive(chip); apply(chip.getAttribute('data-val')); });
    });
  })();
  </script>

  <script>
  // Home search — live dropdown of matching specs. Picking one opens that spec;
  // submitting without a pick falls through to the library (filtered by ?q=).
  (function(){
    var box = document.getElementById('sp-search');
    if(!box) return;
    var input = document.getElementById('sp-search-input');
    var menu = document.getElementById('sp-search-menu');
    var url = box.getAttribute('data-search-url');
    var items = [], active = -1, timer = null;

    function close(){ menu.classList.remove('open'); }
    function open(){ if(menu.children.length) menu.classList.add('open'); }
    function go(href){ window.location.href = href; }

    function setActive(i){
      active = i;
      Array.prototype.forEach.call(menu.querySelectorAll('.sp-sopt'), function(el, idx){
        el.classList.toggle('active', idx === active);
      });
    }
    function render(results, q){
      menu.innerHTML = ''; items = results; active = -1;
      if(!results.length){
        var e = document.createElement('div'); e.className = 'sp-search-empty';
        e.textContent = 'No specs match “'+q+'”. Press Enter to search the library.';
        menu.appendChild(e); open(); return;
      }
      results.forEach(function(r, i){
        var d = document.createElement('div'); d.className = 'sp-sopt'; d.setAttribute('role','option');
        var t = document.createElement('span'); t.className = 't'; t.textContent = r.title;
        var m = document.createElement('span'); m.className = 'm';
        if(r.category){ var c = document.createElement('span'); c.className = 'cat'; c.textContent = r.category; m.appendChild(c); }
        var u = document.createElement('span'); u.className = 'u'; u.textContent = r.user; m.appendChild(u);
        d.appendChild(t); d.appendChild(m);
        d.addEventListener('mousedown', function(e){ e.preventDefault(); go(r.url); });
        d.addEventListener('mouseenter', function(){ setActive(i); });
        menu.appendChild(d);
      });
      open();
    }
    function fetchResults(q){
      fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
        .then(function(r){ return r.json(); })
        .then(function(data){ if(input.value.trim() === q) render(data, q); })
        .catch(function(){});
    }
    input.addEventListener('input', function(){
      var q = input.value.trim();
      clearTimeout(timer);
      if(q === ''){ menu.innerHTML = ''; close(); return; }
      timer = setTimeout(function(){ fetchResults(q); }, 160);
    });
    input.addEventListener('keydown', function(e){
      if(!menu.classList.contains('open')) return;
      if(e.key === 'ArrowDown'){ e.preventDefault(); setActive(Math.min(active + 1, items.length - 1)); }
      else if(e.key === 'ArrowUp'){ e.preventDefault(); setActive(Math.max(active - 1, 0)); }
      else if(e.key === 'Enter'){ if(active >= 0 && items[active]){ e.preventDefault(); go(items[active].url); } }
      else if(e.key === 'Escape'){ close(); }
    });
    input.addEventListener('focus', function(){ if(input.value.trim() !== '') open(); });
    document.addEventListener('mousedown', function(e){ if(!box.contains(e.target)) close(); });
  })();
  </script>
  </div>
</x-app-layout>
