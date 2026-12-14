<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(TenantContext::class)->has()) {
            return ApiResponse::error(
                'No company is selected. Select a company before accessing this resource.',
                [],
                'NO_ACTIVE_TENANT',
                403
            );
        }

        return $next($request);
    }
}
