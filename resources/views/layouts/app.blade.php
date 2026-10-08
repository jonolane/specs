<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  {{-- SEO / link previews. URLs derive from APP_URL + the request, so a domain
       switch only needs APP_URL updated (then re-scrape the link once). --}}
  @php
    $seoTitle = $title ?? 'Specs — cocktail recipes from real people';
    $seoDesc  = $seoDescription ?? 'A living library of cocktail specs from real people — browse drinks, save your favorites, and share your own recipes.';
    // Shared link-preview image — shows on every page once public/images/og.png exists.
    $ogImage  = file_exists(public_path('images/og.png')) ? asset('images/og.png') : null;
    $ogDims   = $ogImage ? @getimagesize(public_path('images/og.png')) : null;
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
    (function(){ try { var t = localStorage.getItem('sp-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch(e){} })();
  </script>

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  {{-- Google AdSense: site-verification meta + async loader. Inert until ADSENSE_CLIENT
       is set, so nothing loads locally or before approval. Safe to ship now. --}}
  @if (config('services.adsense.client'))
    <meta name="google-adsense-account" content="{{ config('services.adsense.client') }}">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('services.adsense.client') }}" crossorigin="anonymous"></script>
  @endif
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
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
        <a href="{{ route('shelf') }}" class="{{ request()->routeIs('shelf') ? 'active' : '' }}">My Shelf</a>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Bar Games<span class="tag">{{ \App\Models\Game::count() }}</span></a>
        <a href="{{ route('discover') }}" class="{{ request()->routeIs('discover') ? 'active' : '' }}">Discover</a>
      </nav>

      <div class="sp-navright">
        @auth
          <a href="{{ route('specs.create') }}" class="sp-btn velvet">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
            New Spec
          </a>

          <button class="sp-icon-btn sp-theme-icon js-theme-toggle" title="Toggle theme" aria-label="Toggle theme">
            <span class="js-theme-ico" aria-hidden="true"></span>
          </button>

          <div class="sp-account" x-data="{ open:false, isMobile: window.innerWidth < 1024 }"
               x-init="window.addEventListener('resize', () => isMobile = window.innerWidth < 1024)"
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
              <a href="{{ route('home') }}" class="sp-mnav">Home</a>
              <a href="{{ route('shelf') }}" class="sp-mnav">My Shelf</a>
              <a href="{{ route('dashboard') }}" class="sp-mnav">Bar Games</a>
              <a href="{{ route('discover') }}" class="sp-mnav">Discover</a>
              <button type="button" class="sp-mtheme js-theme-toggle" @click="open = false">
                <span class="js-theme-label">Dark mode</span>
                <span class="js-theme-ico" aria-hidden="true"></span>
              </button>
              <div class="sep sp-mnav"></div>
              @if(!auth()->user()->is_guest)
                <a href="{{ route('profile.edit') }}">Profile</a>
              @else
                <a href="{{ route('register') }}">Create Account</a>
              @endif
              <a href="{{ route('legal') }}">Legal</a>
              <form method="POST" action="{{ route('logout') }}">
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

  {{-- Main --}}
  {{ $slot }}

  {{-- Ad slot (near footer) — content pages only --}}
  @if ($showAd)
    <x-ad-slot />
  @endif

  {{-- Footer --}}
  <footer class="sp-footer">
    <div class="checkstrip"></div>
    <div class="sp-wrap">
      &copy; made with <span style="color:var(--sp-velvet)">&hearts;</span> by Jono Lane
      @guest
        · <a href="{{ route('privacy.policy') }}">Legal</a>
      @endguest
    </div>
  </footer>

  <x-toast />

  <script>
    // Theme toggle (vanilla — safe for back/forward cache). Shared by the nav icon
    // (desktop/tablet) and the dropdown item (phones).
    (function () {
      var SUN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
      var MOON = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
      function effective() {
        var c = document.documentElement.getAttribute('data-theme');
        return c ? c : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      }
      function updateUI() {
        var dark = effective() === 'dark';
        document.querySelectorAll('.js-theme-ico').forEach(function (e) { e.innerHTML = dark ? SUN : MOON; });
        document.querySelectorAll('.js-theme-label').forEach(function (e) { e.textContent = dark ? 'Light mode' : 'Dark mode'; });
      }
      function toggle() {
        var next = effective() === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('sp-theme', next); } catch (e) {}
        updateUI();
      }
      document.querySelectorAll('.js-theme-toggle').forEach(function (b) { b.addEventListener('click', toggle); });
      updateUI();
    })();
    // Dismiss app banner
    document.getElementById('sp-appbar-x')?.addEventListener('click', function () {
      document.getElementById('sp-appbar').style.display = 'none';
    });
  </script>

  <script>
    // Save/un-save without a page reload — updates the button + heart count in place
    // so the feed doesn't jump back to the top. Falls back to a normal submit on error.
    (function () {
      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form.js-save-form')) return;
        e.preventDefault();
        var btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
          body: new FormData(form),
          credentials: 'same-origin'
        })
          .then(function (r) { if (!r.ok) throw new Error('bad status'); return r.json(); })
          .then(function (data) {
            if (btn) { btn.disabled = false; btn.classList.toggle('is-saved', !!data.saved); }
            var card = form.closest('.sp-card');
            if (card) {
              var heart = card.querySelector('.sp-stats span');
              if (heart) heart.innerHTML = '&hearts; ' + data.saves_count;
            }
          })
          .catch(function () { if (btn) btn.disabled = false; form.submit(); });
      });
    })();
  </script>
</body>
</html>
