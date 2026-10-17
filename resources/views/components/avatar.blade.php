@props(['user', 'size' => 32])
{{-- Reusable avatar: Google/OAuth image if present, else the initial-letter fallback (zero storage). --}}
<span {{ $attributes->merge(['class' => 'sp-avatar']) }}
      style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(12, (int) round($size * 0.42)) }}px;">
  @if ($user?->avatar)
    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" />
  @else
    {{ strtoupper(substr($user->name ?? '?', 0, 1)) }}
  @endif
</span>
