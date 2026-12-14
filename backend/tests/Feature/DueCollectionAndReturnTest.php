<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\CourierCategory;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\TenantProvisioningService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DueCollectionAndReturnTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            \Database\Seeders\PlanSeeder::class,
            \Database\Seeders\PermissionSeeder::class,
            \Database\Seeders\RoleSeeder::class,
        ]);

        $owner = User::create([
            'name' => 'Phase6 Owner',
            'email' => 'phase6@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $this->tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Phase6 Co',
            'slug' => 'phase6-co',
        ], $owner);

        setPermissionsTeamId($this->tenant->id);
        $owner->assignRole(Role::findByName('company_admin', 'sanctum'));

        $token = $owner->createToken('test', ['*']);
        $token->accessToken->tenant_id = $this->tenant->id;
        $token->accessToken->save();
        $this->token = $token->plainTextToken;

        app(TenantContext::class)->set($this->tenant->id);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->forget();
        parent::tearDown();
    }

    public function test_customer_and_courier_due_collections_post_ledgers_and_journals(): void
    {
        $warehouse = Warehouse::where('code', 'MAIN')->firstOrFail();
        $customer = Customer::create(['name' => 'Buyer', 'code' => 'B-001']);
        $courier = Courier::create(['name' => 'Pathao', 'code' => 'C-001']);
        $category = CourierCategory::firstOrFail();

        $this->withToken($this->token)->postJson('/api/v1/due-collections/customer', [
            'collection_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'amount' => '250.00',
            'reference' => 'CHQ-101',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->withToken($this->token)->postJson('/api/v1/due-collections/courier', [
            'collection_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'courier_id' => $courier->id,
            'courier_category_id' => $category->id,
            'amount' => '400.00',
            'reference' => 'COD-SETTLE-1',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->assertEquals(1, JournalEntry::where('reference_type', 'customer_due_collection')->count());
        $this->assertEquals(1, JournalEntry::where('reference_type', 'courier_collection')->count());
    }

    public function test_sales_return_restores_stock_posts_journal_and_blocks_over_return(): void
    {
        $warehouse = Warehouse::where('code', 'MAIN')->firstOrFail();
        $product = Product::create(['name' => 'Widget', 'code' => 'W-001']);
        $customer = Customer::create(['name' => 'Buyer', 'code' => 'B-002']);

        app(StockService::class)->openingStock($warehouse->id, $product->id, '10', '50.0000', Carbon::now(), 'opening');

        $sale = $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'received_amount' => '0',
            'items' => [['product_id' => $product->id, 'quantity' => '4', 'unit_price' => '100']],
        ])->assertStatus(201)->json('data');

        $saleItemId = $sale['items'][0]['id'];

        $this->withToken($this->token)->postJson('/api/v1/sales-returns', [
            'return_date' => '2026-12-14',
            'sale_id' => $sale['id'],
            'warehouse_id' => $warehouse->id,
            'reason' => 'Damaged',
            'items' => [['sale_item_id' => $saleItemId, 'quantity' => '2']],
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->assertEquals('8.0000', StockBalance::first()->quantity);
        $this->assertEquals('200.0000', Customer::find($customer->id)->current_balance);

        $this->withToken($this->token)->postJson('/api/v1/sales-returns', [
            'return_date' => '2026-12-14',
            'sale_id' => $sale['id'],
            'warehouse_id' => $warehouse->id,
            'items' => [['sale_item_id' => $saleItemId, 'quantity' => '3']],
        ])->assertStatus(422);
    }
}
