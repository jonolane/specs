{{-- STUB VIEW — My Shelf, theme-aware. Full design to be ported from an artifact later. --}}
<x-app-layout>
  <div class="sp-wrap sp-page" style="max-width:800px; padding-top:2rem; padding-bottom:3rem;">
    <h1 class="sp-h1" style="font-size:1.9rem; margin-bottom:1.5rem;">My Shelf</h1>

    <h2 class="sp-h1" style="font-size:1.15rem; margin-bottom:.5rem;">My Specs</h2>
    @forelse ($mine as $spec)
      <div class="sp-row" style="margin-bottom:.5rem;">
        <a href="{{ route('specs.show', $spec) }}" style="color:var(--sp-text);">{{ $spec->title }}</a>
        <span class="sp-muted" style="font-size:.8rem;">{{ $spec->is_public ? 'Public' : 'Private' }} · &hearts; {{ $spec->saves_count }}</span>
      </div>
    @empty
      <p class="sp-muted" style="margin-bottom:1rem;">You haven't created any specs yet. <a href="{{ route('specs.create') }}" class="sp-link">New Spec →</a></p>
    @endforelse

    <h2 class="sp-h1" style="font-size:1.15rem; margin:2rem 0 .5rem;">Saved</h2>
    @forelse ($saved as $spec)
      <div class="sp-row" style="margin-bottom:.5rem;">
        <a href="{{ route('specs.show', $spec) }}" style="color:var(--sp-text);">{{ $spec->title }}</a>
        <span class="sp-muted" style="font-size:.8rem;">{{ '@'.($spec->user->username ?? 'unknown') }}</span>
      </div>
    @empty
      <p class="sp-muted">No saved specs yet. <a href="{{ route('specs.index') }}" class="sp-link">Browse the library →</a></p>
    @endforelse
  </div>
</x-app-layout>
