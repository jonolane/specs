<x-guest-layout
    :title="$inviter->name.' invited you to Specs'"
    :seo-description="'Join '.$inviter->name.' (@'.$inviter->username.') on Specs — a living library of cocktail specs from real people. Sign up and you\'ll be friends right away.'">

  <div class="sp-brand">Specs<span class="dot">.</span></div>
  <div class="sp-tagline">You've been invited to the bar</div>

  <div class="sp-invitecard">
    <div class="sp-pcover {{ $coverClass }}"></div>

    <div class="sp-invitecard-body">
      <x-avatar :user="$inviter" :size="72" class="sp-invite-av" />
      <h1 class="sp-invite-h"><b>{{ $inviter->name }}</b> invited you to Specs</h1>
      <div class="sp-invite-handle">{{ '@'.$inviter->username }}</div>
      <p class="sp-invite-pitch">A living library of cocktail specs from real people. Join and you'll be friends with {{ $inviter->name }} right away — start swapping recipes in a tap.</p>

      <a href="{{ route('oauth.redirect', ['provider' => 'google']) }}" class="sp-btn velvet sp-btn-block" data-turbo="false">Continue with Google</a>
      <a href="{{ route('register') }}" class="sp-btn sp-btn-outline sp-btn-block" data-turbo="false" style="margin-top:9px;">Create account with email</a>

      <div class="sp-invite-foot">Already have an account? <a href="{{ route('login') }}" class="sp-link">Log in</a></div>
    </div>
  </div>
</x-guest-layout>
