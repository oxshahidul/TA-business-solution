<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function show(Request $request, string $type): JsonResponse
    {
        $filters = $request->all();
        $data = match ($type) {
            'warehouse-transfers' => $this->reports->warehouseTransfers($filters),
            'customer-ledger' => $this->reports->customerLedger($filters),
            'stock-statement' => $this->reports->stockStatement($filters),
            'stock-valuation' => $this->reports->stockValuation($filters),
            'sales-statement' => $this->reports->salesStatement($filters),
            'product-wise-sales' => $this->reports->productWiseSales($filters),
            'profit-statement' => $this->reports->profitStatement($filters),
            'customer-dues' => $this->reports->customerDues($filters),
            'courier-dues' => $this->reports->courierDues($filters),
            'purchase-statement' => $this->reports->purchaseStatement($filters),
            default => abort(404, 'Unknown report type.'),
        };

        return ApiResponse::success($data);
    }
}
