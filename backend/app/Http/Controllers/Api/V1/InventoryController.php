<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOpeningStockRequest;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\ApiResponse;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(protected StockService $service)
    {
    }

    public function openingStock(StoreOpeningStockRequest $request): JsonResponse
    {
        $data = $request->validated();
        $movement = $this->service->openingStock(
            $data['warehouse_id'],
            $data['product_id'],
            Money::normalize($data['quantity']),
            Money::normalize($data['unit_cost']),
            Carbon::parse($data['date']),
            $data['reference'] ?? 'opening'
        );

        return ApiResponse::success($movement, 'Opening stock recorded.', status: 201);
    }

    public function balances(Request $request): JsonResponse
    {
        $rows = StockBalance::with(['product:id,name,code', 'warehouse:id,name'])
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->orderBy('product_id')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success($rows);
    }

    public function movements(Request $request): JsonResponse
    {
        $rows = StockMovement::with(['product:id,name,code', 'warehouse:id,name'])
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->type, fn ($q) => $q->where('movement_type', $request->type))
            ->when($request->from, fn ($q) => $q->whereDate('movement_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('movement_date', '<=', $request->to))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success($rows);
    }

    public function valuation(Request $request): JsonResponse
    {
        $rows = StockBalance::query()
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->selectRaw('product_id, SUM(quantity) as quantity, SUM(total_value) as total_value')
            ->groupBy('product_id')
            ->get()
            ->map(function ($row) {
                $product = Product::find($row->product_id);
                $quantity = Money::normalize($row->quantity);
                $value = Money::normalize($row->total_value);

                return [
                    'product_id' => $row->product_id,
                    'product' => $product?->name,
                    'code' => $product?->code,
                    'quantity' => $quantity,
                    'average_cost' => Money::isZero($quantity) ? '0.0000' : Money::div($value, $quantity),
                    'total_value' => $value,
                ];
            });

        return ApiResponse::success($rows);
    }

    public function reconcile(): JsonResponse
    {
        $mismatches = $this->service->reconcile();

        return ApiResponse::success([
            'matched' => $mismatches === [],
            'mismatches' => $mismatches,
        ], $mismatches ? 'Stock reconciliation mismatch detected.' : 'Stock ledger reconciled.');
    }
}
