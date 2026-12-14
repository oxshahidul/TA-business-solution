<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminRoleController extends Controller
{
    public function index(): JsonResponse
    {
        $tenantId = app(TenantContext::class)->id();

        $roles = Role::where(function ($q) use ($tenantId) {
            $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
        })->with('permissions')->orderBy('id')->get()->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
            'description' => $role->description,
            'is_system' => (bool) $role->is_system,
            'permissions' => $role->permissions->pluck('name')->values(),
        ]);

        return ApiResponse::success($roles);
    }

    public function permissions(): JsonResponse
    {
        return ApiResponse::success(
            Permission::orderBy('module')->orderBy('name')->get()
                ->groupBy('module')
                ->map(fn ($permissions, $module) => [
                    'module' => $module,
                    'items' => $permissions->pluck('name')->values(),
                ])->values()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:300'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'sanctum',
            'tenant_id' => app(TenantContext::class)->id(),
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);
        $role->syncPermissions($data['permissions']);

        return ApiResponse::success(['id' => $role->id, 'name' => $role->name], 'Role created.', status: 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:300'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $tenantId = app(TenantContext::class)->id();
        $role = Role::where(function ($q) use ($tenantId) {
            $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
        })->with('permissions')->findOrFail($id);

        if (array_key_exists('description', $data)) $role->description = $data['description'];
        $role->save();
        $role->syncPermissions($data['permissions']);

        return ApiResponse::success(['id' => $role->id, 'name' => $role->name], 'Role updated.');
    }
}
