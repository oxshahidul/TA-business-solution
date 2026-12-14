<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SalesReturn;
use App\Services\SalesReturnService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesReturnController extends Controller
{
    public function __construct(protected SalesReturnService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = SalesReturn::with(['sale', 'customer', 'warehouse'])
            ->withSum('items as total_quantity', 'quantity')
            ->latest('return_date')
            ->latest('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }
        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where('return_no', 'like', "%{$s}%");
        }

        return ApiResponse::success($query->paginate($request->integer('per_page', 15)));
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            SalesReturn::with(['items', 'sale', 'customer', 'warehouse'])->findOrFail($id)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'return_date' => ['required', 'date'],
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'reason' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'integer', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $return = $this->service->create($data, $request->user()->id);

        return ApiResponse::success($return, 'Sales return recorded.', [], 201);
    }

    public function reverse(int $id): JsonResponse
    {
        $return = SalesReturn::findOrFail($id);
        $this->service->reverse($return, request()->user()->id, 'Sales return cancelled');

        return ApiResponse::success($return->fresh(), 'Sales return cancelled.');
    }
}
