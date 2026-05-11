<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect unauthenticated requests to the login page.
 * Replaces the default Laravel 'auth' middleware alias for this app.
 */
class RequireAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest(route('auth.login'));
        }

        // Block deactivated accounts immediately.
        if (! $request->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('auth.login')
                ->withErrors(['email' => 'Your account has been deactivated. Contact your administrator.']);
        }

        return $next($request);
    }
}
