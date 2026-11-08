@php
  $__n = $drink->specs_count;
  $metaTitle = $drink->name.' · '.$__n.' spec'.($__n === 1 ? '' : 's').' · Specs';
  $metaDesc = $__n.' community '.\Illuminate\Support\Str::plural('version', $__n).' of the '.$drink->name.' — compare recipes, save your favorites, or add your own on Specs.';
@endphp
<x-app-layout :title="$metaTitle" :seo-description="$metaDesc">
  @php
    $stripColors = ['var(--sp-velvet)', 'var(--sp-green-solid)', 'var(--sp-brass)'];
  @endphp

  <div class="sp-wrap" style="padding-top:22px; padding-bottom:90px;">

    <div class="sp-muted" style="font-size:13px; margin-bottom:14px;">
      <a href="{{ route('home') }}" class="sp-link">Home</a> ›
      <a href="{{ route('specs.index') }}" class="sp-link">The Library</a> ›
      {{ $drink->name }}
    </div>

    {{-- Drink header --}}
    <div class="sp-dhead">
      <div>
        <h1 class="sp-dtitle sp-display">{{ $drink->name }}</h1>
        <div class="sp-dmeta">
          <span class="sp-dcount">{{ $drink->specs_count }} spec{{ $drink->specs_count === 1 ? '' : 's' }}</span>
          @if (config('specs.show_category') && $drink->category) <span>·</span> <span class="sp-pill brass">{{ $drink->category }}</span> @endif
        </div>
        @if (config('specs.auto_tags') && !empty($drink->tags))
          <div class="sp-tags" style="margin-top:12px;">
            @foreach ($drink->tags as $t)<span class="sp-tag">{{ $t }}</span>@endforeach
          </div>
        @endif
      </div>
      @auth
        <a href="{{ route('specs.create', ['drink' => $drink->id]) }}" class="sp-btn velvet">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
          Add your {{ $drink->name }}
        </a>
      @else
        <a href="{{ route('login') }}" class="sp-btn velvet">Add your version</a>
      @endauth
    </div>

    {{-- Controls --}}
    <div class="sp-dcontrols">
      <div class="sp-seg" id="sortSeg">
        <button type="button" class="on" data-sort="top">Top</button>
        <button type="button" data-sort="new">Newest</button>
      </div>
      <div style="flex:1 1 auto;"></div>
      @if ($spirits->count() > 1)
        <div class="sp-chips" id="spiritFilters" style="margin:0;">
          <button type="button" class="sp-chip active velvet" data-spirit="All">All spirits</button>
          @foreach ($spirits as $sp)
            <button type="button" class="sp-chip" data-spirit="{{ $sp }}">{{ $sp }}</button>
          @endforeach
        </div>
      @endif
    </div>

    {{-- Versions --}}
    <section class="sp-feed" id="versions">
      @forelse ($versions as $spec)
        <article class="sp-card" data-cat="{{ $spec->base_spirit }}" data-saves="{{ $spec->saves_count }}" data-age="{{ $spec->created_at->timestamp }}">
          <div class="sp-cardstrip" style="background-image:repeating-conic-gradient({{ $stripColors[$loop->index % 3] }} 0% 25%, transparent 0% 50%);background-size:20px 20px;"></div>
          <div class="sp-cardtop">
            <span class="sp-cat">{{ $spec->base_spirit ?? 'Spec' }}</span>
            @unless ($spec->is_public)<span style="font-size:11px;color:var(--sp-brass);font-weight:700;">Private</span>@endunless
          </div>
          <div class="sp-cardhead">
            <div class="sp-thumb" style="--sp-img-accent:{{ $stripColors[$loop->index % 3] }};">
              @php $sImg = $spec->imageUrl(); @endphp
              @if ($sImg)<img src="{{ $sImg }}" alt="{{ $spec->user->username ?? '' }}" loading="lazy">@else<span class="sp-thumb-ph"><x-glass-icon :glass="$spec->glass" :size="24" /></span>@endif
            </div>
            <div class="sp-headmeta">
              <a href="{{ route('specs.show', $spec) }}" class="sp-cname">{{ '@'.($spec->user->username ?? 'unknown') }}</a>
              <div class="sp-byline">
                <span style="display:inline-flex;align-items:center;gap:5px;color:var(--sp-text-3);"><x-glass-icon :glass="$spec->glass" :size="12" /> {{ $spec->glass ?? '—' }}</span>
                <span class="sep">·</span>
                <span class="who">{{ $spec->created_at->diffForHumans() }}</span>
              </div>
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
          <div class="sp-cardfoot sp-foot-top"><div class="sp-stats"><span>&hearts; {{ $spec->saves_count }}</span></div></div>
          <div class="sp-cardfoot" style="gap:8px;">
            @auth
              @php $saved = in_array($spec->id, $savedIds ?? []); @endphp
              <form method="POST" action="{{ route('specs.save', $spec) }}" style="flex:1;" class="js-save-form" data-turbo="false">
                @csrf
                <button type="submit" class="sp-save {{ $saved ? 'is-saved' : '' }}" style="width:100%;">
                  <span class="lbl-off">＋ Save</span>
                  <span class="lbl-on"><span class="on-rest">✓ Saved</span><span class="on-hover">✕ Remove</span></span>
                </button>
              </form>
              <a href="{{ route('specs.create', ['from' => $spec->id]) }}" class="sp-save sp-fork" style="flex:1;">⎇ Start from this</a>
            @else
              <a href="{{ route('login') }}" class="sp-save" style="flex:1;">＋ Save</a>
              <a href="{{ route('login') }}" class="sp-save sp-fork" style="flex:1;">⎇ Start from this</a>
            @endauth
          </div>
        </article>
      @empty
        <p style="color:var(--sp-text-3);grid-column:1/-1;">No versions yet — be the first to add one.</p>
      @endforelse
      <p id="versions-empty" style="display:none;color:var(--sp-text-3);grid-column:1/-1;">No versions with that spirit yet.</p>
    </section>

    <div class="sp-dloadwrap">
      <button class="sp-loadmore" id="loadmore" style="display:none;">Load more</button>
    </div>
  </div>

  <script>
  // Drink page — client-side sort / spirit filter / load-more, reusing the home feed animation.
  (function(){
    if (window.__drinkShowBound) return;   // register the turbo:load hook once
    window.__drinkShowBound = true;
    document.addEventListener('turbo:load', function(){
    var grid=document.getElementById('versions');
    if(!grid) return;
    var all=Array.prototype.slice.call(grid.querySelectorAll('.sp-card'));
    var empty=document.getElementById('versions-empty');
    var loadmore=document.getElementById('loadmore');
    var sortSeg=document.getElementById('sortSeg');
    var spiritBox=document.getElementById('spiritFilters');
    var PAGE=12, OUT_MS=240;
    var sort='top', spirit='All', shown=PAGE, runId=0;

    function matches(card){ return spirit==='All' || card.getAttribute('data-cat')===spirit; }
    function sorted(list){
      return list.slice().sort(function(a,b){
        if(sort==='top') return (+b.getAttribute('data-saves'))-(+a.getAttribute('data-saves'));
        return (+b.getAttribute('data-age'))-(+a.getAttribute('data-age'));
      });
    }
    function apply(animate){
      var my=++runId;
      var visible=sorted(all.filter(matches));
      function place(){
        if(my!==runId) return;
        // detach all, then re-append in order, hiding beyond `shown`
        all.forEach(function(c){ c.style.display='none'; c.classList.remove('sp-enter','sp-filtered-out'); });
        var slice=visible.slice(0,shown);
        slice.forEach(function(c,i){
          grid.appendChild(c); c.style.display='';
          if(animate){ c.style.animationDelay=Math.min(i,8)*45+'ms'; c.classList.add('sp-enter'); }
        });
        if(empty) empty.style.display = visible.length ? 'none' : '';
        loadmore.style.display = visible.length>shown ? '' : 'none';
      }
      if(animate){
        var onscreen=all.filter(function(c){ return c.style.display!=='none'; });
        onscreen.forEach(function(c){ c.classList.add('sp-filtered-out'); });
        setTimeout(place, onscreen.length?OUT_MS:0);
      } else { place(); }
    }

    if(sortSeg) sortSeg.querySelectorAll('button').forEach(function(b){
      b.onclick=function(){ sortSeg.querySelectorAll('button').forEach(function(x){x.classList.remove('on');}); b.classList.add('on'); sort=b.getAttribute('data-sort'); shown=PAGE; apply(true); };
    });
    if(spiritBox) spiritBox.querySelectorAll('.sp-chip').forEach(function(b){
      b.onclick=function(){ spiritBox.querySelectorAll('.sp-chip').forEach(function(x){x.classList.remove('active','velvet');}); b.classList.add('active','velvet'); spirit=b.getAttribute('data-spirit'); shown=PAGE; apply(true); };
    });
    loadmore.onclick=function(){
      var visible=sorted(all.filter(matches));
      var prev=shown; shown+=PAGE;
      visible.slice(prev,shown).forEach(function(c,i){ grid.appendChild(c); c.style.display=''; c.classList.remove('sp-filtered-out'); c.style.animationDelay=Math.min(i,8)*45+'ms'; c.classList.add('sp-enter'); });
      loadmore.style.display = visible.length>shown ? '' : 'none';
    };

    apply(false);
    });
  })();
  </script>
</x-app-layout>
