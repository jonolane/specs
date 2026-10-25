<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\CompletesAuthFlow;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GuestController extends Controller
{
    use CompletesAuthFlow;

    public function store()
    {
        $user = User::create([
            'name' => 'Guest',
            'username' => User::generateUniqueUsername(),
            'email' => 'guest_' . Str::random(16) . '@guest.local',
            'password' => bcrypt(Str::random(32)),
            'is_guest' => true,
        ]);

        Auth::login($user);

        // Honor any pending gated action (save/follow) or invite the visitor started before choosing
        // "Continue as guest" — same post-auth hook the login/register/OAuth paths use.
        return redirect($this->postAuthTarget(isNewUser: true) ?? route('home', absolute: false));
    }
}