<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates admin-only tools. Returns 404 (not 403) so the existence of the admin area isn't advertised to
 * ordinary users. The flag is granted by AdminSeeder from config('specs.admin_emails').
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->is_admin) {
            abort(404);
        }

        return $next($request);
    }
}
