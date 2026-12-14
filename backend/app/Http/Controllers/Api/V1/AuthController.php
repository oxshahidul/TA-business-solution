<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Tenant;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials)) {
            return ApiResponse::error('Invalid email or password.', [], 'AUTH_FAILED', 401);
        }

        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();

        if ($user->status !== 'active') {
            Auth::guard('web')->logout();

            return ApiResponse::error('This account is not active.', [], 'ACCOUNT_INACTIVE', 403);
        }

        $user->last_login_at = now();
        $user->save();

        $token = $user->createToken('spa', ['*']);
        $token->accessToken->tenant_id = null;
        $token->accessToken->save();

        return ApiResponse::success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_super_admin' => $user->is_super_admin,
            ],
            'tenants' => $this->tenantList($user),
            'permissions' => $user->is_super_admin
                ? \Spatie\Permission\Models\Permission::where('guard_name', 'sanctum')->pluck('name')->values()
                : $user->getAllPermissions()->pluck('name')->values(),
            'roles' => $user->is_super_admin ? collect(['admin']) : $user->getRoleNames()->values(),
        ], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_super_admin' => $user->is_super_admin,
            ],
            'tenants' => $this->tenantList($user),
            'permissions' => $user->is_super_admin
                ? \Spatie\Permission\Models\Permission::where('guard_name', 'sanctum')->pluck('name')->values()
                : $user->getAllPermissions()->pluck('name')->values(),
            'roles' => $user->is_super_admin ? collect(['admin']) : $user->getRoleNames()->values(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logged out successfully.');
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
