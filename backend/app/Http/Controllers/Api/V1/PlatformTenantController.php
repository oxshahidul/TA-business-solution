<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class PlatformTenantController extends Controller
{
    public function __construct(protected TenantProvisioningService $provisioning)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $tenants = Tenant::query()
            ->with('plan:id,name')
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id', 'desc')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success($tenants);
    }

    public function store(StoreTenantRequest $request): JsonResponse
    {
        $data = $request->validated();

        $admin = User::create([
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => Hash::make($data['admin_password']),
            'status' => 'active',
        ]);

        $tenant = $this->provisioning->create($data, $admin);

        setPermissionsTeamId($tenant->id);
        $role = Role::findByName('company_admin', 'sanctum');
        $admin->assignRole($role);

        return ApiResponse::success([
            'tenant' => $tenant,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ],
        ], 'Company created and provisioned successfully.', status: 201);
    }
}
