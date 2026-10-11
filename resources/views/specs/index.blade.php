@php
  $__af = ($showCat ?? false) ? ($category ?? null) : ($tag ?? null);
  $metaTitle = ($__af ? $__af.' — ' : '').'The Library · Specs';
  $metaDesc = 'Browse every cocktail the community has specced'.($__af ? ' ('.$__af.')' : '').' — tap any drink to see all its versions.';
@endphp
<x-app-layout :title="$metaTitle" :seo-description="$metaDesc">
  @php
    $stripColors = ['var(--sp-velvet)', 'var(--sp-green-solid)', 'var(--sp-brass)'];
  @endphp

  @php $activeFilter = ($showCat ?? false) ? ($category ?? null) : ($tag ?? null); @endphp
  <div class="sp-wrap" style="padding-top:2rem; padding-bottom:3rem;">
    <h1 class="sp-h1 sp-display" style="font-size:1.9rem; margin-bottom:.5rem;">The Library{{ $activeFilter ? ' · '.$activeFilter : '' }}</h1>

    @if (!empty($q))
      <p class="sp-muted" style="margin-bottom:1rem;">
        {{ ($grouped ? $drinks->total() : $specs->total()) }} result{{ ($grouped ? $drinks->total() : $specs->total()) === 1 ? '' : 's' }} for &ldquo;{{ $q }}&rdquo;
        · <a href="{{ route('specs.index') }}" class="sp-link">Clear</a>
      </p>
    @else
      <p class="sp-muted" style="margin-bottom:1rem;">Every drink the community has specced. Tap one to see all its versions.</p>
    @endif

    @php
      $filterMode = ($showCat ?? false) ? 'cat' : 'tag';
      $filterVals = ($showCat ?? false) ? ($categories ?? collect()) : ($tags ?? collect());
    @endphp
    @if ($grouped && empty($q) && $filterVals->count())
      {{-- Server-side filter (scales to any size): each chip fetches a filtered,
           paginated page; infinite scroll then appends that filtered set. --}}
      <div class="sp-chips" id="sp-filter-chips" data-mode="{{ $filterMode }}" style="margin:0 0 20px;">
        <button type="button" class="sp-chip {{ $activeFilter ? '' : 'active velvet' }}" data-val="All">All</button>
        @foreach ($filterVals as $v)
          <button type="button" class="sp-chip {{ $activeFilter === $v ? 'active velvet' : '' }}" data-val="{{ $v }}">{{ $v }}</button>
        @endforeach
      </div>
    @endif

    @if ($grouped)
      {{-- Grouped: one stacked card per canonical drink --}}
      <section class="sp-feed">
        @forelse ($drinks as $drink)
          @php $top = $drink->topSpec; @endphp
          <a href="{{ route('drinks.show', $drink) }}" class="sp-card sp-dcard" data-cat="{{ $drink->category }}" data-tags="{{ implode('|', $drink->tags ?? []) }}" style="text-decoration:none; color:inherit;">
            <div class="sp-cardstrip" style="background-image:repeating-conic-gradient({{ $stripColors[$loop->index % 3] }} 0% 25%, transparent 0% 50%);background-size:20px 20px;"></div>
            <div class="sp-cardtop">
              @if (($showCat ?? false))
                <span class="sp-cat">{{ $drink->category ?? 'Drink' }}</span>
              @elseif (!empty($drink->tags))
                <span class="sp-cat">{{ $drink->tags[0] }}</span>
              @else
                <span class="sp-cat">Drink</span>
              @endif
              <span class="sp-countbadge velvet">{{ $drink->specs_count }} spec{{ $drink->specs_count === 1 ? '' : 's' }}</span>
            </div>
            <div class="sp-cname">{{ $drink->name }}</div>
            @if (!($showCat ?? false) && config('specs.auto_tags') && !empty($drink->tags) && count($drink->tags) > 1)
              <div class="sp-tags" style="margin:0;">
                @foreach (array_slice($drink->tags, 0, 3) as $t)<span class="sp-tag">{{ $t }}</span>@endforeach
              </div>
            @endif
            @if ($top)
              <div class="sp-byline">
                <span>Top version <span class="who">{{ '@'.($top->user->username ?? 'unknown') }}</span></span>
                <span class="sep">·</span>
                <span style="color:var(--sp-text-3);">&hearts; {{ $top->saves_count }}</span>
              </div>
            @endif
            <span class="sp-seeall">See all {{ $drink->specs_count }} version{{ $drink->specs_count === 1 ? '' : 's' }} &rarr;</span>
          </a>
        @empty
          <p style="color:var(--sp-text-3);grid-column:1/-1;">{{ !empty($q) ? 'No drinks match your search.' : 'No public specs yet.' }}</p>
        @endforelse
        <p id="sp-filter-empty" style="display:none;color:var(--sp-text-3);grid-column:1/-1;">No drinks match that filter.</p>
      </section>

      {{-- Sentinel is always present so the observer/button can drive filtered pages too.
           Load more is a <button> (not an <a>) so it never triggers the page-nav loader. --}}
      <div id="sp-infinite" data-next="{{ $drinks->nextPageUrl() }}" style="text-align:center; padding:12px 0 60px;">
        <button type="button" class="sp-btn sp-btn-outline" id="sp-loadmore" style="{{ $drinks->hasMorePages() ? '' : 'display:none;' }}">Load more</button>
      </div>

      @include('partials._library-feed')
    @else
      {{-- Flag off: flat list of individual specs --}}
      @auth
        <p style="margin-bottom:1rem;"><a href="{{ route('specs.create') }}" class="sp-link">＋ New Spec</a></p>
      @endauth

      @forelse ($specs as $spec)
        <div class="sp-row" style="margin-bottom:.6rem;">
          <div>
            <a href="{{ route('specs.show', $spec) }}" style="color:var(--sp-text); font-size:1.05rem;">{{ $spec->title }}</a>
            <div class="sp-muted" style="font-size:.85rem;">{{ '@'.($spec->user->username ?? 'unknown') }} · {{ $spec->category ?? 'Uncategorized' }}</div>
          </div>
          <span class="sp-muted" style="font-size:.85rem;">&hearts; {{ $spec->saves_count }}</span>
        </div>
      @empty
        <p class="sp-muted">{{ !empty($q) ? 'No specs match your search.' : 'No public specs yet.' }}</p>
      @endforelse

      <div style="margin-top:1rem;">{{ $specs->links() }}</div>
    @endif
  </div>
</x-app-layout>
