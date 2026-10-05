{{-- STUB VIEW — theme-aware. The full "Library" design is the home feed / a future artifact. --}}
<x-app-layout>
  <div class="sp-wrap sp-page" style="max-width:900px; padding-top:2rem; padding-bottom:3rem;">
    <h1 class="sp-h1" style="font-size:1.9rem; margin-bottom:.5rem;">The Library{{ $category ? ' · '.$category : '' }}</h1>

    @if (!empty($q))
      <p class="sp-muted" style="margin-bottom:1rem;">
        {{ $specs->total() }} result{{ $specs->total() === 1 ? '' : 's' }} for &ldquo;{{ $q }}&rdquo;
        · <a href="{{ route('specs.index') }}" class="sp-link">Clear</a>
      </p>
    @endif

    @auth
      <p style="margin-bottom:1rem;"><a href="{{ route('specs.create') }}" class="sp-link">＋ New Spec</a></p>
    @endauth

    @forelse ($specs as $spec)
      <div class="sp-row" style="margin-bottom:.6rem;">
        <div>
          <a href="{{ route('specs.show', $spec) }}" style="color:var(--sp-text); font-size:1.05rem;">{{ $spec->title }}</a>
          <div class="sp-muted" style="font-size:.85rem;">{{ '@'.($spec->user->username ?? 'unknown') }} · {{ $spec->category ?? 'Uncategorized' }}</div>
        </div>
        <span class="sp-muted" style="font-size:.85rem;">&hearts; {{ $spec->saves_count }}</span>
      </div>
    @empty
      <p class="sp-muted">{{ !empty($q) ? 'No specs match your search.' : 'No public specs yet.' }}</p>
    @endforelse

    <div style="margin-top:1rem;">{{ $specs->links() }}</div>
  </div>
</x-app-layout>
