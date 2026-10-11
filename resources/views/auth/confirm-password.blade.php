<x-guest-layout>
    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Confirm your password</div>

    <div class="sp-panelbox">
        <p class="sp-hint" style="margin-bottom:16px;">
            {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
        </p>

        <form method="POST" action="{{ route('password.confirm') }}" data-turbo="false">
            @csrf

            <label class="sp-fld" for="password">
                <span>Password</span>
                <input id="password" class="sp-input" type="password" name="password" required autocomplete="current-password" autofocus />
            </label>
            <x-input-error :messages="$errors->get('password')" class="mb-3 -mt-2" />

            <button type="submit" class="sp-btn velvet sp-btn-block">{{ __('Confirm') }}</button>
        </form>
    </div>
</x-guest-layout>
