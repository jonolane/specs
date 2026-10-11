<x-guest-layout>
    <div class="sp-brand">Specs<span class="dot">.</span></div>
    <div class="sp-tagline">Choose a new password</div>

    <div class="sp-panelbox">
        <form method="POST" action="{{ route('password.store') }}" data-turbo="false">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <label class="sp-fld" for="email">
                <span>Email</span>
                <input id="email" class="sp-input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" />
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

            <button type="submit" class="sp-btn velvet sp-btn-block">{{ __('Reset password') }}</button>
        </form>
    </div>
</x-guest-layout>
