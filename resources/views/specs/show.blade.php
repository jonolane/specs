{{-- STUB VIEW — theme-aware. Final "View Spec" design to be ported from an artifact. --}}
<x-app-layout>
  <div class="sp-wrap sp-page" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
    <p><a href="{{ route('specs.index') }}" class="sp-link">&larr; The Library</a></p>

    <h1 class="sp-h1" style="font-size:1.9rem;">{{ $spec->title }}</h1>
    <div class="sp-muted" style="font-size:.9rem; margin-bottom:1rem;">
      {{ '@'.($spec->user->name ?? 'unknown') }}
      @if ($spec->glass) · {{ $spec->glass }} @endif
      @if ($spec->category) · {{ $spec->category }} @endif
      @unless ($spec->is_public) · <span style="color:var(--sp-brass);">Private</span> @endunless
    </div>

    <div class="sp-panelbox">
      <span class="sp-label">Ingredients</span>
      <ul style="margin:.5rem 0 0; padding-left:1.1rem;">
        @foreach ($spec->ingredients as $ing)
          <li><span class="sp-mono" style="color:var(--sp-brass);">{{ $ing->measure }}</span> {{ $ing->name }}</li>
        @endforeach
      </ul>

      @if ($spec->method)<p style="margin-top:1rem;"><span class="sp-label">Method</span><br>{{ $spec->method }}</p>@endif
      @if ($spec->garnish)<p style="margin-top:.75rem;"><span class="sp-label">Garnish</span><br>{{ $spec->garnish }}</p>@endif
      @if ($spec->notes)<p style="margin-top:.75rem;"><span class="sp-label">Notes</span><br>{{ $spec->notes }}</p>@endif

      <p class="sp-muted" style="margin-top:1rem;">&hearts; {{ $spec->saves_count }} saves</p>
    </div>

    <div style="margin-top:1.25rem; display:flex; gap:.75rem; align-items:center;">
      @auth
        <form method="POST" action="{{ route('specs.save', $spec) }}">
          @csrf
          <button type="submit" class="sp-btn" style="border-color:var(--sp-border); color:var(--sp-text-2);">＋ Save to shelf</button>
        </form>
        @if (auth()->id() === $spec->user_id)
          <a href="{{ route('specs.edit', $spec) }}" class="sp-btn" style="border-color:var(--sp-border); color:var(--sp-text-2);">Edit</a>
          <form method="POST" action="{{ route('specs.destroy', $spec) }}" onsubmit="return confirm('Delete this spec?')">
            @csrf @method('DELETE')
            <button type="submit" class="sp-btn" style="border-color:var(--sp-border); color:var(--sp-velvet);">Delete</button>
          </form>
        @endif
      @else
        <a href="{{ route('login') }}" class="sp-btn velvet">＋ Save to shelf</a>
      @endauth
    </div>
  </div>
</x-app-layout>
