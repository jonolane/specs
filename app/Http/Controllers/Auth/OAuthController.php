<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\CompletesAuthFlow;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class OAuthController extends Controller
{
    use CompletesAuthFlow;

    public function redirect(string $provider)
    {
        $driver = Socialite::driver($provider);
        if ($provider === 'facebook') {
            $driver = $driver->scopes(['email']); // Facebook often needs this
        }
        return $driver->redirect();  // if you get state errors locally, try ->stateless()->redirect()
    }

    public function callback(string $provider)
    {
        $social = Socialite::driver($provider)->user();

        $email  = $social->getEmail();
        $name   = $social->getName() ?: $social->getNickname() ?: 'User';
        $avatar = $social->getAvatar();

        // Convert guest account to real account
        if (Auth::check() && Auth::user()->is_guest) {
            $user = Auth::user();
            $user->update([
                'name' => $name,
                // Keep the guest's existing handle; only generate one if it's somehow missing.
                'username' => $user->username ?: User::generateUniqueUsername($name),
                'email' => $email,
                'provider_name' => $provider,
                'provider_id' => $social->getId(),
                'is_guest' => false,
            ]);
            if ($avatar) {
                if ($provider === 'google') {
                    $avatar = preg_replace('/=s\d+-c/', '=s256-c', $avatar);
                    if (!str_contains($avatar, 'sz=')) {
                        $avatar .= (str_contains($avatar, '?') ? '&' : '?') . 'sz=256';
                    }
                } else if ($provider === 'facebook') {
                    $avatar = "https://graph.facebook.com/{$social->getId()}/picture?type=large&width=256&height=256";
                }
                // Don't clobber a custom uploaded photo.
                if (! $user->avatar_path) {
                    $user->avatar = $avatar;
                }
            }
            $user->save();
            return redirect($this->postAuthTarget(isNewUser: true) ?? '/');
        }

        if ($email) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => bcrypt(Str::random(32))]
            );
        } else {
            $user = User::firstOrCreate(
                ['provider_name' => $provider, 'provider_id' => $social->getId()],
                ['name' => $name, 'password' => bcrypt(Str::random(32))]
            );
        }

        $user->provider_name = $provider;
        $user->provider_id   = $social->getId();

        // New social sign-ups have no handle yet (Google/FB don't collect one) — generate one.
        if (! $user->username) {
            $user->username = User::generateUniqueUsername($name ?: Str::before((string) $email, '@'));
        }

        if ($avatar) {
            if ($provider === 'google') {
                $avatar = preg_replace('/=s\d+-c/', '=s256-c', $avatar);
                if (!str_contains($avatar, 'sz=')) {
                    $avatar .= (str_contains($avatar, '?') ? '&' : '?') . 'sz=256';
                }
            } else if ($provider === 'facebook') {
                $avatar = "https://graph.facebook.com/{$social->getId()}/picture?type=large&width=256&height=256";
            }
        }

        // Only import the provider photo when the user hasn't chosen a custom one.
        if ($avatar && ! $user->avatar_path) {
            $user->avatar = $avatar;
        }
        $user->save();

        Auth::login($user, remember: true);
        return redirect()->intended('/');
    }
}
