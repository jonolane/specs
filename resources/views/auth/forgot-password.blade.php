<x-guest-layout>
    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Reset your password</div>

    <div class="sp-panelbox">
        <p class="sp-hint" style="margin-bottom:16px;">
            {{ __('Forgot your password? No problem. Tell us your email and we will send a reset link so you can choose a new one.') }}
        </p>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" data-turbo="false">
            @csrf

            <label class="sp-fld" for="email">
                <span>Email</span>
                <input id="email" class="sp-input" type="email" name="email" value="{{ old('email') }}" required autofocus />
            </label>
            <x-input-error :messages="$errors->get('email')" class="mb-3 -mt-2" />

            <button type="submit" class="sp-btn velvet sp-btn-block">{{ __('Email password reset link') }}</button>
        </form>
    </div>

    <p class="sp-authfoot"><a href="{{ route('login') }}" class="sp-link">Back to log in</a></p>
</x-guest-layout>
