<?php

namespace App\Http\Middleware;

use App\Models\TenantUser;
use App\Support\ApiResponse;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Derives the active tenant from the authenticated token's server-side binding.
 * Client-supplied tenant identifiers are never trusted here.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        app(TenantContext::class)->forget();
        $user = $request->user();

        if ($user) {
            $token = $user->currentAccessToken();

            if ($token instanceof PersonalAccessToken && $token->tenant_id) {
                $membership = TenantUser::withoutGlobalScopes()
                    ->where('tenant_id', $token->tenant_id)
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->first();

                if (! $membership) {
                    $token->delete();

                    return ApiResponse::error('Your access to this company has been revoked.', [], 'TENANT_ACCESS_REVOKED', 403);
                }

                app(TenantContext::class)->set((int) $token->tenant_id);
                setPermissionsTeamId((int) $token->tenant_id);
            }
        }

        if (! app(TenantContext::class)->has()) {
            setPermissionsTeamId(0);
        }

        return $next($request);
    }
}
