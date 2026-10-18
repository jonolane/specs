@php
  $metaTitle = '@'.$user->username.' · Specs';
  $metaDesc = ($user->bio ? $user->bio.' · ' : '').'Cocktail specs by @'.$user->username.' on Specs.';
@endphp
<x-app-layout :title="$metaTitle" :seo-description="$metaDesc">
  <div class="sp-profile">
    <div class="sp-pcover {{ $coverClass }}"></div>

    <div class="sp-wrap" style="padding-bottom:3rem;">
      <div class="sp-phead">
        <div class="sp-phead-row">
          <x-avatar :user="$user" :size="92" class="sp-pavatar" />
          <div class="sp-pacts">
            @auth
              @if ($isOwner)
                <a href="{{ route('profile.edit') }}" class="sp-btn sp-btn-outline">Edit profile</a>
              @elseif (config('specs.social'))
                <form method="POST" action="{{ route('users.follow', $user) }}" class="js-follow-form" data-turbo="false">
                  @csrf
                  <button type="submit" class="sp-btn sp-follow {{ $isFollowing ? 'is-following sp-btn-outline' : 'velvet' }}">
                    <span class="f-off">＋ Follow</span>
                    <span class="f-on"><span class="on-rest">✓ Following</span><span class="on-hover">✕ Unfollow</span></span>
                  </button>
                </form>
              @endif
            @else
              @if (config('specs.social'))
                <a href="{{ route('continue', ['action' => 'follow', 'id' => $user->id, 'return' => request()->getRequestUri()]) }}" class="sp-btn velvet">＋ Follow</a>
              @endif
            @endauth
          </div>
        </div>

        <h1 class="sp-pname sp-display">{{ $user->name }}</h1>
        <div class="sp-phandle">
          <span class="js-handle-text">{{ '@'.$user->username }}</span>
          @if ($followsYou)<span class="sp-pill">Follows you</span>@endif
          @if ($isFollowing && $followsYou)<span class="sp-pill brass">Friends</span>@endif
        </div>

        @if ($user->bio)
          <p class="sp-pbio" id="sp-pbio">{{ $user->bio }}</p>
        @endif

        <div class="sp-pstats">
          <span><b>{{ $stats['specs'] }}</b> {{ Str::plural('spec', $stats['specs']) }}</span>
          <a href="{{ route('users.followers', $user->username) }}" class="sp-statlink"><b class="js-followers-count">{{ $stats['followers'] }}</b> {{ Str::plural('follower', $stats['followers']) }}</a>
          <a href="{{ route('users.following', $user->username) }}" class="sp-statlink"><b>{{ $stats['following'] }}</b> following</a>
          <span><b>{{ $stats['saves'] }}</b> {{ Str::plural('save', $stats['saves']) }}</span>
        </div>
      </div>

      @if ($showPrompt)
        @include('partials._profile-prompt')
      @endif

      <section class="sp-feed" style="margin-top:22px;">
        @forelse ($specs as $spec)
          @include('partials._spec-card', ['spec' => $spec])
        @empty
          <p style="color:var(--sp-text-3);grid-column:1/-1;">
            {{ $isOwner ? "You haven't posted any specs yet." : '@'.$user->username.' hasn’t posted any public specs yet.' }}
          </p>
        @endforelse
      </section>

      @if ($specs->hasPages())
        <div style="margin-top:1.5rem;">{{ $specs->links() }}</div>
      @endif
    </div>
  </div>
</x-app-layout>
