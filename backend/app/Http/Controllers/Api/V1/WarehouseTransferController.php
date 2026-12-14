<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransferRequest;
use App\Models\WarehouseTransfer;
use App\Services\NumberingService;
use App\Services\StockService;
use App\Support\ApiResponse;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseTransferController extends Controller
{
    public function __construct(
        protected StockService $service,
        protected NumberingService $numbering,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = WarehouseTransfer::with(['sourceWarehouse:id,name', 'destinationWarehouse:id,name'])
            ->when($request->from, fn ($q) => $q->whereDate('transfer_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('transfer_date', '<=', $request->to))
            ->when($request->source_warehouse_id, fn ($q) => $q->where('source_warehouse_id', $request->source_warehouse_id))
            ->when($request->destination_warehouse_id, fn ($q) => $q->where('destination_warehouse_id', $request->destination_warehouse_id))
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success($rows);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            WarehouseTransfer::with(['sourceWarehouse:id,name', 'destinationWarehouse:id,name', 'items.product:id,name,code'])
                ->findOrFail($id)
        );
    }

    public function store(StoreTransferRequest $request): JsonResponse
    {
        $data = $request->validated();
        $allowNegative = $request->user()->hasPermissionTo('stock.negative_override');

        $transfer = $this->service->transfer([
            'reference_no' => $this->numbering->next('transfer_ref', Carbon::parse($data['transfer_date'])),
            'transfer_date' => Carbon::parse($data['transfer_date']),
            'source_warehouse_id' => $data['source_warehouse_id'],
            'destination_warehouse_id' => $data['destination_warehouse_id'],
            'remarks' => $data['remarks'] ?? null,
        ], $data['items'], $request->user()->id, $allowNegative);

        return ApiResponse::success($transfer, 'Warehouse transfer completed.', status: 201);
    }

    public function grn(Request $request): JsonResponse
    {
        $rows = WarehouseTransfer::with(['sourceWarehouse:id,name', 'destinationWarehouse:id,name'])
            ->where('status', 'completed')
            ->when($request->from, fn ($q) => $q->whereDate('transfer_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('transfer_date', '<=', $request->to))
            ->when($request->destination_warehouse_id, fn ($q) => $q->where('destination_warehouse_id', $request->destination_warehouse_id))
            ->orderByDesc('transfer_date')
            ->paginate($request->integer('per_page', 20))
            ->through(fn (WarehouseTransfer $transfer) => [
                'id' => $transfer->id,
                'reference_no' => $transfer->reference_no,
                'date' => $transfer->transfer_date?->toDateString(),
                'source' => $transfer->sourceWarehouse?->name,
                'destination' => $transfer->destinationWarehouse?->name,
                'total_products' => $transfer->total_products,
                'total_quantity' => Money::normalize($transfer->total_quantity),
                'status' => $transfer->status,
            ]);

        return ApiResponse::success($rows);
    }
}
