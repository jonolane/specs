<section class="sp-panelbox">
    <h2 class="sp-ph2">{{ __('Profile information') }}</h2>
    <p class="sp-hint">{{ __("Update your account's name and email address.") }}</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}" data-turbo="false">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" data-turbo="false">
        @csrf
        @method('patch')

        <label class="sp-fld" for="name">
            <span>{{ __('Name') }}</span>
            <input id="name" class="sp-input" type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" />
        </label>
        <x-input-error :messages="$errors->get('name')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="username">
            <span>{{ __('Username') }}</span>
            <input id="username" class="sp-input" type="text" name="username" value="{{ old('username', $user->username) }}" required autocomplete="off" />
        </label>
        <p class="sp-hint" style="margin:-8px 0 12px;">Your public handle, shown as <b>{{ '@'.($user->username ?? 'handle') }}</b> on your specs. Lowercase letters, numbers, and underscores.</p>
        <x-input-error :messages="$errors->get('username')" class="mb-3 -mt-2" />

        <label class="sp-fld" for="email">
            <span>{{ __('Email') }}</span>
            <input id="email" class="sp-input" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username" />
        </label>
        <x-input-error :messages="$errors->get('email')" class="mb-3 -mt-2" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="sp-hint" style="margin-bottom:12px;">
                {{ __('Your email address is unverified.') }}
                <button form="send-verification" class="sp-link" style="background:none; border:0; cursor:pointer;">
                    {{ __('Re-send the verification email.') }}
                </button>
            </p>

            @if (session('status') === 'verification-link-sent')
                <p class="sp-hint" style="color:var(--sp-green); margin-bottom:12px;">
                    {{ __('A new verification link has been sent to your email address.') }}
                </p>
            @endif
        @endif

        <button type="submit" class="sp-btn velvet">{{ __('Save') }}</button>
    </form>
</section>
