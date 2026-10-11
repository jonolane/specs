<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  {{-- Keep the current page until the next is fetched, then swap once — no preview flicker. --}}
  <meta name="turbo-cache-control" content="no-preview" />
  <title>{{ $title ?? 'Specs' }}</title>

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
