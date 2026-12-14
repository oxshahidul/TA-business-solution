<?php

namespace Tests\Feature;

use App\Models\AccountingSetting;
use App\Models\Product;
use App\Models\User;
use App\Services\TenantProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSetupTest extends TestCase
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

    public function test_company_admin_can_manage_master_data(): void
    {
        [$tenant, $user, $token] = $this->makeTenantWithToken('Admin Co', 'admin-co@test.com');

        $created = $this->withToken($token)->postJson('/api/v1/admin/categories', ['name' => 'Electronics']);
        $created->assertStatus(201)->assertJsonPath('success', true);
        $id = $created->json('data.id');

        $this->withToken($token)->putJson("/api/v1/admin/categories/{$id}", ['name' => 'Electronics Updated'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Electronics Updated');

        $this->withToken($token)->getJson('/api/v1/admin/categories?search=Electronics')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->withToken($token)->deleteJson("/api/v1/admin/categories/{$id}")->assertOk();

        $this->withToken($token)->getJson('/api/v1/admin/categories?is_active=0')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->assertDatabaseHas('categories', ['id' => $id, 'is_active' => false]);
    }

    public function test_product_code_is_generated_and_tenant_scoped(): void
    {
        [$tenant, $user, $token] = $this->makeTenantWithToken('Product Co', 'product@test.com');

        $first = $this->withToken($token)->postJson('/api/v1/admin/products', ['name' => 'Widget']);
        $second = $this->withToken($token)->postJson('/api/v1/admin/products', ['name' => 'Gadget']);

        $first->assertStatus(201);
        $second->assertStatus(201);
        $this->assertNotSame($first->json('data.code'), $second->json('data.code'));
        $this->assertStringStartsWith('PRD-', $first->json('data.code'));
    }

    public function test_customer_opening_balance_posts_balanced_journal_and_ledger(): void
    {
        [$tenant, $user, $token] = $this->makeTenantWithToken('Ledger Co', 'ledger@test.com');

        $this->withToken($token)->postJson('/api/v1/admin/customers', [
            'name' => 'Acme',
            'opening_balance' => '2500.0000',
        ])->assertStatus(201);

        $entry = \App\Models\JournalEntry::where('reference_type', 'opening_balance')->firstOrFail();
        $this->assertEquals('2500.0000', $entry->total_debit);
        $this->assertEquals('2500.0000', $entry->total_credit);

        $ledger = \App\Models\CustomerLedger::firstOrFail();
        $this->assertEquals('2500.0000', $ledger->balance);
        $this->assertEquals('2500.0000', \App\Models\Customer::firstOrFail()->current_balance);
    }

    public function test_other_tenant_records_are_not_visible_or_accessible(): void
    {
        [$tenantA, $userA, $tokenA] = $this->makeTenantWithToken('Company A', 'iso-a@test.com');
        [$tenantB] = $this->makeTenant('Company B', 'iso-b@test.com');

        app(TenantContext::class)->set($tenantB->id);
        $productB = Product::create(['name' => 'Secret Product', 'code' => 'B-001']);
        app(TenantContext::class)->forget();

        $this->withToken($tokenA)->getJson('/api/v1/admin/products?search=Secret')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        $this->withToken($tokenA)->getJson("/api/v1/admin/products/{$productB->id}")
            ->assertStatus(404);
    }

    private function makeTenant(string $name, string $email): array
    {
        $owner = User::create([
            'name' => $name.' Owner',
            'email' => $email,
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $tenant = app(TenantProvisioningService::class)->create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
        ], $owner);

        setPermissionsTeamId($tenant->id);
        $owner->assignRole(Role::findByName('company_admin', 'sanctum'));

        return [$tenant, $owner];
    }

    private function makeTenantWithToken(string $name, string $email): array
    {
        [$tenant, $user] = $this->makeTenant($name, $email);

        $token = $user->createToken('test', ['*']);
        $token->accessToken->tenant_id = $tenant->id;
        $token->accessToken->save();

        return [$tenant, $user, $token->plainTextToken];
    }
}
