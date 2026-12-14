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

        if (! $user->is_super_admin) {
            $membership = TenantUser::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (! $membership) {
                return ApiResponse::forbidden('You are not an active member of this company.');
            }
        }

        $tenant = Tenant::whereIn('status', ['active', 'trial'])->find($tenantId);
        if (! $tenant) {
            return ApiResponse::forbidden('Company is not active.');
        }

        $token = $user->currentAccessToken();
        $token->tenant_id = $tenantId;
        $token->save();

        app(TenantContext::class)->set($tenantId);
        setPermissionsTeamId($tenantId);

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $permissions = $user->is_super_admin
            ? \Spatie\Permission\Models\Permission::where('guard_name', 'sanctum')->pluck('name')->values()
            : $user->getAllPermissions()->pluck('name')->values();

        return ApiResponse::success([
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'currency' => $tenant->currency,
                'timezone' => $tenant->timezone,
            ],
            'permissions' => $permissions,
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
        $query = $user->is_super_admin
            ? Tenant::whereIn('status', ['active', 'trial'])->orderBy('name')
            : $user->tenants();

        return $query->get(['tenants.id', 'tenants.name', 'tenants.slug', 'tenants.status'])
            ->map(fn (Tenant $tenant) => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status,
            ])->all();
    }
}
