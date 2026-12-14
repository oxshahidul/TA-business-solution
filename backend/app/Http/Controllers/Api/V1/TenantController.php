<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SelectTenantRequest;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\ApiResponse;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function selectable(Request $request): JsonResponse
    {
        return ApiResponse::success($this->tenantList($request->user()));
    }

    public function select(SelectTenantRequest $request): JsonResponse
    {
        $tenantId = (int) $request->validated('tenant_id');
        $user = $request->user();

        $membership = TenantUser::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return ApiResponse::forbidden('You are not an active member of this company.');
        }

        $token = $user->currentAccessToken();
        $token->tenant_id = $tenantId;
        $token->save();

        app(TenantContext::class)->set($tenantId);
        setPermissionsTeamId($tenantId);

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $tenant = Tenant::findOrFail($tenantId);

        return ApiResponse::success([
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'currency' => $tenant->currency,
                'timezone' => $tenant->timezone,
            ],
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'roles' => $user->getRoleNames()->values(),
        ], 'Company selected.');
    }

    public function current(Request $request): JsonResponse
    {
        $tenant = app(TenantContext::class)->tenant();

        return ApiResponse::success([
            'id' => $tenant?->id,
            'name' => $tenant?->name,
            'slug' => $tenant?->slug,
            'currency' => $tenant?->currency,
            'timezone' => $tenant?->timezone,
        ]);
    }

    private function tenantList($user): array
    {
        return $user->tenants()->get(['tenants.id', 'tenants.name', 'tenants.slug', 'tenants.status'])
            ->map(fn (Tenant $tenant) => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status,
            ])->all();
    }
}
