<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            \Database\Seeders\PlanSeeder::class,
            \Database\Seeders\PermissionSeeder::class,
            \Database\Seeders\RoleSeeder::class,
        ]);
    }

    public function test_company_admin_has_all_tenant_permissions(): void
    {
        [$tenant, $user] = $this->makeTenantWithRole('company_admin');

        setPermissionsTeamId($tenant->id);
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $this->assertTrue($user->hasPermissionTo('sales.create'));
        $this->assertTrue($user->hasPermissionTo('sales.reverse'));
        $this->assertTrue($user->hasPermissionTo('reports.profit_statement.view'));
    }

    public function test_company_staff_cannot_reverse_sales(): void
    {
        [$tenant, $user] = $this->makeTenantWithRole('company_staff');

        setPermissionsTeamId($tenant->id);
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $this->assertTrue($user->hasPermissionTo('sales.create'));
        $this->assertFalse($user->hasPermissionTo('sales.reverse'));
        $this->assertFalse($user->hasPermissionTo('users.delete'));
    }

    public function test_permissions_are_scoped_to_selected_tenant(): void
    {
        [$tenantA, $user] = $this->makeTenantWithRole('company_admin');

        setPermissionsTeamId($tenantA->id);
        $user->assignRole('company_staff');
        $user->unsetRelation('roles');

        setPermissionsTeamId($tenantA->id + 999);
        $user->unsetRelation('roles');

        $this->assertFalse($user->hasPermissionTo('sales.create'));
    }

    private function makeTenantWithRole(string $role): array
    {
        $user = User::create([
            'name' => 'Role User',
            'email' => $role.'@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Role Co '.$role,
            'slug' => 'role-co-'.$role,
        ], $user);

        setPermissionsTeamId($tenant->id);
        $user->assignRole(Role::findByName($role, 'sanctum'));

        return [$tenant, $user];
    }
}
