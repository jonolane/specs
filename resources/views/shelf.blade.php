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

    <div class="sp-shelf-sec">
      <h2>My Specs</h2>
      @if ($mine->isNotEmpty())<span class="sp-shelf-count">{{ $mine->count() }}</span>@endif
      <span class="sp-shelf-rule"></span>
    </div>
    @if ($mine->isNotEmpty())
      <div class="sp-shelf-list">
        @foreach ($mine as $spec)
          @php $sub = $spec->ingredients->take(3)->map(fn ($i) => $i->display_name)->filter()->implode(' · '); @endphp
          <div class="sp-shelf-row">
            <a href="{{ route('specs.show', $spec) }}" class="sp-shelf-stretch" aria-label="{{ $spec->title }}"></a>
            <x-glass-icon :glass="$spec->glass" :size="22" class="sp-shelf-glass" />
            <div class="sp-shelf-main">
              <div class="sp-shelf-title">{{ $spec->title }}</div>
              @if ($sub)<div class="sp-shelf-sub">{{ $sub }}</div>@endif
            </div>
            <div class="sp-shelf-meta">
              @if (! $spec->image_path)
                <span class="sp-shelf-photo js-shelf-photo" data-upload="{{ route('specs.photo', $spec) }}">
                  <label class="sp-shelf-addphoto" title="Add a photo">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L19 6h0a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="12.5" r="3.2"/></svg>
                    <span>Add photo</span>
                    <input type="file" accept="image/jpeg,image/png,image/webp" hidden>
                  </label>
                </span>
              @endif
              @if ($spec->is_public)
                <span class="sp-shelf-chip is-pub"><span class="sp-shelf-dot"></span>Public</span>
              @else
                <span class="sp-shelf-chip is-priv">Private</span>
              @endif
              <span class="sp-shelf-saves {{ $spec->saves_count > 0 ? 'has' : '' }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="{{ $spec->saves_count > 0 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.3 2 4.5 5.5 4.5c2 0 3.3 1.1 4.5 2.6 1.2-1.5 2.5-2.6 4.5-2.6 3.5 0 5.1 3.8 3.5 7.2C19.5 16.4 12 21 12 21z"/></svg>
                <span>{{ $spec->saves_count }}</span>
              </span>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="sp-empty" style="margin-bottom:1.75rem;">
        <span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h14l-7 8v7"/><path d="M8 21h8"/></svg></span>
        <h3>Your bar is empty</h3>
        <p>Create your first spec — a cocktail recipe worth remembering.</p>
        <a href="{{ route('specs.create') }}" class="sp-btn velvet">＋ New Spec</a>
      </div>
    @endif

    <div class="sp-shelf-sec">
      <h2>Saved</h2>
      @if ($saved->isNotEmpty())<span class="sp-shelf-count">{{ $saved->count() }}</span>@endif
      <span class="sp-shelf-rule"></span>
    </div>
    @if ($saved->isNotEmpty())
      <div class="sp-shelf-list">
        @foreach ($saved as $spec)
          @php $sub = $spec->ingredients->take(3)->map(fn ($i) => $i->display_name)->filter()->implode(' · '); @endphp
          <div class="sp-shelf-row">
            <a href="{{ route('specs.show', $spec) }}" class="sp-shelf-stretch" aria-label="{{ $spec->title }}"></a>
            <x-glass-icon :glass="$spec->glass" :size="22" class="sp-shelf-glass" />
            <div class="sp-shelf-main">
              <div class="sp-shelf-title">{{ $spec->title }}</div>
              @if ($sub)<div class="sp-shelf-sub">{{ $sub }}</div>@endif
            </div>
            <div class="sp-shelf-meta">
              <span class="sp-shelf-byline">
                <x-avatar :user="$spec->user" :size="22" />
                <x-user-link :user="$spec->user" />
              </span>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="sp-empty">
        <span class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.3 2 4.5 5.5 4.5c2 0 3.3 1.1 4.5 2.6 1.2-1.5 2.5-2.6 4.5-2.6 3.5 0 5.1 3.8 3.5 7.2C19.5 16.4 12 21 12 21z"/></svg></span>
        <h3>Nothing saved yet</h3>
        <p>Tap the heart on any spec to keep it on your shelf.</p>
        <a href="{{ route('specs.index') }}" class="sp-btn sp-btn-outline">Browse the Library →</a>
      </div>
    @endif
  </div>
</x-app-layout>
