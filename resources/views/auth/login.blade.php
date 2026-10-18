<x-guest-layout>
    @if (session('toast'))
        <div x-data x-init="setTimeout(() => $dispatch('toast', { message: '{{ session('toast') }}', key: '{{ now()->timestamp }}' }), 300)"></div>
    @endif

    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Welcome back to the bar</div>

    @include('partials._auth-context')

    <div class="sp-panelbox">
        <form method="POST" action="{{ route('login') }}" data-turbo="false">
            @csrf

            {{-- Always remember the user via Laravel's long-lived cookie --}}
            <input type="hidden" name="remember" value="1">

            <label class="sp-fld" for="email">
                <span>Email</span>
                <input id="email" class="sp-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
            </label>
            <x-input-error :messages="$errors->get('email')" class="mb-3 -mt-2" />

            <label class="sp-fld" for="password">
                <span>Password</span>
                <input id="password" class="sp-input" type="password" name="password" required autocomplete="current-password" />
            </label>
            <x-input-error :messages="$errors->get('password')" class="mb-3 -mt-2" />

            @if (Route::has('password.request'))
                <div style="display:flex; justify-content:flex-end; margin-bottom:16px;">
                    <a href="{{ route('password.request') }}" class="sp-link" style="font-size:13px;">Forgot password?</a>
                </div>
            @endif

            <button type="submit" class="sp-btn velvet sp-btn-block">Log in</button>
        </form>

        <div class="sp-divider-or">or</div>

        <div class="sp-oauth">
            <a href="{{ route('oauth.redirect', ['provider' => 'google']) }}" class="sp-btn sp-btn-outline sp-btn-block" data-turbo="false">Continue with Google</a>

            {{-- Facebook login — enable once the Facebook app is configured in services.php
            <a href="{{ route('oauth.redirect', ['provider' => 'facebook']) }}" class="sp-btn sp-btn-outline sp-btn-block" data-turbo="false">Continue with Facebook</a>
            --}}
        </div>

        <div class="sp-divider-or">or</div>

        <form method="POST" action="{{ route('guest.login') }}" class="m-0" data-turbo="false">
            @csrf
            <button type="submit" class="sp-btn sp-btn-outline sp-btn-block">Continue as guest</button>
        </form>

        <div class="sp-guest-note">
            🍸 <b>Heads up:</b> anything you create as a guest — your specs, your shelf, and any Bar&nbsp;Games — is removed <b>24 hours</b> after your guest account is created. Create a free account anytime to keep it forever.
        </div>
    </div>

    <p class="sp-authfoot">New to Specs? <a href="{{ route('register') }}" class="sp-link">Create an account</a></p>
</x-guest-layout>
