{{-- STUB VIEW — My Shelf, theme-aware. Full design to be ported from an artifact later. --}}
<x-app-layout>
  <div class="sp-wrap sp-page" style="max-width:800px; padding-top:2rem; padding-bottom:3rem;">
    <h1 class="sp-h1" style="font-size:1.9rem; margin-bottom:1.5rem;">My Shelf</h1>

    @if (config('specs.social'))
      <h2 class="sp-h1" style="font-size:1.15rem; margin-bottom:.75rem;">Sent to you</h2>
      @forelse ($received as $send)
        <div class="sp-inboxitem">
          <x-avatar :user="$send->sender" :size="40" />
          <div class="sp-inboxitem-body">
            <div class="sp-inboxitem-head">
              <x-user-link :user="$send->sender" /> sent you
              <a href="{{ route('specs.show', $send->spec) }}" class="sp-inboxitem-spec">{{ $send->spec->title }}</a>
              <span class="sp-muted" style="font-size:.78rem;">· {{ $send->created_at->diffForHumans() }}</span>
            </div>
            @if ($send->note)<div class="sp-inboxitem-note">&ldquo;{{ $send->note }}&rdquo;</div>@endif
          </div>
          @php $isSaved = in_array($send->spec_id, $savedIds); @endphp
          <form method="POST" action="{{ route('specs.save', $send->spec) }}" class="js-save-form" data-turbo="false" style="flex:none;">
            @csrf
            <button type="submit" class="sp-save {{ $isSaved ? 'is-saved' : '' }}" style="width:auto;">
              <span class="lbl-off">＋ Save</span>
              <span class="lbl-on"><span class="on-rest">✓ Saved</span><span class="on-hover">✕ Remove</span></span>
            </button>
          </form>
        </div>
      @empty
        <p class="sp-muted" style="margin-bottom:2rem;">Nothing yet — when a friend sends you a spec, it lands here.</p>
      @endforelse
      <div style="margin-bottom:2rem;"></div>
    @endif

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
        <span class="sp-muted" style="font-size:.8rem;"><x-user-link :user="$spec->user" /></span>
      </div>
    @empty
      <p class="sp-muted">No saved specs yet. <a href="{{ route('specs.index') }}" class="sp-link">Browse the library →</a></p>
    @endforelse
  </div>
</x-app-layout>
