<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectDueRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Models\CompanyProfile;
use App\Models\InvoiceSetting;
use App\Models\Sale;
use App\Services\SaleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function __construct(protected SaleService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = Sale::with(['customer:id,name', 'warehouse:id,name', 'courier:id,name', 'shipments'])
            ->when($request->from, fn ($q) => $q->whereDate('sale_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('sale_date', '<=', $request->to))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->customer_id, fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->search, fn ($q) => $q->where('invoice_no', 'like', "%{$request->search}%"))
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20))
            ->through(fn (Sale $sale) => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'sale_date' => $sale->sale_date?->toDateString(),
                'customer' => $sale->customer?->name,
                'warehouse' => $sale->warehouse?->name,
                'total_amount' => $sale->total_amount,
                'received_amount' => $sale->received_amount,
                'due_amount' => $sale->due_amount,
                'payment_status' => $sale->payment_status,
                'courier_status' => $sale->shipments->first()?->status ?? ($sale->courier_enabled ? 'in_transit' : 'none'),
                'status' => $sale->status,
            ]);

        return ApiResponse::success($rows);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            Sale::with(['items', 'payments', 'customer', 'warehouse', 'courier', 'shipments'])->findOrFail($id)
        );
    }

    public function store(StoreSaleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['allow_negative'] = $request->user()->hasPermissionTo('stock.negative_override');

        $sale = $this->service->create($data, $request->user()->id);

        return ApiResponse::success($sale, 'Sale posted successfully.', status: 201);
    }

    public function collectDue(CollectDueRequest $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $payment = $this->service->collectDue(
            $sale,
            $request->validated('amount'),
            $request->validated('payment_method_id'),
            $request->validated('reference'),
            $request->user()->id,
        );

        return ApiResponse::success($payment, 'Due collected successfully.');
    }

    public function markFullyPaid(int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $payment = $this->service->markFullyPaid($sale, $requestUserId = request()->user()->id);

        return ApiResponse::success([
            'payment' => $payment,
            'sale' => $sale->fresh(),
        ], $payment ? 'Sale marked as fully paid.' : 'Sale already fully paid.');
    }

    public function reverse(int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $this->service->reverse($sale, request()->user()->id, 'Sale cancelled by authorized user');

        return ApiResponse::success($sale->fresh(), 'Sale cancelled and journals reversed.');
    }

    public function invoice(int $id): JsonResponse
    {
        $sale = Sale::with(['items', 'customer', 'warehouse', 'courier', 'payments'])->findOrFail($id);

        return ApiResponse::success([
            'sale' => $sale,
            'company' => CompanyProfile::first(),
            'invoice_settings' => InvoiceSetting::first(),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        if ($sale->status === 'cancelled') {
            return ApiResponse::error('Cancelled sales cannot be edited.', 422);
        }

        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:500'],
            'courier_tracking_no' => ['nullable', 'string', 'max:100'],
            'courier_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $sale->update($data);

        return ApiResponse::success($sale->fresh(['items', 'customer', 'warehouse', 'courier']), 'Sale updated.');
    }

    public function invoicePdf(int $id)
    {
        $sale = Sale::with(['items', 'customer', 'warehouse', 'courier'])->findOrFail($id);
        $company = CompanyProfile::first()?->toArray() ?? [];
        $invoiceConfig = InvoiceSetting::first()?->toArray() ?? [];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', [
            'sale' => $sale,
            'company' => $company,
            'invoiceConfig' => $invoiceConfig,
        ]);

        return $pdf->download("invoice-{$sale->invoice_no}.pdf");
    }
}
