<?php

namespace Tests\Feature;

use App\Exceptions\StockException;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\TenantProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlanSeeder::class);

        $owner = User::create([
            'name' => 'Stock Owner',
            'email' => 'stock@test.com',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $tenant = app(TenantProvisioningService::class)->create([
            'name' => 'Stock Co',
            'slug' => 'stock-co',
        ], $owner);

        app(TenantContext::class)->set($tenant->id);
    }

    public function test_weighted_average_cost_is_calculated_on_receipt(): void
    {
        [$source] = $this->warehouses();
        $product = $this->product();
        $service = app(StockService::class);

        $service->openingStock($source->id, $product->id, '10', '100.0000', now(), 'opening');
        $this->assertBalance($source->id, $product->id, '10.0000', '100.0000', '1000.0000');

        $service->receive($source->id, $product->id, '10', '200.0000', 'purchase_in', 'test', 1, now());
        $this->assertBalance($source->id, $product->id, '20.0000', '150.0000', '3000.0000');
    }

    public function test_sale_uses_historical_average_cost(): void
    {
        [$source] = $this->warehouses();
        $product = $this->product();
        $service = app(StockService::class);

        $service->openingStock($source->id, $product->id, '10', '100.0000', now(), 'opening');
        $service->receive($source->id, $product->id, '10', '200.0000', 'purchase_in', 'test', 1, now());

        $cost = $service->issue($source->id, $product->id, '5', 'sale_out', 'test', 2, now());
        $this->assertEquals('150.0000', $cost);
        $this->assertBalance($source->id, $product->id, '15.0000', '150.0000', '2250.0000');

        $movement = StockMovement::where('movement_type', 'sale_out')->firstOrFail();
        $this->assertEquals('-5.0000', $movement->quantity);
        $this->assertEquals('150.0000', $movement->unit_cost);
    }

    public function test_transfer_moves_stock_without_creating_journals(): void
    {
        [$source, $destination] = $this->warehouses();
        $product = $this->product();
        $service = app(StockService::class);

        $service->openingStock($source->id, $product->id, '20', '120.0000', now(), 'opening');
        $journalsBefore = JournalEntry::count();

        $transfer = $service->transfer([
            'reference_no' => 'TRF-0001',
            'transfer_date' => now(),
            'source_warehouse_id' => $source->id,
            'destination_warehouse_id' => $destination->id,
            'remarks' => null,
        ], [['product_id' => $product->id, 'quantity' => '4.0000', 'unit_id' => null]], 1);

        $this->assertEquals('completed', $transfer->status);
        $this->assertBalance($source->id, $product->id, '16.0000', '120.0000', '1920.0000');
        $this->assertBalance($destination->id, $product->id, '4.0000', '120.0000', '480.0000');
        $this->assertEquals($journalsBefore, JournalEntry::count());
        $this->assertSame([], $service->reconcile());
    }

    public function test_insufficient_stock_is_blocked_unless_override_is_allowed(): void
    {
        [$source] = $this->warehouses();
        $product = $this->product();
        $service = app(StockService::class);

        $service->openingStock($source->id, $product->id, '2', '50.0000', now(), 'opening');

        try {
            $service->issue($source->id, $product->id, '3', 'sale_out', 'test', 1, now());
            $this->fail('Insufficient stock should have been blocked.');
        } catch (StockException $exception) {
            $this->assertStringContainsString('Insufficient stock', $exception->getMessage());
        }

        $this->assertBalance($source->id, $product->id, '2.0000', '50.0000', '100.0000');

        $service->issue($source->id, $product->id, '3', 'sale_out', 'test', 1, now(), true);
        $this->assertBalance($source->id, $product->id, '-1.0000', '50.0000', '-50.0000');
    }

    public function test_opening_stock_posts_balanced_journal(): void
    {
        [$source] = $this->warehouses();
        $product = $this->product();

        app(StockService::class)->openingStock($source->id, $product->id, '10', '75.0000', now(), 'opening');

        $entry = JournalEntry::where('reference_type', 'opening_stock')->firstOrFail();
        $this->assertEquals('750.0000', $entry->total_debit);
        $this->assertEquals('750.0000', $entry->total_credit);
    }

    private function warehouses(): array
    {
        $main = Warehouse::where('code', 'MAIN')->firstOrFail();
        $second = Warehouse::create(['name' => 'Secondary', 'code' => 'SEC', 'is_active' => true]);

        return [$main, $second];
    }

    private function product(): Product
    {
        return Product::create(['name' => 'Test Item', 'code' => 'TI-001']);
    }

    private function assertBalance(int $warehouseId, int $productId, string $quantity, string $average, string $value): void
    {
        $balance = StockBalance::where('warehouse_id', $warehouseId)->where('product_id', $productId)->firstOrFail();

        $this->assertEquals($quantity, $balance->quantity);
        $this->assertEquals($average, $balance->average_cost);
        $this->assertEquals($value, $balance->total_value);
    }
}
