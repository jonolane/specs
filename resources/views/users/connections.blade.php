<x-app-layout :title="$title.' · @'.$user->username">
  <div class="sp-wrap" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
    <p><a href="{{ route('users.show', $user->username) }}" class="sp-link">&larr; {{ '@'.$user->username }}</a></p>
    <h1 class="sp-h1 sp-display" style="font-size:1.6rem; margin-bottom:1.25rem;">{{ $title }}</h1>

    @forelse ($people as $person)
      <div class="sp-conn">
        <a href="{{ route('users.show', $person->username) }}" class="sp-conn-main">
          <x-avatar :user="$person" :size="44" />
          <span class="sp-conn-meta">
            <span class="sp-conn-name">{{ $person->name }}</span>
            <span class="sp-conn-handle">{{ '@'.$person->username }}</span>
          </span>
        </a>
        @auth
          @if ($person->id !== auth()->id())
            @php $isF = in_array($person->id, $followingIds); @endphp
            <form method="POST" action="{{ route('users.follow', $person) }}" class="js-follow-form" data-turbo="false">
              @csrf
              <button type="submit" class="sp-btn sp-follow sp-btn-sm {{ $isF ? 'is-following sp-btn-outline' : 'velvet' }}">
                <span class="f-off">＋ Follow</span>
                <span class="f-on"><span class="on-rest">✓ Following</span><span class="on-hover">✕ Unfollow</span></span>
              </button>
            </form>
          @endif
        @endauth
      </div>
    @empty
      <p class="sp-muted">{{ $title === 'Followers' ? 'No followers yet.' : 'Not following anyone yet.' }}</p>
    @endforelse

    @if ($people->hasPages())
      <div style="margin-top:1.5rem;">{{ $people->links() }}</div>
    @endif
  </div>
</x-app-layout>
