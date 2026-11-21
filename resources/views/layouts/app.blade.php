<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">

  {{-- Turbo: keep the current page visible until the next one is fully fetched, then swap
       once (the "YouTube" feel). Without this, Turbo paints a stale cached snapshot first
       and re-paints on arrival — a double-render that flickers badly on slow connections.
       Cache is still used for instant back/forward restoration. --}}
  <meta name="turbo-cache-control" content="no-preview" />

  {{-- SEO / link previews. URLs derive from APP_URL + the request, so a domain
       switch only needs APP_URL updated (then re-scrape the link once). --}}
  @php
    $seoTitle = $title ?? 'Specs — cocktail recipes from real people';
    $seoDesc  = $seoDescription ?? 'A living library of cocktail specs from real people — browse drinks, save your favorites, and share your own recipes.';
    // Per-page override (e.g. a spec's generated share card); otherwise the shared public/images/og.png.
    $pageOg   = $ogImageUrl ?? null;
    if ($pageOg) {
      $ogImage = $pageOg;
      $ogDims  = [1200, 630];
    } else {
      $ogImage = file_exists(public_path('images/og.png')) ? asset('images/og.png') : null;
      $ogDims  = $ogImage ? @getimagesize(public_path('images/og.png')) : null;
    }
  @endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDesc }}">
  <link rel="canonical" href="{{ url()->current() }}">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='88'%3E%F0%9F%8D%B8%3C/text%3E%3C/svg%3E">

  <meta property="og:site_name" content="Specs">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDesc }}">
  <meta property="og:url" content="{{ url()->current() }}">
  @if ($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    @if ($ogDims)
      <meta property="og:image:width" content="{{ $ogDims[0] }}">
      <meta property="og:image:height" content="{{ $ogDims[1] }}">
    @endif
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:alt" content="{{ $seoTitle }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
  @endif
  <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDesc }}">

  {{-- Fonts kept in the project (My Soul currently unused; display uses a serif stack) --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=My+Soul&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

  {{-- Apply saved theme before paint to avoid a flash --}}
  <script>
    (function(){ var t = 'dark'; try { t = localStorage.getItem('sp-theme') || 'dark'; } catch(e){} document.documentElement.setAttribute('data-theme', t); })();
  </script>

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  {{-- Google AdSense: site-verification meta + async loader. Inert until ADSENSE_CLIENT
       is set, so nothing loads locally or before approval. Safe to ship now. --}}
  @if (config('services.adsense.client'))
    <meta name="google-adsense-account" content="{{ config('services.adsense.client') }}">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('services.adsense.client') }}" crossorigin="anonymous"></script>
  @endif

  {{-- Per-page <head> extras (e.g. a spec's Recipe JSON-LD for Google rich results). --}}
  @stack('head')
</head>

@php
  // Ads only render on content-rich, higher-traffic pages (AdSense discourages ads on
  // thin/utility screens, and they earn ~nothing there). Auth pages use guest-layout and
  // never show ads. `sp-pin-ad` pins the ad above the footer on short content pages.
  $showAd = request()->routeIs('home', 'discover', 'shelf', 'specs.index', 'specs.show', 'dashboard');
  $pinAd  = request()->routeIs('discover', 'shelf', 'specs.index', 'specs.show', 'dashboard');
@endphp
<body @class(['sp-body min-h-screen flex flex-col', 'sp-pin-ad' => $pinAd])>
  <x-loader-martini />

  @if (config('specs.beta'))
    {{-- Beta notice (shown while config('specs.beta') is true) --}}
    <div class="sp-appbar sp-betabar" id="sp-appbar">
      <div class="sp-navwrap">
        <span>🍸</span>
        <span class="sp-appmsg"><b>Specs is in beta</b> <span class="sp-long">— things may change, feedback welcome</span></span>
        <button class="sp-x" id="sp-appbar-x" aria-label="Dismiss">✕</button>
      </div>
    </div>
  @else
    {{-- App-download banner (future mobile app) — kept for when beta ends --}}
    <div class="sp-appbar" id="sp-appbar">
      <div class="sp-navwrap">
        <span>🍸</span>
        <span class="sp-appmsg"><b>Specs for Mobile</b> <span class="sp-long">— pour, save, and share faster with the app.</span></span>
        <button class="sp-get velvet">Get it on the App Store</button>
        <button class="sp-x" id="sp-appbar-x" aria-label="Dismiss">✕</button>
      </div>
    </div>
  @endif

  {{-- Header --}}
  <header class="sp-header">
    <div class="sp-navwrap sp-nav">
      <a href="{{ route('home') }}" class="sp-brand">Specs<span class="dot">.</span><small>Cocktails</small></a>
      @if (config('specs.beta'))<span class="sp-beta" title="Specs is in beta">Beta</span>@endif

      <nav class="sp-navlinks">
        <a href="{{ route('shelf') }}" class="{{ request()->routeIs('shelf') ? 'active' : '' }}">My Shelf</a>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Bar Games<span class="tag">{{ \App\Models\Game::count() }}</span></a>
        <a href="{{ route('discover') }}" class="{{ request()->routeIs('discover') ? 'active' : '' }}">Discover</a>
      </nav>

      <div class="sp-navright">
        @auth
          @php $unread = config('specs.social') ? (int) auth()->user()->unreadNotifications()->count() : 0; @endphp
          <a href="{{ route('specs.create') }}" class="sp-btn velvet">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
            New Spec
          </a>

          <button class="sp-icon-btn sp-theme-icon js-theme-toggle" title="Toggle theme" aria-label="Toggle theme">
            <span class="js-theme-ico" aria-hidden="true"></span>
          </button>

          @if (config('specs.social'))
          <div class="sp-bell" x-data="{
                 open:false, loaded:false, loading:false, html:'',
                 count: {{ $unread }},
                 listUrl: '{{ route('notifications.index') }}',
                 seenUrl: '{{ route('notifications.seen') }}',
                 token: document.querySelector('meta[name=csrf-token]')?.content,
                 toggle(){ this.open = !this.open; if(this.open){ this.load(); this.markSeen(); } },
                 load(){ this.loading = true;
                   fetch(this.listUrl, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
                     .then(r=>r.text()).then(h=>{ this.html = h; this.loaded = true; this.loading = false; })
                     .catch(()=>{ this.loading = false; }); },
                 markSeen(){ if(this.count===0) return;
                   fetch(this.seenUrl, {method:'POST', credentials:'same-origin',
                     headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':this.token,'Accept':'application/json'}})
                     .then(()=>{ this.count = 0; }).catch(()=>{}); }
               }"
               @click.away="open=false" @keydown.escape.window="open=false">
            <button class="sp-icon-btn sp-bell-btn" @click="toggle()" aria-label="Notifications" title="Notifications">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
              <span class="sp-bell-badge" x-show="count>0" x-text="count>9?'9+':count" x-cloak></span>
            </button>
            <div class="sp-bell-menu" x-show="open" x-cloak @click.stop
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0">
              <div class="sp-bell-head">Notifications</div>
              <div class="sp-bell-body">
                <template x-if="loading"><div class="sp-notif-empty">Loading…</div></template>
                <div x-show="loaded" x-html="html"></div>
              </div>
              <a href="{{ route('notifications.index') }}" class="sp-bell-all">View all notifications</a>
            </div>
          </div>
          @endif

          <div class="sp-account" x-data="{ open:false, isMobile: window.innerWidth < 1100 }"
               @resize.window="isMobile = window.innerWidth < 1100"
               @mouseenter="if (!isMobile) open = true"
               @mouseleave="if (!isMobile) open = false"
               @click.away="open = false">
            <button class="sp-acct-btn" @click="if (isMobile) open = !open" aria-haspopup="true">
              <span class="sp-avatar">
                @if(auth()->user()->avatar)
                  <img src="{{ auth()->user()->avatar }}" alt="{{ auth()->user()->name }}" />
                @else
                  {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                @endif
              </span>
              @if ($unread > 0)<span class="sp-acct-dot" aria-hidden="true"></span>@endif
              <svg class="sp-caret" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                   :style="open ? 'transform:rotate(180deg)' : ''"><path d="m6 9 6 6 6-6"/></svg>
            </button>

            <div class="sp-menu" x-show="open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                 x-cloak>
              <a href="{{ route('shelf') }}" class="sp-mnav">My Shelf</a>
              <a href="{{ route('dashboard') }}" class="sp-mnav">Bar Games</a>
              <a href="{{ route('discover') }}" class="sp-mnav">Discover</a>
              @if (config('specs.social'))
                <a href="{{ route('notifications.index') }}" class="sp-mnotif">
                  <span>Notifications</span>
                  @if ($unread > 0)<span class="sp-mnotif-count">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </a>
              @endif
              <button type="button" class="sp-mtheme js-theme-toggle" @click="open = false">
                <span class="js-theme-label">Dark mode</span>
                <span class="js-theme-ico" aria-hidden="true"></span>
              </button>
              <div class="sep sp-mnav"></div>
              @if(!auth()->user()->is_guest)
                <a href="{{ route('profile.edit') }}">Profile</a>
                @if(auth()->user()->is_admin)
                  <a href="{{ route('admin.ingredients') }}">Admin</a>
                @endif
              @else
                <a href="{{ route('register') }}">Create Account</a>
              @endif
              <a href="{{ route('legal') }}">Legal</a>
              <form method="POST" action="{{ route('logout') }}" data-turbo="false">
                @csrf
                <button type="submit">Log Out</button>
              </form>
            </div>
          </div>
        @endauth

        @guest
          <a href="{{ route('login') }}" class="sp-btn" style="border-color:var(--sp-border); color:var(--sp-text-2);">Log in</a>
          <button class="sp-icon-btn js-theme-toggle" title="Toggle theme" aria-label="Toggle theme">
            <span class="js-theme-ico" aria-hidden="true"></span>
          </button>
        @endguest
      </div>
    </div>
  </header>

  {{-- Main — wrapped so each Turbo navigation fades/rises in (header/footer stay put).
       Footer & ad pinning are unaffected: those remain direct flex children of <body>. --}}
  <div class="sp-view">{{ $slot }}</div>

  {{-- Ad slot (near footer) — content pages only --}}
  @if ($showAd)
    <x-ad-slot />
  @endif

  {{-- Footer --}}
  <footer class="sp-footer">
    <div class="checkstrip"></div>
    <div class="sp-wrap">
      &copy; {{ now()->year }} Specs &mdash; Made with <span style="color:var(--sp-velvet)">&hearts;</span> by Jono Lane
      @guest
        · <a href="{{ route('privacy.policy') }}">Legal</a>
      @endguest
    </div>
  </footer>

  {{-- Global flashed-toast bridge: any controller that flashes session('toast') (e.g. the post-auth
       follow/save/invite confirmations) surfaces it here after the redirect lands. --}}
  @if (session('toast'))
    <div x-data x-init="setTimeout(() => $dispatch('toast', { message: @js(session('toast')), key: '{{ now()->timestamp }}' }), 300)"></div>
  @endif

  <x-toast />

  @auth
    @if (config('specs.social'))
      @include('partials._send-modal')
    @endif
    @include('partials._avatar-cropper')
  @endauth
</body>
</html>
