<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PayPurchaseRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Purchase;
use App\Services\PurchaseService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchasesController extends Controller
{
    public function __construct(protected PurchaseService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = Purchase::with(['supplier:id,name', 'warehouse:id,name'])
            ->when($request->from, fn ($q) => $q->whereDate('purchase_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('purchase_date', '<=', $request->to))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->supplier_id, fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->search, fn ($q) => $q->where('purchase_ref', 'like', "%{$request->search}%")
                ->orWhere('challan_no', 'like', "%{$request->search}%"))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20))
            ->through(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'purchase_ref' => $purchase->purchase_ref,
                'challan_no' => $purchase->challan_no,
                'purchase_date' => $purchase->purchase_date?->toDateString(),
                'supplier' => $purchase->supplier?->name ?? '—',
                'warehouse' => $purchase->warehouse?->name,
                'total_amount' => $purchase->total_amount,
                'paid_amount' => $purchase->paid_amount,
                'due_amount' => $purchase->due_amount,
                'payment_status' => $purchase->payment_status,
                'status' => $purchase->status,
            ]);

        return ApiResponse::success($rows);
    }

    public function grn(Request $request): JsonResponse
    {
        $rows = Purchase::with(['warehouse:id,name', 'supplier:id,name'])
            ->where('status', 'active')
            ->when($request->from, fn ($q) => $q->whereDate('purchase_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('purchase_date', '<=', $request->to))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->orderByDesc('purchase_date')
            ->paginate($request->integer('per_page', 20))
            ->through(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'purchase_ref' => $purchase->purchase_ref,
                'challan_no' => $purchase->challan_no,
                'date' => $purchase->purchase_date?->toDateString(),
                'warehouse' => $purchase->warehouse?->name,
                'supplier' => $purchase->supplier?->name ?? '—',
                'total_quantity' => $purchase->items->sum('quantity'),
                'status' => $purchase->status,
            ]);

        return ApiResponse::success($rows);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(Purchase::with(['items', 'payments', 'supplier', 'warehouse'])->findOrFail($id));
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $purchase = $this->service->create($request->validated(), $request->user()->id);

        return ApiResponse::success($purchase, 'Purchase posted successfully.', status: 201);
    }

    public function pay(PayPurchaseRequest $request, int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $payment = $this->service->pay(
            $purchase,
            $request->validated('amount'),
            $request->validated('payment_method_id'),
            $request->validated('reference'),
            $request->user()->id
        );

        return ApiResponse::success($payment, 'Supplier payment recorded.');
    }

    public function reverse(int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $this->service->reverse($purchase, request()->user()->id, 'Purchase cancelled by authorized user');

        return ApiResponse::success($purchase->fresh(), 'Purchase cancelled and journals reversed.');
    }
}
