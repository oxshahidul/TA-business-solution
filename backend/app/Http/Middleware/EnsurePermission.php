<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission check against the authenticated request user with the active tenant
 * already applied by ResolveTenant. Returns a consistent JSON 403 on failure.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || (! $user->is_super_admin && ! $user->hasPermissionTo($permission))) {
            return ApiResponse::forbidden('You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
