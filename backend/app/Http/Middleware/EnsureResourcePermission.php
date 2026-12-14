<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maps a master-data resource route to its module permission.
 * e.g. sub-categories + POST => sub_categories.create
 */
class EnsureResourcePermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $resource = str_replace('-', '_', (string) $request->route('resource'));

        $action = match ($request->method()) {
            'GET' => 'view',
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };

        $permission = "{$resource}.{$action}";

        if (! $request->user() || (! $request->user()->is_super_admin && ! $request->user()->hasPermissionTo($permission))) {
            return ApiResponse::forbidden("Missing permission: {$permission}");
        }

        return $next($request);
    }
}
