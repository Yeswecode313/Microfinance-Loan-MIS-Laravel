<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: ->middleware('role:admin,branch_manager')
     * Unauthenticated users are sent to the login page. Authenticated
     * users without one of the listed roles receive a 403 response, so
     * forbidden actions are explicit (and testable) instead of silently
     * redirecting away.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if ($roles !== [] && ! in_array((string) Auth::user()->role, $roles, true)) {
            abort(403, 'You do not have permission to access that page.');
        }

        return $next($request);
    }
}
