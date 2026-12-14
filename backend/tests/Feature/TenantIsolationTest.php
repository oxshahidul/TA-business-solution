<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\TenantProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);
    }

    public function test_records_are_invisible_across_tenants(): void
    {
        [$tenantA, $user] = $this->makeTenant('Company A', 'a@test.com');
        [$tenantB] = $this->makeTenant('Company B', 'b@test.com', $user);

        app(TenantContext::class)->set($tenantA->id);
        $productA = Product::create(['name' => 'Widget A', 'code' => 'A-001']);

        app(TenantContext::class)->set($tenantB->id);
        $productB = Product::create(['name' => 'Widget B', 'code' => 'B-001']);

        $this->assertEquals([$productB->id], Product::where('name', 'like', 'Widget%')->pluck('id')->all());
        $this->assertNull(Product::find($productA->id));
        $this->assertEquals($productB->id, Product::find($productB->id)?->id);
    }

    public function test_tenant_id_from_request_cannot_change_active_context(): void
    {
        [$tenantA, $user, $token] = $this->makeTenantWithToken('Company A', 'a@test.com');
        [$tenantB] = $this->makeTenant('Company B', 'b@test.com', $user);

        $this->withToken($token)
            ->postJson('/api/v1/tenant/select', ['tenant_id' => $tenantA->id])
            ->assertOk();

        $response = $this->withToken($token)
            ->getJson('/api/v1/ping?tenant_id='.$tenantB->id);

        $response->assertOk()
            ->assertJsonPath('data.tenant_id', $tenantA->id);
    }

    public function test_cross_tenant_selection_is_forbidden(): void
    {
        [$tenantA, $user, $token] = $this->makeTenantWithToken('Company A', 'a@test.com');
        [$tenantB] = $this->makeTenant('Company B', 'b@test.com');

        $this->withToken($token)
            ->postJson('/api/v1/tenant/select', ['tenant_id' => $tenantB->id])
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_user_can_switch_between_authorized_companies(): void
    {
        [$tenantA, $user, $token] = $this->makeTenantWithToken('Company A', 'a@test.com');
        [$tenantB] = $this->makeTenant('Company B', 'b@test.com', $user);

        $this->withToken($token)
            ->postJson('/api/v1/tenant/select', ['tenant_id' => $tenantB->id])
            ->assertOk()
            ->assertJsonPath('data.tenant.id', $tenantB->id);

        $this->withToken($token)
            ->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('data.tenant_id', $tenantB->id);
    }

    private function makeTenant(string $name, string $email, ?User $owner = null): array
    {
        $owner ??= User::create([
            'name' => $name.' Owner',
            'email' => $email,
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $tenant = app(TenantProvisioningService::class)->create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
        ], $owner);

        return [$tenant, $owner];
    }

    private function makeTenantWithToken(string $name, string $email): array
    {
        [$tenant, $user] = $this->makeTenant($name, $email);
        $token = $user->createToken('test', ['*'])->plainTextToken;

        return [$tenant, $user, $token];
    }
}
