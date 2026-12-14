<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = app(TenantContext::class)->id();

        $query = User::whereHas('memberships', fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));

        return ApiResponse::success(
            $query->paginate($request->integer('per_page', 20))->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'roles' => $user->getRoleNames()->values(),
            ])
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tenantId = app(TenantContext::class)->id();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
        ]);

        TenantUser::create([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        setPermissionsTeamId($tenantId);
        $user->assignRole(Role::findByName($data['role'], 'sanctum'));

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values(),
        ], 'User created.', 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $tenantId = app(TenantContext::class)->id();
        $user = User::whereHas('memberships', fn ($q) => $q->where('tenant_id', $tenantId))->findOrFail($id);

        if (isset($data['name'])) $user->name = $data['name'];
        if (isset($data['email'])) $user->email = $data['email'];
        if (! empty($data['password'])) $user->password = Hash::make($data['password']);
        $user->save();

        if (isset($data['role'])) {
            setPermissionsTeamId($tenantId);
            $user->syncRoles([Role::findByName($data['role'], 'sanctum')]);
        }

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values(),
        ], 'User updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        $tenantId = app(TenantContext::class)->id();
        $user = User::whereHas('memberships', fn ($q) => $q->where('tenant_id', $tenantId))->findOrFail($id);

        $user->status = 'inactive';
        $user->save();

        TenantUser::where('tenant_id', $tenantId)->where('user_id', $id)->update(['status' => 'inactive']);
        $user->tokens()->delete();

        return ApiResponse::success(null, 'User deactivated.');
    }
}
