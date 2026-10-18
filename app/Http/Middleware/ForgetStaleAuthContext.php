<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A pending gated-action intent (follow/save) lives in the session so it survives the login→register
 * hop and the OAuth round-trip. But it's transactional — tied to one button tap — so if a logged-out
 * visitor abandons that flow (navigates to the feed, Bar Games, anywhere outside the auth funnel) the
 * intent is stale and its banner shouldn't follow them to the next login. So: on any GET request by a
 * guest outside the auth funnel, forget it.
 *
 * An accepted invite (`invited_by`) is deliberately NOT cleared here — the invite card promises
 * "whoever joins becomes your friend," so it stays sticky through casual browsing and is only consumed
 * when the person actually creates an account / logs in (see CompletesAuthFlow).
 */
class ForgetStaleAuthContext
{
    /** Routes that make up the auth funnel — the pending intent must survive these. */
    private array $funnel = [
        'login', 'register',
        'continue', 'invite.show',
        'oauth.redirect', 'oauth.callback',
        'password.request', 'password.email', 'password.store', 'password.reset', 'password.confirm',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->guest()
            && $request->isMethod('GET')
            && ! in_array($request->route()?->getName(), $this->funnel, true)) {
            $request->session()->forget('auth_intent');
        }

        return $next($request);
    }
}
