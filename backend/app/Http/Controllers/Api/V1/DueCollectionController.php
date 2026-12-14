<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourierCollection;
use App\Models\CustomerDueCollection;
use App\Services\DueCollectionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DueCollectionController extends Controller
{
    public function __construct(protected DueCollectionService $service) {}

    public function customerIndex(Request $request): JsonResponse
    {
        $query = CustomerDueCollection::with(['customer', 'warehouse', 'paymentMethod', 'sale'])
            ->latest('collection_date')
            ->latest('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }
        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(fn ($q) => $q->where('receipt_no', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%"));
        }

        return ApiResponse::success($query->paginate($request->integer('per_page', 15)));
    }

    public function customerShow(int $id): JsonResponse
    {
        return ApiResponse::success(
            CustomerDueCollection::with(['customer', 'warehouse', 'paymentMethod', 'sale'])->findOrFail($id)
        );
    }

    public function customerStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection_date' => ['required', 'date'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $collection = $this->service->collectCustomerDue($data, $request->user()->id);

        return ApiResponse::success($collection, 'Customer due collection recorded.', [], 201);
    }

    public function courierIndex(Request $request): JsonResponse
    {
        $query = CourierCollection::with(['courier', 'warehouse', 'category', 'paymentMethod'])
            ->latest('collection_date')
            ->latest('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('courier_id')) {
            $query->where('courier_id', $request->integer('courier_id'));
        }
        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(fn ($q) => $q->where('receipt_no', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%"));
        }

        return ApiResponse::success($query->paginate($request->integer('per_page', 15)));
    }

    public function courierShow(int $id): JsonResponse
    {
        return ApiResponse::success(
            CourierCollection::with(['courier', 'warehouse', 'category', 'paymentMethod'])->findOrFail($id)
        );
    }

    public function courierStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection_date' => ['required', 'date'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'courier_id' => ['required', 'integer', 'exists:couriers,id'],
            'courier_category_id' => ['required', 'integer', 'exists:courier_categories,id'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $collection = $this->service->collectCourierDue($data, $request->user()->id);

        return ApiResponse::success($collection, 'Courier due collection recorded.', [], 201);
    }
}
