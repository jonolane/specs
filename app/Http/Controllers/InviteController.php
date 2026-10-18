<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InviteController extends Controller
{
    /**
     * Branded invite landing: /join/@handle. A logged-out visitor sees a welcome from the inviter
     * and, once they sign up (any auth path), CompletesAuthFlow turns the stored `invited_by` into a
     * mutual follow (Friends) + notifies the inviter. An already-logged-in visitor just goes to the
     * inviter's profile — no restart, no re-acceptance.
     */
    public function show(string $username): View|RedirectResponse
    {
        abort_unless(config('specs.social'), 404);

        $inviter = User::where('username', $username)->firstOrFail();

        // An invite is only meaningful before signup — an existing, logged-in member never sees the
        // welcome. If they're already connected to the inviter (or are the inviter), there's nothing
        // to do, so drop them at the home feed. Otherwise send them to the inviter's profile, where
        // they can follow in a tap — the link doubles as a plain profile link for people who already
        // have an account.
        if (auth()->check()) {
            $viewer = auth()->user();
            $alreadyConnected = $viewer->id === $inviter->id || $viewer->isFollowing($inviter);

            return $alreadyConnected
                ? redirect()->route('home')
                : redirect()->route('users.show', $inviter->username);
        }

        session(['invited_by' => $inviter->id]);

        // Rotating cover — same per-session cycle as the public profile banner.
        $banners = ['cov-check', 'cov-min', 'cov-dots'];
        $bi = (int) session('sp_banner_i', 0);
        session(['sp_banner_i' => $bi + 1]);
        $coverClass = $banners[$bi % count($banners)];

        return view('invite.show', compact('inviter', 'coverClass'));
    }
}
