{{-- Reusable spec card (used on the public profile grid; home/drinks keep their own for now).
     Expects $spec; optionally $savedIds in scope for the save button's initial state. --}}
@php
  $__strip = ['var(--sp-velvet)', 'var(--sp-green-solid)', 'var(--sp-brass)'][$spec->id % 3];
  $__saved = in_array($spec->id, $savedIds ?? []);
  $__showCat = config('specs.show_category');
@endphp
<article class="sp-card" data-cat="{{ $spec->category }}" data-tags="{{ implode('|', $spec->tags ?? []) }}">
  <div class="sp-cardstrip" style="background-image:repeating-conic-gradient({{ $__strip }} 0% 25%, transparent 0% 50%);background-size:20px 20px;"></div>
  <div class="sp-cardtop">
    <span class="sp-cat">{{ $__showCat ? ($spec->category ?? 'Spec') : (!empty($spec->tags) ? $spec->tags[0] : 'Spec') }}</span>
    @unless ($spec->is_public)<span style="font-size:11px;color:var(--sp-brass);font-weight:700;">Private</span>@endunless
  </div>
  <div>
    <a href="{{ route('specs.show', $spec) }}" class="sp-cname">{{ $spec->title }}</a>
    <div class="sp-byline">
      <x-user-link :user="$spec->user" />
      <span class="sep">·</span>
      <span style="display:inline-flex;align-items:center;gap:5px;color:var(--sp-text-3);"><x-glass-icon :glass="$spec->glass" :size="12" /> {{ $spec->glass ?? '—' }}</span>
    </div>
  </div>
  <div class="sp-specrows">
    @foreach ($spec->ingredients->take(4) as $ing)
      <div class="m">{{ $ing->formatted_amount }}</div><div class="i">{{ $ing->display_name }}</div>
    @endforeach
  </div>
  <div class="sp-method{{ ($spec->method || $spec->garnish) ? ' has-content' : '' }}">
    @if ($spec->method)<span><b>Method</b>{{ $spec->method }}</span>@endif
    @if ($spec->garnish)<span><b>Garnish</b>{{ $spec->garnish }}</span>@endif
  </div>
  <div class="sp-cardfoot sp-foot-top">
    <div class="sp-stats"><span>&hearts; {{ $spec->saves_count }}</span></div>
  </div>
  <div class="sp-cardfoot">
    @auth
      <form method="POST" action="{{ route('specs.save', $spec) }}" style="width:100%;" class="js-save-form" data-turbo="false">
        @csrf
        <button type="submit" class="sp-save {{ $__saved ? 'is-saved' : '' }}">
          <span class="lbl-off">＋ Add to shelf</span>
          <span class="lbl-on"><span class="on-rest">✓ On your shelf</span><span class="on-hover">✕ Remove from shelf</span></span>
        </button>
      </form>
    @else
      <a href="{{ route('login') }}" class="sp-save">＋ Add to shelf</a>
    @endauth
  </div>
</article>
