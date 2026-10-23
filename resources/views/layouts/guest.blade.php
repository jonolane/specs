<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  {{-- Keep the current page until the next is fetched, then swap once — no preview flicker. --}}
  <meta name="turbo-cache-control" content="no-preview" />

  {{-- SEO / link previews — mirrors the app layout so invite links (/join/@handle) and the auth
       pages show a rich card when shared. URLs derive from the request, so no hardcoded host. --}}
  @php
    $seoTitle = $title ?? 'Specs — cocktail recipes from real people';
    $seoDesc  = $seoDescription ?? 'A living library of cocktail specs from real people — browse drinks, save your favorites, and share your own recipes.';
    $ogImage  = file_exists(public_path('images/og.png')) ? asset('images/og.png') : null;
    $ogDims   = $ogImage ? @getimagesize(public_path('images/og.png')) : null;
  @endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDesc }}">
  <link rel="canonical" href="{{ url()->current() }}">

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
</head>

<body class="sp-body min-h-screen">
  <x-loader-martini />

  <div class="sp-authwrap">
    <div class="sp-authcard sp-view">
      {{ $slot }}
    </div>
  </div>

  <x-toast />
</body>
</html>
