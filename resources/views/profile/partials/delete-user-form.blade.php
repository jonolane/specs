<section class="sp-panelbox">
    <h2 class="sp-ph2 sp-danger">{{ __('Delete account') }}</h2>
    <p class="sp-hint">{{ __('Once deleted, all of your specs and shelf are permanently removed. Download anything you want to keep first.') }}</p>

    <button type="button" class="sp-btn sp-btn-danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        {{ __('Delete account') }}
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6" style="background:var(--sp-surface); color:var(--sp-text);" data-turbo="false">
            @csrf
            @method('delete')

            <h2 class="sp-ph2">{{ __('Are you sure you want to delete your account?') }}</h2>

            <p class="sp-hint">
                {{ __('Once your account is deleted, all of its resources and data are permanently removed.') }}
                @if(auth()->user()->provider_name)
                    {{ __('This action cannot be undone.') }}
                @else
                    {{ __('Enter your password to confirm you want to permanently delete your account.') }}
                @endif
            </p>

            @unless(auth()->user()->provider_name)
                <label class="sp-fld" for="password" style="margin-top:6px;">
                    <span class="sr-only">{{ __('Password') }}</span>
                    <input id="password" class="sp-input" type="password" name="password" placeholder="{{ __('Password') }}" />
                </label>
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mb-3 -mt-2" />
            @endunless

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:18px;">
                <button type="button" class="sp-btn sp-btn-outline" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="sp-btn sp-btn-danger">
                    {{ __('Delete account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
