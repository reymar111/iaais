<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: middleware('role:admin') or middleware('role:dean,program_chair,faculty')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->role instanceof UserRole) {
            abort(403, 'Unauthorized.');
        }

        if (! in_array($user->role->value, $roles, strict: true)) {
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
