<?php

namespace App\Services;

use App\Exceptions\FinancialException;
use App\Exceptions\StockException;
use App\Models\AccountingSetting;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of stock balances and the stock movement ledger.
 * Uses weighted-average costing and keeps historical unit costs on movements.
 */
class StockService
{
    public function __construct(protected JournalPoster $journal)
    {
    }

    public function balance(int $warehouseId, int $productId): StockBalance
    {
        return StockBalance::firstOrCreate(
            ['warehouse_id' => $warehouseId, 'product_id' => $productId],
            ['quantity' => 0, 'average_cost' => 0, 'total_value' => 0]
        );
    }

    public function openingStock(
        int $warehouseId,
        int $productId,
        string $quantity,
        string $unitCost,
        Carbon|string $date,
        string $reference
    ): StockMovement {
        if (Money::isZero($quantity) || Money::lessThan($quantity, '0')) {
            throw new StockException('Opening quantity must be greater than zero.');
        }

        $idempotencyKey = "opening-{$warehouseId}-{$productId}-".md5($reference);

        $existing = StockMovement::where('reference_type', 'opening_stock')
            ->where('reference_id', 0)
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first();
        if ($existing) {
            throw new FinancialException('Opening stock has already been set for this product and warehouse.');
        }

        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $unitCost, $date, $idempotencyKey) {
            $balance = $this->balanceForUpdate($warehouseId, $productId);

            $newQuantity = Money::add($balance->quantity, $quantity);
            $newAverage = $this->weightedAverage($balance->quantity, $balance->average_cost, $quantity, $unitCost, $newQuantity);

            $balance->update([
                'quantity' => $newQuantity,
                'average_cost' => $newAverage,
                'total_value' => Money::mul($newQuantity, $newAverage),
            ]);

            $movement = $this->recordMovement(
                $warehouseId, $productId, 'opening_stock', null, 0,
                $quantity, $unitCost, $newQuantity, $date
            );

            if (! Money::isZero($unitCost)) {
                $settings = AccountingSetting::first();
                if ($settings?->inventory_account_id && $settings?->opening_equity_account_id) {
                    $value = Money::mul($quantity, $unitCost);
                    $this->journal->post([
                        'reference_type' => 'opening_stock',
                        'reference_id' => $movement->id,
                        'description' => 'Opening stock '.Product::find($productId)?->name,
                        'date' => $date instanceof Carbon ? $date : Carbon::parse($date),
                        'lines' => [
                            ['account_id' => $settings->inventory_account_id, 'debit' => $value, 'credit' => '0'],
                            ['account_id' => $settings->opening_equity_account_id, 'debit' => '0', 'credit' => $value],
                        ],
                        'idempotency_key' => $idempotencyKey,
                    ]);
                }
            }

            return $movement;
        });
    }

    /**
     * Receive stock; recalculates weighted average cost.
     */
    public function receive(
        int $warehouseId,
        int $productId,
        string $quantity,
        string $unitCost,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        Carbon|string $date
    ): StockMovement {
        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $unitCost, $movementType, $referenceType, $referenceId, $date) {
            $balance = $this->balanceForUpdate($warehouseId, $productId);
            $newQuantity = Money::add($balance->quantity, $quantity);
            $newAverage = $this->weightedAverage($balance->quantity, $balance->average_cost, $quantity, $unitCost, $newQuantity);

            $balance->update([
                'quantity' => $newQuantity,
                'average_cost' => $newAverage,
                'total_value' => Money::mul($newQuantity, $newAverage),
            ]);

            return $this->recordMovement(
                $warehouseId, $productId, $movementType, $referenceType, $referenceId,
                $quantity, $unitCost, $newQuantity, $date
            );
        });
    }

    /**
     * Issue stock at the current average cost; returns the historical unit cost used.
     */
    public function issue(
        int $warehouseId,
        int $productId,
        string $quantity,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        Carbon|string $date,
        bool $allowNegative = false,
        ?string $forcedCost = null
    ): string {
        if (Money::isZero($quantity) || Money::lessThan($quantity, '0')) {
            throw new StockException('Issue quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $movementType, $referenceType, $referenceId, $date, $allowNegative, $forcedCost) {
            $balance = $this->balanceForUpdate($warehouseId, $productId);

            if (! $allowNegative && Money::greaterThan($quantity, $balance->quantity)) {
                throw new StockException(
                    "Insufficient stock. Available: {$balance->quantity}, requested: {$quantity}."
                );
            }

            $unitCost = $forcedCost ?? Money::normalize($balance->average_cost);
            $newQuantity = Money::sub($balance->quantity, $quantity);

            $balance->update([
                'quantity' => $newQuantity,
                'total_value' => Money::mul($newQuantity, $balance->average_cost),
            ]);

            $this->recordMovement(
                $warehouseId, $productId, $movementType, $referenceType, $referenceId,
                Money::mul($quantity, '-1'), $unitCost, $newQuantity, $date
            );

            return $unitCost;
        });
    }

    public function transfer(array $data, array $items, int $userId, bool $allowNegative = false): \App\Models\WarehouseTransfer
    {
        return DB::transaction(function () use ($data, $items, $userId, $allowNegative) {
            $transfer = \App\Models\WarehouseTransfer::create([
                'tenant_id' => app(TenantContext::class)->id(),
                'reference_no' => $data['reference_no'],
                'transfer_date' => $data['transfer_date'],
                'source_warehouse_id' => $data['source_warehouse_id'],
                'destination_warehouse_id' => $data['destination_warehouse_id'],
                'remarks' => $data['remarks'] ?? null,
                'status' => 'draft',
                'total_products' => count($items),
                'total_quantity' => 0,
                'created_by' => $userId,
            ]);

            $totalQuantity = '0';
            foreach ($items as $item) {
                $quantity = Money::normalize($item['quantity']);

                $unitCost = $this->issue(
                    $transfer->source_warehouse_id,
                    $item['product_id'],
                    $quantity,
                    'transfer_out',
                    'warehouse_transfer',
                    $transfer->id,
                    $transfer->transfer_date,
                    $allowNegative
                );

                $this->receive(
                    $transfer->destination_warehouse_id,
                    $item['product_id'],
                    $quantity,
                    $unitCost,
                    'transfer_in',
                    'warehouse_transfer',
                    $transfer->id,
                    $transfer->transfer_date
                );

                \App\Models\WarehouseTransferItem::create([
                    'tenant_id' => app(TenantContext::class)->id(),
                    'warehouse_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                ]);

                $totalQuantity = Money::add($totalQuantity, $quantity);
            }

            $transfer->total_quantity = $totalQuantity;
            $transfer->status = 'completed';
            $transfer->save();

            return $transfer->load('items');
        });
    }

    /**
     * Returns mismatches between the movement ledger and stock balances.
     */
    public function reconcile(): array
    {
        $tenantId = app(TenantContext::class)->id();

        $movements = DB::table('stock_movements')
            ->where('tenant_id', $tenantId)
            ->select('warehouse_id', 'product_id')
            ->selectRaw('SUM(quantity) as total')
            ->groupBy('warehouse_id', 'product_id')
            ->get()
            ->keyBy(fn ($row) => "{$row->warehouse_id}-{$row->product_id}");

        $balances = StockBalance::all()->keyBy(fn ($balance) => "{$balance->warehouse_id}-{$balance->product_id}");
        $mismatches = [];

        foreach ($balances as $key => $balance) {
            $expected = $movements->has($key) ? Money::normalize($movements->get($key)->total) : '0.0000';
            if (! Money::equals($expected, $balance->quantity)) {
                $mismatches[] = [
                    'warehouse_id' => $balance->warehouse_id,
                    'product_id' => $balance->product_id,
                    'ledger' => $expected,
                    'balance' => Money::normalize($balance->quantity),
                ];
            }
        }

        return $mismatches;
    }

    private function balanceForUpdate(int $warehouseId, int $productId): StockBalance
    {
        $balance = StockBalance::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (! $balance) {
            $balance = $this->balance($warehouseId, $productId);
            $balance = StockBalance::where('id', $balance->id)->lockForUpdate()->firstOrFail();
        }

        return $balance;
    }

    private function weightedAverage($oldQty, $oldCost, $inQty, $inCost, $newQty): string
    {
        if (Money::isZero($newQty)) {
            return Money::normalize($oldCost);
        }

        $value = Money::add(Money::mul($oldQty, $oldCost), Money::mul($inQty, $inCost));

        return Money::normalize(Money::div($value, $newQty));
    }

    private function recordMovement(
        int $warehouseId,
        int $productId,
        string $type,
        ?string $referenceType,
        ?int $referenceId,
        string $quantity,
        string $unitCost,
        string $balanceAfter,
        Carbon|string $date
    ): StockMovement {
        return StockMovement::create([
            'tenant_id' => app(TenantContext::class)->id(),
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'movement_type' => $type,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'quantity' => Money::normalize($quantity),
            'unit_cost' => Money::normalize($unitCost),
            'balance_after' => Money::normalize($balanceAfter),
            'movement_date' => $date instanceof Carbon ? $date->toDateString() : $date,
            'created_by' => auth()->id(),
        ]);
    }
}
