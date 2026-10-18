{{-- Contextual banner on the auth screens — tells the user why they were sent here (pending
     follow/save intent, or an invite) and adapts its copy to the page it's on (log in vs. create
     account). Reads the session (doesn't consume it), so it persists across the login→register hop
     and the OAuth round-trip; CompletesAuthFlow pulls/consumes it after auth, and the
     ForgetStaleAuthContext middleware clears it the moment a guest leaves the auth funnel. --}}
@php
  $__intent  = session('auth_intent');
  $__inviter = session('invited_by') ? \App\Models\User::find(session('invited_by')) : null;

  // Resolve the context: which action, who it's about, and what to show in the circular slot
  // (a person's avatar for follow/invite, the spec's own visual for save).
  $__action = null;        // 'follow' | 'save' | 'invite'
  $__who = null;           // '@handle' for follow/invite
  $__avatarUser = null;    // person avatar (follow / invite)
  $__spec = null;          // the spec being saved (save)

  if ($__inviter) {
      $__action = 'invite';
      $__who = '@'.$__inviter->username;
      $__avatarUser = $__inviter;
  } elseif ($__intent) {
      if (($__intent['action'] ?? null) === 'follow') {
          $__action = 'follow';
          $__t = \App\Models\User::find($__intent['id'] ?? null);
          $__avatarUser = $__t;
          $__who = $__t ? '@'.$__t->username : (! empty($__intent['label']) ? '@'.$__intent['label'] : null);
      } elseif (($__intent['action'] ?? null) === 'save') {
          $__action = 'save';
          $__spec = \App\Models\Spec::find($__intent['id'] ?? null);
      }
  }

  $__isRegister = request()->routeIs('register');
@endphp

@if ($__action)
  <div class="sp-authctx">
    @if ($__action === 'save')
      {{-- The spec's own visual: glassware line-icon for now; real spec images will slot in here later. --}}
      <span class="sp-authctx-ico" aria-hidden="true">
        <x-glass-icon :glass="$__spec?->glass" :size="20" />
      </span>
    @elseif ($__avatarUser)
      <x-avatar :user="$__avatarUser" :size="38" class="sp-authctx-av" />
    @else
      <span class="sp-authctx-ico" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.29 1.51 4.04 3 5.5l7 7Z"/></svg>
      </span>
    @endif
    <span class="sp-authctx-txt">
      <span class="sp-authctx-lead">
        @if ($__isRegister)
          @if ($__action === 'follow')
            Create an account to follow <span class="hl">{{ $__who }}</span>
          @elseif ($__action === 'save')
            Create an account to save this spec to your shelf
          @else
            Create an account to become friends with <span class="hl">{{ $__who }}</span>
          @endif
        @else
          @if ($__action === 'follow')
            Log in to follow <span class="hl">{{ $__who }}</span>
          @elseif ($__action === 'save')
            Log in to save this spec to your shelf
          @else
            Log in to become friends with <span class="hl">{{ $__who }}</span>
          @endif
        @endif
      </span>
      <span class="sp-authctx-sub">
        @if ($__isRegister)
          Already have an account? <a href="{{ route('login') }}" class="sp-authctx-link">Log in</a>
        @else
          New to Specs? <a href="{{ route('register') }}" class="sp-authctx-link">Create an account</a>
        @endif
      </span>
    </span>
  </div>
@endif
