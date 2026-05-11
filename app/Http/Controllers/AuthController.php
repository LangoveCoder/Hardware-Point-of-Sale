<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditServiceInterface $audit) {}

    // -------------------------------------------------------------------------
    // Show login form
    // -------------------------------------------------------------------------

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.login');
    }

    // -------------------------------------------------------------------------
    // Process login
    // -------------------------------------------------------------------------

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // Attempt authentication.
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->audit->log(
                action:     'auth.login_failed',
                entityType: 'user',
                entityId:   null,
                meta:       ['email' => $credentials['email']],
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Block deactivated accounts.
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account has been deactivated. Contact your administrator.']);
        }

        // Regenerate session to prevent session fixation.
        $request->session()->regenerate();

        $this->audit->log(
            action:     'auth.login',
            entityType: 'user',
            entityId:   $user->id,
            meta:       ['email' => $user->email],
            actorId:    $user->id,
        );

        return redirect()->intended(route('dashboard'));
    }

    // -------------------------------------------------------------------------
    // Logout
    // -------------------------------------------------------------------------

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        Auth::logout();

        // Invalidate session and regenerate CSRF token.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($userId) {
            $this->audit->log(
                action:     'auth.logout',
                entityType: 'user',
                entityId:   $userId,
                actorId:    $userId,
            );
        }

        return redirect()->route('auth.login');
    }
}
