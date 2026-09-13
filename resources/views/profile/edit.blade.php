<x-app-layout>
    @if (session('toast'))
        <div x-data x-init="setTimeout(() => $dispatch('toast', { message: '{{ session('toast') }}', key: '{{ now()->timestamp }}' }), 300)"></div>
    @endif

    <div class="sp-content">
        <div class="sp-wrap" style="max-width:640px;">
            <h1 class="sp-ptitle">Profile</h1>
            <p class="sp-psub">Manage your account details.</p>

            <div class="sp-stack">
                @include('profile.partials.update-profile-information-form')

                @unless(auth()->user()->provider_name)
                    @include('profile.partials.update-password-form')
                @endunless

                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
