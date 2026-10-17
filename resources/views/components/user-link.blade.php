@props(['user'])
{{-- A clickable @handle → public profile. Falls back to plain text when the user has no handle
     or the social layer is off. Inside .sp-card it sits above the whole-card link (see .sp-userlink). --}}
@php $__handle = $user?->username; @endphp
@if ($__handle && config('specs.social'))
  <a href="{{ route('users.show', $__handle) }}" class="sp-userlink">{{ '@'.$__handle }}</a>
@else
  <span class="who">{{ '@'.($__handle ?? 'unknown') }}</span>
@endif
