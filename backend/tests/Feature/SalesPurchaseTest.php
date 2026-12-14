<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Supplier;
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

class SalesPurchaseTest extends TestCase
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
            'name' => 'Transaction Owner',
            'email' => 'txn@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $this->tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Transaction Co',
            'slug' => 'transaction-co',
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

    public function test_sale_posts_stock_cogs_revenue_and_customer_ledger(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        app(StockService::class)->openingStock($warehouse->id, $product->id, '20', '100.0000', Carbon::now(), 'opening');

        $response = $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'received_amount' => '500.0000',
            'items' => [
                ['product_id' => $product->id, 'quantity' => '5', 'unit_price' => '200'],
            ],
        ]);

        $response->assertStatus(201)->assertJsonPath('success', true);
        $sale = $response->json('data');

        $this->assertStringStartsWith('INV-', $sale['invoice_no']);
        $this->assertEquals('1000.0000', $sale['total_amount']);
        $this->assertEquals('500.0000', $sale['due_amount']);
        $this->assertEquals('15.0000', StockBalance::first()->quantity);
        $this->assertEquals('500.0000', Customer::first()->current_balance);

        $entry = JournalEntry::where('reference_type', 'sale')->firstOrFail();
        $this->assertEquals($entry->total_debit, $entry->total_credit);
        $this->assertEquals('1500.0000', $entry->total_debit); // AR 500 + Cash 500 + COGS 500
    }

    public function test_due_collection_prevents_overpayment_and_updates_ledger(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        app(StockService::class)->openingStock($warehouse->id, $product->id, '20', '100.0000', Carbon::now(), 'opening');

        $sale = $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'received_amount' => '0',
            'items' => [['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '100']],
        ])->assertStatus(201)->json('data');

        $this->withToken($this->token)->postJson("/api/v1/sales/{$sale['id']}/collect-due", ['amount' => '300'])
            ->assertStatus(422);

        $this->withToken($this->token)->postJson("/api/v1/sales/{$sale['id']}/collect-due", ['amount' => '120'])
            ->assertOk();

        $this->assertEquals('80.0000', \App\Models\Sale::find($sale['id'])->due_amount);
        $this->assertEquals('80.0000', Customer::first()->current_balance);
    }

    public function test_courier_cod_transfers_receivable_without_double_counting(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        $courier = Courier::create(['name' => 'Express', 'code' => 'EXP']);
        app(StockService::class)->openingStock($warehouse->id, $product->id, '20', '100.0000', Carbon::now(), 'opening');

        $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'received_amount' => '0',
            'courier_enabled' => true,
            'courier_id' => $courier->id,
            'cod_amount' => '150',
            'tracking_no' => 'TRK-1',
            'items' => [['product_id' => $product->id, 'quantity' => '1', 'unit_price' => '500']],
        ])->assertStatus(201);

        $this->assertEquals('350.0000', Customer::first()->current_balance);
        $this->assertEquals('150.0000', Courier::first()->current_balance);

        $codEntry = JournalEntry::where('reference_type', 'courier_cod_transfer')->firstOrFail();
        $this->assertEquals($codEntry->total_debit, $codEntry->total_credit);
    }

    public function test_purchase_increases_stock_and_records_supplier_payable(): void
    {
        [$warehouse, $product] = $this->fixtures();
        $supplier = Supplier::create(['name' => 'Vendor', 'code' => 'VEN']);

        $response = $this->withToken($this->token)->postJson('/api/v1/purchases', [
            'purchase_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplier->id,
            'paid_amount' => '500',
            'items' => [['product_id' => $product->id, 'quantity' => '10', 'unit_price' => '150']],
        ]);

        $response->assertStatus(201)->assertJsonPath('success', true);
        $purchase = $response->json('data');

        $this->assertEquals('1500.0000', $purchase['total_amount']);
        $this->assertEquals('1000.0000', $purchase['due_amount']);
        $this->assertEquals('10.0000', StockBalance::first()->quantity);
        $this->assertEquals('1000.0000', Supplier::first()->current_balance);
        $this->assertEquals('1500.0000', StockBalance::first()->total_value);

        $entry = JournalEntry::where('reference_type', 'purchase')->firstOrFail();
        $this->assertEquals($entry->total_debit, $entry->total_credit);
    }

    public function test_sale_beyond_available_stock_is_blocked(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        app(StockService::class)->openingStock($warehouse->id, $product->id, '1', '100.0000', Carbon::now(), 'opening');

        $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => '5', 'unit_price' => '100']],
        ])->assertStatus(422)->assertJsonPath('code', 'BUSINESS_RULE_ERROR');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_sale_metadata_edit_and_pdf_invoice_download(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        app(StockService::class)->openingStock($warehouse->id, $product->id, '10', '50.0000', Carbon::now(), 'opening');

        $sale = $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '100']],
        ])->assertStatus(201)->json('data');

        $this->withToken($this->token)->putJson("/api/v1/sales/{$sale['id']}", [
            'remarks' => 'Updated delivery note',
        ])->assertOk()->assertJsonPath('data.remarks', 'Updated delivery note');

        $pdf = $this->withToken($this->token)->get("/api/v1/sales/{$sale['id']}/invoice/pdf");
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_sale_post_respects_idempotency_key(): void
    {
        [$warehouse, $product, $customer] = $this->fixtures();
        app(StockService::class)->openingStock($warehouse->id, $product->id, '10', '50.0000', Carbon::now(), 'opening');

        $payload = [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => '1', 'unit_price' => '100']],
        ];

        $first = $this->withToken($this->token)->withHeader('Idempotency-Key', 'sale-key-1')->postJson('/api/v1/sales', $payload);
        $second = $this->withToken($this->token)->withHeader('Idempotency-Key', 'sale-key-1')->postJson('/api/v1/sales', $payload);

        $first->assertStatus(201);
        $second->assertStatus(201);
        $this->assertEquals($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('sales', 1);
    }

    private function fixtures(): array
    {
        $warehouse = Warehouse::where('code', 'MAIN')->firstOrFail();
        $product = Product::create(['name' => 'Widget', 'code' => 'W-001']);
        $customer = Customer::create(['name' => 'Buyer', 'code' => 'B-001']);

        return [$warehouse, $product, $customer];
    }
}
