<x-guest-layout>
    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Create your account — keep your specs forever</div>

    @include('partials._auth-context')

    <div class="sp-panelbox">
        <form method="POST" action="{{ route('register') }}" data-turbo="false">
            @csrf

            <label class="sp-fld" for="name">
                <span>Name</span>
                <input id="name" class="sp-input" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" />
            </label>
            <x-input-error :messages="$errors->get('name')" class="mb-3 -mt-2" />

            <label class="sp-fld" for="email">
                <span>Email</span>
                <input id="email" class="sp-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
            </label>
            <x-input-error :messages="$errors->get('email')" class="mb-3 -mt-2" />

            <label class="sp-fld" for="password">
                <span>Password</span>
                <input id="password" class="sp-input" type="password" name="password" required autocomplete="new-password" />
            </label>
            <x-input-error :messages="$errors->get('password')" class="mb-3 -mt-2" />

            <label class="sp-fld" for="password_confirmation">
                <span>Confirm password</span>
                <input id="password_confirmation" class="sp-input" type="password" name="password_confirmation" required autocomplete="new-password" />
            </label>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mb-3 -mt-2" />

            <button type="submit" class="sp-btn velvet sp-btn-block">Create account</button>
        </form>

        <div class="sp-divider-or">or</div>

        <div class="sp-oauth">
            <a href="{{ route('oauth.redirect', ['provider' => 'google']) }}" class="sp-btn sp-btn-outline sp-btn-block" data-turbo="false">Sign up with Google</a>

            {{-- Facebook signup — enable once the Facebook app is configured in services.php
            <a href="{{ route('oauth.redirect', ['provider' => 'facebook']) }}" class="sp-btn sp-btn-outline sp-btn-block" data-turbo="false">Sign up with Facebook</a>
            --}}
        </div>
    </div>

    <p class="sp-authfoot">Already have an account? <a href="{{ route('login') }}" class="sp-link">Log in</a></p>
</x-guest-layout>
