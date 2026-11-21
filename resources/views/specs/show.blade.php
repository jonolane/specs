{{-- STUB VIEW — theme-aware. Final "View Spec" design to be ported from an artifact. --}}
@php
  $__ings = $spec->ingredients->map(fn ($i) => trim($i->formatted_amount.' '.$i->display_name))->filter()->take(6)->implode(', ');
  $metaTitle = $spec->title.' · Specs';
  $metaDesc = $__ings !== ''
    ? $spec->title.' — '.$__ings.'.'
    : 'A cocktail spec on Specs by @'.($spec->user->username ?? 'someone').'.';
@endphp
<x-app-layout :title="$metaTitle" :seo-description="$metaDesc" :og-image-url="$ogImageUrl ?? null">
  @push('head')
    <script type="application/ld+json">{!! json_encode($spec->structuredData(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @endpush
  <div class="sp-wrap sp-page" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
    <p><a href="{{ route('specs.index') }}" class="sp-link">&larr; The Library</a></p>

    @php $heroImg = $spec->imageUrl(); @endphp
    @if ($heroImg)
      <div class="sp-spec-hero"><img src="{{ $heroImg }}" alt="{{ $spec->title }}"></div>
    @elseif (auth()->id() === $spec->user_id)
      {{-- Owner-only nudge on a photo-less spec (viewers see nothing). Taps through to edit to add one. --}}
      <a href="{{ route('specs.edit', $spec) }}" class="sp-addphoto">
        <div>
          <span class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L19 6h0a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="12.5" r="3.2"/></svg></span>
          <h4>Add a photo of your {{ $spec->title }}</h4>
          <p>Show people what it looks like — it's the first thing they'll see.</p>
          <span class="sp-btn velvet" style="pointer-events:none;">Add photo</span>
          <span class="sp-addphoto-skip">or skip — a glass icon is shown until you do</span>
        </div>
      </a>
    @endif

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

    {{-- Consolidated actions: Save · Share · ⋯ . "Share" opens a sheet offering the public link (card via
         text) or the in-app send; quieter actions live in the ⋯ menu. --}}
    <div class="sp-specactions" style="margin-top:1.25rem;"
         data-url="{{ route('share.show', $spec->share_token) }}"
         data-card="{{ $ogImageUrl ?? $spec->shareCardUrl() }}"
         data-title="{{ $spec->title }}"
         data-id="{{ $spec->id }}"
         data-can-send="{{ (auth()->check() && config('specs.social')) ? '1' : '0' }}"
         x-data="{ moreOpen:false, menuStyle:'', share:false, mode:'choose', copied:false, cardLoaded:false, url:'', card:'', title:'', id:null, canSend:false,
            init(){ var d=this.$el.dataset; this.url=d.url; this.card=d.card; this.title=d.title; this.id=d.id; this.canSend=d.canSend==='1';
              this.$watch('share', v=>{ document.documentElement.classList.toggle('sp-scroll-lock',v); document.body.classList.toggle('sp-scroll-lock',v); }); },
            openMenu(){ var b=this.$refs.moreBtn.getBoundingClientRect(), mw=210, mh=170;
              var left=Math.max(12, Math.min(b.left, window.innerWidth-mw-12));
              var top=(window.innerHeight-b.bottom > mh+16) ? b.bottom+6 : Math.max(12, b.top-mh-6);
              this.menuStyle='top:'+top+'px; left:'+left+'px;'; this.moreOpen=true; },
            openShare(){ this.mode=this.canSend?'choose':'link'; this.share=true; },
            copy(){ try{ navigator.clipboard.writeText(this.url); this.copied=true; setTimeout(()=>{this.copied=false},1500);}catch(e){} },
            nativeShare(){ if(navigator.share){ navigator.share({title:this.title,url:this.url}).then(()=>{ this.share=false; }).catch(()=>{}); } else { this.copy(); } },
            sendInApp(){ this.share=false; window.dispatchEvent(new CustomEvent('send-spec',{detail:{id:this.id,title:this.title}})); } }">
      <div style="display:flex; gap:.6rem; align-items:center; flex-wrap:wrap;">
        @auth
          <form method="POST" action="{{ route('specs.save', $spec) }}">
            @csrf
            @if ($isSaved ?? false)
              <button type="submit" class="sp-btn sp-btn-outline" style="color:var(--sp-green); border-color:var(--sp-green);">✓ On your shelf · Remove</button>
            @else
              <button type="submit" class="sp-btn sp-btn-outline">＋ Add to shelf</button>
            @endif
          </form>
          <button type="button" class="sp-btn sp-btn-outline" @click="openShare()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v14"/></svg>
            Share
          </button>
          @if ($spec->canBeManagedBy(auth()->user()))
            {{-- Owner has 3 overflow actions → group them under ⋯ (teleported: popover on desktop, bottom sheet on phones). --}}
            <button type="button" x-ref="moreBtn" class="sp-btn sp-btn-outline" style="padding:.6rem .7rem;" @click="openMenu()" aria-label="More actions">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
            </button>
            <template x-teleport="body">
              <div class="sp-amenu-scrim" :class="{ 'is-open': moreOpen }" @click="moreOpen=false" @keydown.escape.window="moreOpen=false" @scroll.window="moreOpen=false" @resize.window="moreOpen=false">
                <div class="sp-amenu" :style="menuStyle" @click.stop>
                  <a href="{{ route('specs.create', ['from' => $spec->id]) }}">⎇ Start from this</a>
                  <a href="{{ route('specs.edit', $spec) }}">Edit</a>
                  <div class="sep"></div>
                  <button type="button" class="del" @click="moreOpen=false; $dispatch('open-modal', 'confirm-spec-deletion')">Delete</button>
                </div>
              </div>
            </template>
          @else
            {{-- Non-owner has only one extra action → show it plainly instead of hiding it behind ⋯. --}}
            <a href="{{ route('specs.create', ['from' => $spec->id]) }}" class="sp-btn sp-btn-outline">⎇ Start from this</a>
          @endif
        @else
          <a href="{{ route('continue', ['action' => 'save', 'id' => $spec->id, 'return' => request()->getRequestUri()]) }}" class="sp-btn velvet">＋ Add to shelf</a>
          <button type="button" class="sp-btn sp-btn-outline" @click="openShare()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v14"/></svg>
            Share
          </button>
        @endauth
      </div>

      {{-- Share sheet --}}
      <div class="sp-modal-overlay" :class="{ 'is-open': share }" x-cloak @keydown.escape.window="share=false">
        <div class="sp-modal-backdrop" @click="share=false" x-show="share"
             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
        <div class="sp-modal-card" @click.stop x-show="share"
             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95">
          <div class="sp-modal-head">
            <h3>Share <span x-text="title"></span></h3>
            <button type="button" class="sp-finish-x" @click="share=false" aria-label="Close">✕</button>
          </div>

          <div x-show="mode==='choose'">
            <button type="button" class="sp-sharechoice" @click="sendInApp()">
              <span class="ic send"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h14l-6 8v7"/><path d="M8 21h8"/></svg></span>
              <span><span class="ct">Send in Specs</span><br><span class="cs">To people you follow</span></span>
              <svg class="chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <button type="button" class="sp-sharechoice" @click="mode='link'">
              <span class="ic link"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v14"/></svg></span>
              <span><span class="ct">Share link</span><br><span class="cs">Anyone can open — no account needed</span></span>
              <svg class="chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </button>
          </div>

          <div x-show="mode==='link'">
            <button type="button" class="sp-shareback" x-show="canSend" @click="mode='choose'">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg> Back
            </button>
            <div class="sp-sharecard" :class="{ 'is-loaded': cardLoaded }">
              {{-- x-on:load / x-on:error (not @error — that collides with Blade's @error directive) --}}
              <img :src="card" alt="" x-on:load="cardLoaded=true" x-on:error="cardLoaded=true">
            </div>
            <div class="sp-sharelinkrow">
              <input type="text" :value="url" readonly @focus="$event.target.select()">
              <button type="button" class="sp-btn sp-btn-outline" @click="copy()" x-text="copied ? 'Copied' : 'Copy'"></button>
            </div>
            <button type="button" class="sp-btn velvet sp-btn-block" @click="nativeShare()">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v14"/></svg>
              Share
            </button>
            <p class="sp-hint" style="margin-top:.7rem;">Anyone with the link can view this spec — no account needed.</p>
          </div>
        </div>
      </div>
    </div>

    @auth
      @if ($spec->canBeManagedBy(auth()->user()))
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
