<x-app-layout :title="$title.' · @'.$user->username">
  <div class="sp-wrap" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
    <p><a href="{{ route('users.show', $user->username) }}" class="sp-link">&larr; {{ '@'.$user->username }}</a></p>
    <h1 class="sp-h1 sp-display" style="font-size:1.6rem; margin-bottom:1.25rem;">{{ $title }}</h1>

    @forelse ($people as $person)
      @include('partials._user-row', ['person' => $person])
    @empty
      <p class="sp-muted">{{ $title === 'Followers' ? 'No followers yet.' : 'Not following anyone yet.' }}</p>
    @endforelse

    @if ($people->hasPages())
      <div style="margin-top:1.5rem;">{{ $people->links() }}</div>
    @endif
  </div>
</x-app-layout>
