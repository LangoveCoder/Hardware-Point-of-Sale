<?php

namespace App\Http\Middleware;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate access to a route by one or more role slugs.
 *
 * Usage in routes:
 *   ->middleware('role:admin')
 *   ->middleware('role:admin,manager')
 *
 * Denied access is audit-logged and results in a 403 (or redirect for HTML).
 */
class RequireRole
{
    public function __construct(private readonly AuditServiceInterface $audit) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Should not happen if RequireAuth runs first, but guard defensively.
        if (! $user) {
            return $this->deny($request, null, $roles, 'unauthenticated');
        }

        // Load roles relation if not already loaded.
        if (! $user->relationLoaded('roles')) {
            $user->load('roles');
        }

        if (! $user->hasAnyRole($roles)) {
            $this->audit->log(
                action:     'auth.permission_denied',
                entityType: 'route',
                entityId:   null,
                meta:       [
                    'route'          => $request->route()?->getName(),
                    'required_roles' => $roles,
                    'user_role'      => $user->primaryRole(),
                    'url'            => $request->url(),
                    'method'         => $request->method(),
                ],
                actorId: $user->id,
            );

            return $this->deny($request, $user->id, $roles, 'forbidden');
        }

        return $next($request);
    }

    /**
     * @param string[] $roles
     */
    private function deny(Request $request, ?int $userId, array $roles, string $reason): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message'        => $reason === 'unauthenticated'
                    ? 'Unauthenticated.'
                    : 'You do not have permission to perform this action.',
                'required_roles' => $roles,
            ], $reason === 'unauthenticated' ? 401 : 403);
        }

        if ($reason === 'unauthenticated') {
            return redirect()->route('auth.login');
        }

        return redirect()->back()
            ->withErrors(['permission' => 'You do not have permission to access that page.']);
    }
}
