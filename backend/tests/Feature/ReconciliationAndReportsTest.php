<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\TenantProvisioningService;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReconciliationAndReportsTest extends TestCase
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
            'name' => 'Audit Owner',
            'email' => 'audit@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $this->tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Audit Co',
            'slug' => 'audit-co',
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

    public function test_all_ten_reports_and_mandatory_reconciliations_pass(): void
    {
        $warehouse = Warehouse::where('code', 'MAIN')->firstOrFail();
        $product = Product::create(['name' => 'Widget', 'code' => 'W-001']);
        $customer = Customer::create(['name' => 'Buyer', 'code' => 'B-001']);

        app(StockService::class)->openingStock($warehouse->id, $product->id, '10', '50.0000', Carbon::now(), 'opening');

        $this->withToken($this->token)->postJson('/api/v1/sales', [
            'sale_date' => '2026-12-14',
            'warehouse_id' => $warehouse->id,
            'customer_id' => $customer->id,
            'received_amount' => '100',
            'items' => [['product_id' => $product->id, 'quantity' => '4', 'unit_price' => '100']],
        ])->assertStatus(201);

        // 1. All 10 report endpoints respond 200
        $types = [
            'warehouse-transfers',
            'customer-ledger',
            'stock-statement',
            'stock-valuation',
            'sales-statement',
            'product-wise-sales',
            'profit-statement',
            'customer-dues',
            'courier-dues',
            'purchase-statement',
        ];
        foreach ($types as $type) {
            $this->withToken($this->token)->getJson("/api/v1/reports/{$type}")->assertOk()->assertJsonPath('success', true);
        }

        // 2. Stock movement ledger matches stock_balances
        $balanceQty = StockBalance::sum('quantity');
        $movementQty = StockMovement::sum('quantity');
        $this->assertEquals(Money::normalize($balanceQty), Money::normalize($movementQty));

        // 3. Total debits == total credits across all journal entries & lines
        foreach (JournalEntry::all() as $entry) {
            $this->assertEquals($entry->total_debit, $entry->total_credit);
        }
        $this->assertEquals(
            Money::normalize(JournalLine::sum('debit')),
            Money::normalize(JournalLine::sum('credit'))
        );

        // 4. Profit statement reconciles: Gross 400 - COGS 200 = Gross Profit 200
        $profit = $this->withToken($this->token)->getJson('/api/v1/reports/profit-statement')->json('data.summary');
        $this->assertEquals('400.0000', $profit['gross_sales']);
        $this->assertEquals('200.0000', $profit['cogs']);
        $this->assertEquals('200.0000', $profit['gross_profit']);
    }
}
