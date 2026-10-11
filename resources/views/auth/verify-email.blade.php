<x-guest-layout>
    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Verify your email</div>

    <div class="sp-panelbox">
        <p class="sp-hint" style="margin-bottom:16px;">
            {{ __("Thanks for signing up! Before getting started, please verify your email by clicking the link we just sent you. If you didn't get it, we'll gladly send another.") }}
        </p>

        @if (session('status') == 'verification-link-sent')
            <div class="sp-guest-note" style="margin-top:0; margin-bottom:16px;">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" data-turbo="false">
            @csrf
            <button type="submit" class="sp-btn velvet sp-btn-block">{{ __('Resend verification email') }}</button>
        </form>
    </div>

    <div class="sp-authfoot">
        <form method="POST" action="{{ route('logout') }}" class="m-0" data-turbo="false">
            @csrf
            <button type="submit" class="sp-link" style="background:none; border:0; cursor:pointer;">{{ __('Log out') }}</button>
        </form>
    </div>
</x-guest-layout>
