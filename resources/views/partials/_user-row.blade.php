{{-- A single person row (avatar + name + handle + bio + follow). Expects $person; optionally
     $followingIds in scope for the follow-state. Reused by Discover + followers/following lists. --}}
@php $__isF = in_array($person->id, $followingIds ?? []); @endphp
<div class="sp-conn">
  <a href="{{ route('users.show', $person->username) }}" class="sp-conn-main">
    <x-avatar :user="$person" :size="46" />
    <span class="sp-conn-meta">
      <span class="sp-conn-name">{{ $person->name }}</span>
      <span class="sp-conn-handle">{{ '@'.$person->username }}</span>
      @if ($person->bio)<span class="sp-conn-bio">{{ $person->bio }}</span>@endif
    </span>
  </a>
  @auth
    @if ($person->id !== auth()->id())
      <form method="POST" action="{{ route('users.follow', $person) }}" class="js-follow-form" data-turbo="false">
        @csrf
        <button type="submit" class="sp-btn sp-follow sp-btn-sm {{ $__isF ? 'is-following sp-btn-outline' : 'velvet' }}">
          <span class="f-off">＋ Follow</span>
          <span class="f-on"><span class="on-rest">✓ Following</span><span class="on-hover">✕ Unfollow</span></span>
        </button>
      </form>
    @endif
  @else
    <a href="{{ route('continue', ['action' => 'follow', 'id' => $person->id, 'return' => request()->getRequestUri()]) }}" class="sp-btn sp-btn-sm velvet">＋ Follow</a>
  @endauth
</div>
