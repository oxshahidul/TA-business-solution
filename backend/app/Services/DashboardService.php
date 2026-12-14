<?php

namespace App\Services;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\CustomerDueCollection;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function data(array $filters): array
    {
        $from = ! empty($filters['from'])
            ? Carbon::parse($filters['from'])->startOfDay()
            : Carbon::now()->subDays(29)->startOfDay();
        $to = ! empty($filters['to'])
            ? Carbon::parse($filters['to'])->endOfDay()
            : Carbon::now()->endOfDay();
        $warehouseId = $filters['warehouse_id'] ?? null;

        $salesQuery = Sale::query()
            ->where('status', 'active')
            ->whereBetween('sale_date', [$from, $to])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $purchaseQuery = Purchase::query()
            ->where('status', 'active')
            ->whereBetween('purchase_date', [$from, $to])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $totalSales = Money::normalize((clone $salesQuery)->sum('total_amount'));
        $totalPurchase = Money::normalize((clone $purchaseQuery)->sum('total_amount'));

        $recentSales = (clone $salesQuery)
            ->with(['customer:id,name', 'warehouse:id,name'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Sale $sale) => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'date' => $sale->sale_date?->toDateString(),
                'customer' => $sale->customer?->name,
                'warehouse' => $sale->warehouse?->name,
                'total' => Money::normalize($sale->total_amount),
                'due' => Money::normalize($sale->due_amount),
                'payment_status' => $sale->payment_status,
            ])->all();

        $recentPurchases = (clone $purchaseQuery)
            ->with(['supplier:id,name', 'warehouse:id,name'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'reference' => $purchase->purchase_ref,
                'date' => $purchase->purchase_date?->toDateString(),
                'supplier' => $purchase->supplier?->name ?? '—',
                'warehouse' => $purchase->warehouse?->name,
                'total' => Money::normalize($purchase->total_amount),
                'due' => Money::normalize($purchase->due_amount),
            ])->all();

        $salesOverview = (clone $salesQuery)
            ->selectRaw('sale_date as day, SUM(total_amount) as total')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get()
            ->map(fn ($row) => [
                'date' => Carbon::parse($row->day)->toDateString(),
                'total' => Money::normalize($row->total),
            ])->all();

        $purchaseOverview = (clone $purchaseQuery)
            ->selectRaw('purchase_date as day, SUM(total_amount) as total')
            ->groupBy('purchase_date')
            ->orderBy('purchase_date')
            ->get()
            ->map(fn ($row) => [
                'date' => Carbon::parse($row->day)->toDateString(),
                'total' => Money::normalize($row->total),
            ])->all();

        $customerDue = Money::normalize(Customer::where('is_active', true)->sum('current_balance'));
        $courierDue = Money::normalize(Courier::where('is_active', true)->sum('current_balance'));

        $stockQuery = StockBalance::query()->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));
        $totalStockValue = Money::normalize((clone $stockQuery)->sum('total_value'));

        $tenantId = app(TenantContext::class)->id();

        $lowStock = DB::table('stock_balances')
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'stock_balances.warehouse_id')
            ->where('stock_balances.tenant_id', $tenantId)
            ->where('products.tenant_id', $tenantId)
            ->where('products.is_active', 1)
            ->whereColumn('stock_balances.quantity', '<=', 'products.reorder_level')
            ->when($warehouseId, fn ($q) => $q->where('stock_balances.warehouse_id', $warehouseId))
            ->select([
                'products.name as product_name',
                'warehouses.name as warehouse_name',
                'stock_balances.quantity',
                'products.reorder_level',
            ])
            ->orderBy('stock_balances.quantity')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'product' => $row->product_name,
                'warehouse' => $row->warehouse_name,
                'quantity' => Money::normalize($row->quantity),
                'reorder_level' => Money::normalize($row->reorder_level),
            ])->all();

        $recentTransfers = WarehouseTransfer::query()
            ->with(['sourceWarehouse:id,name', 'destinationWarehouse:id,name'])
            ->whereBetween('transfer_date', [$from, $to])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (WarehouseTransfer $transfer) => [
                'id' => $transfer->id,
                'reference_no' => $transfer->reference_no,
                'date' => $transfer->transfer_date?->toDateString(),
                'from' => $transfer->sourceWarehouse?->name,
                'to' => $transfer->destinationWarehouse?->name,
                'total_quantity' => Money::normalize($transfer->total_quantity),
                'status' => $transfer->status,
            ])->all();

        $recentCollections = CustomerDueCollection::query()
            ->with(['customer:id,name'])
            ->whereBetween('collection_date', [$from, $to])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderByDesc('collection_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (CustomerDueCollection $collection) => [
                'id' => $collection->id,
                'receipt_no' => $collection->receipt_no,
                'date' => $collection->collection_date?->toDateString(),
                'customer' => $collection->customer?->name,
                'amount' => Money::normalize($collection->amount),
                'reference' => $collection->reference,
            ])->all();

        return [
            'kpis' => [
                'total_sales' => $totalSales,
                'total_purchase' => $totalPurchase,
                'customer_due' => $customerDue,
                'courier_due' => $courierDue,
                'total_products' => Product::where('is_active', true)->count(),
                'total_warehouses' => Warehouse::where('is_active', true)->count(),
                'total_stock_value' => $totalStockValue,
            ],
            'charts' => [
                'sales' => $salesOverview,
                'purchases' => $purchaseOverview,
            ],
            'recent_sales' => $recentSales,
            'recent_purchases' => $recentPurchases,
            'low_stock' => $lowStock,
            'recent_transfers' => $recentTransfers,
            'recent_collections' => $recentCollections,
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ];
    }
}
