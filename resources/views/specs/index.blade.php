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
      {{-- Server-side filter (scales to any size): JS fetches the filtered page and swaps
           the grid in place with the fade/slide animation (NOT a Turbo page navigation).
           The href is kept for new-tab / no-JS, so each chip is still a real, server-rendered
           URL; data-turbo="false" lets our click handler own the in-place behavior. --}}
      <div class="sp-chips" id="sp-filter-chips" data-mode="{{ $filterMode }}" style="margin:0 0 20px;">
        <a href="{{ route('specs.index') }}" data-turbo="false" class="sp-chip {{ $activeFilter ? '' : 'active velvet' }}">All</a>
        @foreach ($filterVals as $v)
          <a href="{{ route('specs.index', $filterMode === 'cat' ? ['category' => $v] : ['tag' => $v]) }}"
             data-turbo="false" class="sp-chip {{ $activeFilter === $v ? 'active velvet' : '' }}">{{ $v }}</a>
        @endforeach
      </div>
    @endif

    @if ($grouped)
      {{-- Grouped: one stacked card per canonical drink --}}
      <section class="sp-feed">
        @forelse ($drinks as $drink)
          @php $top = $drink->topSpec; $drinkImg = $drink->imageUrl() ?? $top?->imageUrl(); @endphp
          <a href="{{ route('drinks.show', $drink) }}" class="sp-card sp-dcard" data-cat="{{ $drink->category }}" data-tags="{{ implode('|', $drink->tags ?? []) }}" style="text-decoration:none; color:inherit;">
            @if ($drinkImg)
              <div class="sp-card-img"><img src="{{ $drinkImg }}" alt="{{ $drink->name }}" loading="lazy"></div>
            @else
              <div class="sp-card-img sp-card-ph" style="--sp-img-accent:{{ $stripColors[$loop->index % 3] }};"><x-glass-icon :glass="$top?->glass" :size="46" /></div>
            @endif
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
          <p style="color:var(--sp-text-3);grid-column:1/-1;">{{ !empty($q) ? 'No drinks match your search.' : ($activeFilter ? 'No drinks match that filter.' : 'No public specs yet.') }}</p>
        @endforelse
        {{-- Shown by the in-place filter JS when a chosen filter returns nothing. --}}
        <p id="sp-filter-empty" style="display:none;color:var(--sp-text-3);grid-column:1/-1;">No drinks match that filter.</p>
      </section>

      {{-- Sentinel: the observer auto-loads the next filtered page as it nears the viewport.
           No button — it just keeps pouring. The indicator shows only while a fetch is in flight. --}}
      <div id="sp-infinite" data-next="{{ $drinks->nextPageUrl() }}" style="text-align:center; padding:12px 0 60px;">
        <div id="sp-pouring" class="sp-pouring" role="status" aria-live="polite" style="display:none;">
          <svg class="sp-pour-martini" viewBox="0 0 140 160" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path class="liquid" d="M37 46 L103 46 L70 82 Z"/>
            <ellipse class="rim" cx="70" cy="38" rx="42" ry="8"/>
            <path class="glass" d="M28 38 L70 84 L112 38"/>
            <path class="glass" d="M70 84 L70 128"/>
            <ellipse class="glass" cx="70" cy="130" rx="22" ry="6"/>
            <path class="pick" d="M58 52 L102 20"/>
            <circle class="olive" cx="102" cy="20" r="8"/>
          </svg>
          <span>Pouring&hellip;</span>
        </div>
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
            <div class="sp-muted" style="font-size:.85rem;"><x-user-link :user="$spec->user" /> · {{ $spec->category ?? 'Uncategorized' }}</div>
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
