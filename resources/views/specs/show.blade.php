{{-- STUB VIEW — theme-aware. Final "View Spec" design to be ported from an artifact. --}}
@php
  $__ings = $spec->ingredients->map(fn ($i) => trim($i->formatted_amount.' '.$i->display_name))->filter()->take(6)->implode(', ');
  $metaTitle = $spec->title.' · Specs';
  $metaDesc = $__ings !== ''
    ? $spec->title.' — '.$__ings.'.'
    : 'A cocktail spec on Specs by @'.($spec->user->username ?? 'someone').'.';
@endphp
<x-app-layout :title="$metaTitle" :seo-description="$metaDesc">
  <div class="sp-wrap sp-page" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
    <p><a href="{{ route('specs.index') }}" class="sp-link">&larr; The Library</a></p>

    <h1 class="sp-h1" style="font-size:1.9rem;">{{ $spec->title }}</h1>
    <div class="sp-muted" style="font-size:.9rem; margin-bottom:1rem;">
      <x-user-link :user="$spec->user" />
      @if ($spec->glass) · {{ $spec->glass }} @endif
      @if (config('specs.show_category') && $spec->category) · {{ $spec->category }} @endif
      @unless ($spec->is_public) · <span style="color:var(--sp-brass);">Private</span> @endunless
    </div>

    @if ($spec->drink && $spec->drink->specs_count > 1)
      <p style="margin:-.5rem 0 1rem;">
        <a href="{{ route('drinks.show', $spec->drink) }}" class="sp-link">
          One of {{ $spec->drink->specs_count }} {{ $spec->drink->name }} specs &rarr;
        </a>
      </p>
    @endif

    @if (config('specs.auto_tags') && !empty($spec->tags))
      <div class="sp-tags">
        @foreach ($spec->tags as $t)<span class="sp-tag">{{ $t }}</span>@endforeach
      </div>
    @endif

    <div class="sp-panelbox">
      <span class="sp-label">Ingredients</span>
      <div class="sp-ilist">
        @foreach ($spec->ingredients as $ing)
          <div class="amt"><span class="n">{{ $ing->amount_number }}</span>@if ($ing->unit_label)<span class="u">{{ $ing->unit_label }}</span>@endif</div>
          <div class="nm">{{ $ing->display_name }}</div>
        @endforeach
      </div>

      @if ($spec->method)<p style="margin-top:1rem;"><span class="sp-label">Method</span><br>{{ $spec->method }}</p>@endif
      @if ($spec->garnish)<p style="margin-top:.75rem;"><span class="sp-label">Garnish</span><br>{{ $spec->garnish }}</p>@endif
      @if ($spec->notes)<p style="margin-top:.75rem;"><span class="sp-label">Notes</span><br>{{ $spec->notes }}</p>@endif

      <p class="sp-muted" style="margin-top:1rem;">&hearts; {{ $spec->saves_count }} saves</p>
    </div>

    <div style="margin-top:1.25rem; display:flex; gap:.75rem; align-items:center; flex-wrap:wrap;">
      @auth
        <form method="POST" action="{{ route('specs.save', $spec) }}">
          @csrf
          @if ($isSaved ?? false)
            <button type="submit" class="sp-btn sp-btn-outline" style="color:var(--sp-green); border-color:var(--sp-green);">✓ On your shelf · Remove</button>
          @else
            <button type="submit" class="sp-btn sp-btn-outline">＋ Add to shelf</button>
          @endif
        </form>
        <a href="{{ route('specs.create', ['from' => $spec->id]) }}" class="sp-btn sp-btn-outline">⎇ Start from this</a>
        @if (config('specs.social'))
          <button type="button" class="sp-btn sp-btn-outline js-send-spec" data-spec-id="{{ $spec->id }}" data-spec-title="{{ $spec->title }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4.3 L10.2 6 L6.4 10.4 Z"/><path d="M6.4 10.4 L5 17"/><path d="M2.6 17.4 L7.4 16.6"/><path d="M21 4.3 L13.8 6 L17.6 10.4 Z"/><path d="M17.6 10.4 L19 17"/><path d="M16.6 16.6 L21.4 17.4"/><path d="M11.4 3.2 L12.2 5"/><path d="M13.6 3.4 L12.8 5"/></svg>
            Send
          </button>
        @endif
        @if (auth()->id() === $spec->user_id)
          <a href="{{ route('specs.edit', $spec) }}" class="sp-btn sp-btn-outline">Edit</a>
          <button type="button" class="sp-btn sp-btn-danger"
            x-data x-on:click="$dispatch('open-modal', 'confirm-spec-deletion')">Delete</button>
        @endif
      @else
        <a href="{{ route('continue', ['action' => 'save', 'id' => $spec->id, 'return' => request()->getRequestUri()]) }}" class="sp-btn velvet">＋ Add to shelf</a>
      @endauth
    </div>

    @auth
      @if (auth()->id() === $spec->user_id)
        <x-modal name="confirm-spec-deletion" focusable>
          <div class="p-6" style="background:var(--sp-surface); color:var(--sp-text);">
            <h2 class="sp-ph2">{{ __('Delete this spec?') }}</h2>
            <p class="sp-hint">{{ __('Are you sure you want to delete "' . $spec->title . '"? This action cannot be undone.') }}</p>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:18px;">
              <button type="button" class="sp-btn sp-btn-outline" x-on:click="$dispatch('close')">{{ __('Cancel') }}</button>
              <form method="POST" action="{{ route('specs.destroy', $spec) }}" class="m-0">
                @csrf @method('DELETE')
                <button type="submit" class="sp-btn sp-btn-danger">{{ __('Delete') }}</button>
              </form>
            </div>
          </div>
        </x-modal>
      @endif
    @endauth
  </div>
</x-app-layout>
