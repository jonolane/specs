<section class="sp-panelbox">
    <h2 class="sp-ph2">{{ __('Update password') }}</h2>
    <p class="sp-hint">{{ __('Use a long, random password to keep your account secure.') }}</p>

    <form method="post" action="{{ route('password.update') }}" data-turbo="false">
        @csrf
        @method('put')

        <label class="sp-fld" for="update_password_current_password">
            <span>{{ __('Current password') }}</span>
            <input id="update_password_current_password" class="sp-input" type="password" name="current_password" autocomplete="current-password" />
        </label>
        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="update_password_password">
            <span>{{ __('New password') }}</span>
            <input id="update_password_password" class="sp-input" type="password" name="password" autocomplete="new-password" />
        </label>
        <x-input-error :messages="$errors->updatePassword->get('password')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="update_password_password_confirmation">
            <span>{{ __('Confirm password') }}</span>
            <input id="update_password_password_confirmation" class="sp-input" type="password" name="password_confirmation" autocomplete="new-password" />
        </label>
        <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mb-3 -mt-2" />

        <div style="display:flex; align-items:center; gap:14px;">
            <button type="submit" class="sp-btn velvet">{{ __('Save') }}</button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                   class="sp-hint" style="margin:0;">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
