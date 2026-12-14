<?php

namespace App\Services;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\WarehouseTransfer;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function warehouseTransfers(array $filters): array
    {
        $query = WarehouseTransfer::with(['sourceWarehouse', 'destinationWarehouse', 'items'])
            ->latest('transfer_date')
            ->latest('id');

        if (! empty($filters['from_date'])) {
            $query->whereDate('transfer_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('transfer_date', '<=', $filters['to_date']);
        }
        if (! empty($filters['source_warehouse_id'])) {
            $query->where('source_warehouse_id', $filters['source_warehouse_id']);
        }
        if (! empty($filters['destination_warehouse_id'])) {
            $query->where('destination_warehouse_id', $filters['destination_warehouse_id']);
        }
        if (! empty($filters['product_id'])) {
            $query->whereHas('items', fn ($q) => $q->where('product_id', $filters['product_id']));
        }

        return ['rows' => $query->limit(500)->get()];
    }

    public function customerLedger(array $filters): array
    {
        $query = CustomerLedger::query()->orderBy('transaction_date')->orderBy('id');

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('transaction_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('transaction_date', '<=', $filters['to_date']);
        }

        $rows = $query->limit(500)->get();
        $totalDebit = $rows->reduce(fn ($c, $r) => Money::add($c, $r->debit), '0');
        $totalCredit = $rows->reduce(fn ($c, $r) => Money::add($c, $r->credit), '0');
        $closing = $rows->last()?->running_balance ?? '0';

        return [
            'rows' => $rows,
            'summary' => [
                'opening_balance' => '0.0000',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'closing_balance' => $closing,
            ],
        ];
    }

    public function stockStatement(array $filters): array
    {
        $query = StockMovement::query()
            ->select(
                'product_id',
                'warehouse_id',
                DB::raw("SUM(CASE WHEN movement_type IN ('opening', 'adjustment') THEN quantity ELSE 0 END) as opening_and_adj"),
                DB::raw("SUM(CASE WHEN movement_type = 'purchase' THEN quantity ELSE 0 END) as purchase_qty"),
                DB::raw("SUM(CASE WHEN movement_type = 'sale' THEN ABS(quantity) ELSE 0 END) as sale_qty"),
                DB::raw("SUM(CASE WHEN movement_type = 'transfer_in' THEN quantity ELSE 0 END) as transfer_in"),
                DB::raw("SUM(CASE WHEN movement_type = 'transfer_out' THEN ABS(quantity) ELSE 0 END) as transfer_out"),
                DB::raw("SUM(CASE WHEN movement_type = 'sales_return' THEN quantity ELSE 0 END) as return_qty"),
                DB::raw('SUM(quantity) as closing_stock')
            )
            ->groupBy('product_id', 'warehouse_id');

        if (! empty($filters['to_date'])) {
            $query->whereDate('movement_date', '<=', $filters['to_date']);
        }
        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        return ['rows' => $query->limit(500)->get()];
    }

    public function stockValuation(array $filters): array
    {
        $query = StockBalance::with(['product', 'warehouse']);

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        $rows = $query->limit(500)->get();
        $totalValue = $rows->reduce(fn ($c, $r) => Money::add($c, $r->total_value), '0');

        return [
            'rows' => $rows,
            'summary' => ['total_stock_value' => $totalValue],
        ];
    }

    public function salesStatement(array $filters): array
    {
        $query = Sale::with(['customer', 'warehouse'])->where('status', 'active')->latest('sale_date');

        if (! empty($filters['from_date'])) {
            $query->whereDate('sale_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('sale_date', '<=', $filters['to_date']);
        }
        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $rows = $query->limit(500)->get();

        return [
            'rows' => $rows,
            'summary' => [
                'total_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->total_amount), '0'),
                'received_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->received_amount), '0'),
                'due_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->due_amount), '0'),
            ],
        ];
    }

    public function productWiseSales(array $filters): array
    {
        $query = SaleItem::query()
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(line_total) as total_sales')
            )
            ->whereHas('sale', function ($q) use ($filters) {
                $q->where('status', 'active');
                if (! empty($filters['warehouse_id'])) {
                    $q->where('warehouse_id', $filters['warehouse_id']);
                }
                if (! empty($filters['customer_id'])) {
                    $q->where('customer_id', $filters['customer_id']);
                }
            })
            ->groupBy('product_id', 'product_name');

        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        return ['rows' => $query->limit(500)->get()];
    }

    public function profitStatement(array $filters): array
    {
        $salesQuery = Sale::where('status', 'active');
        $returnsQuery = SalesReturn::where('status', 'active');
        $expensesQuery = Expense::query();

        if (! empty($filters['from_date'])) {
            $salesQuery->whereDate('sale_date', '>=', $filters['from_date']);
            $returnsQuery->whereDate('return_date', '>=', $filters['from_date']);
            $expensesQuery->whereDate('expense_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $salesQuery->whereDate('sale_date', '<=', $filters['to_date']);
            $returnsQuery->whereDate('return_date', '<=', $filters['to_date']);
            $expensesQuery->whereDate('expense_date', '<=', $filters['to_date']);
        }
        if (! empty($filters['warehouse_id'])) {
            $salesQuery->where('warehouse_id', $filters['warehouse_id']);
            $returnsQuery->where('warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['customer_id'])) {
            $salesQuery->where('customer_id', $filters['customer_id']);
            $returnsQuery->where('customer_id', $filters['customer_id']);
        }

        $grossSales = Money::normalize($salesQuery->sum('subtotal'));
        $discounts = Money::normalize($salesQuery->sum('discount_amount'));
        $returns = Money::normalize($returnsQuery->sum('total_amount'));
        $netSales = Money::sub(Money::sub($grossSales, $discounts), $returns);
        $cogs = Money::normalize(
            SaleItem::whereHas('sale', function ($q) use ($filters) {
                $q->where('status', 'active');
                if (! empty($filters['from_date'])) {
                    $q->whereDate('sale_date', '>=', $filters['from_date']);
                }
                if (! empty($filters['to_date'])) {
                    $q->whereDate('sale_date', '<=', $filters['to_date']);
                }
                if (! empty($filters['warehouse_id'])) {
                    $q->where('warehouse_id', $filters['warehouse_id']);
                }
                if (! empty($filters['customer_id'])) {
                    $q->where('customer_id', $filters['customer_id']);
                }
            })->sum(DB::raw('quantity * unit_cost'))
        );
        $grossProfit = Money::sub($netSales, $cogs);
        $operatingExpenses = Money::normalize($expensesQuery->sum('amount'));
        $netProfit = Money::sub($grossProfit, $operatingExpenses);

        return [
            'summary' => [
                'gross_sales' => $grossSales,
                'discounts' => $discounts,
                'returns' => $returns,
                'net_sales' => $netSales,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'operating_expenses' => $operatingExpenses,
                'net_profit' => $netProfit,
            ],
        ];
    }

    public function customerDues(array $filters): array
    {
        $query = Customer::query()->orderBy('name');
        if (! empty($filters['customer_id'])) {
            $query->where('id', $filters['customer_id']);
        }
        $rows = $query->limit(500)->get();

        return [
            'rows' => $rows,
            'summary' => [
                'total_due' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->current_balance), '0'),
            ],
        ];
    }

    public function courierDues(array $filters): array
    {
        $query = Courier::query()->orderBy('name');
        if (! empty($filters['courier_id'])) {
            $query->where('id', $filters['courier_id']);
        }
        $rows = $query->limit(500)->get();

        return [
            'rows' => $rows,
            'summary' => [
                'total_due' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->current_balance), '0'),
            ],
        ];
    }

    public function purchaseStatement(array $filters): array
    {
        $query = Purchase::with(['supplier', 'warehouse'])->where('status', 'active')->latest('purchase_date');

        if (! empty($filters['from_date'])) {
            $query->whereDate('purchase_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('purchase_date', '<=', $filters['to_date']);
        }
        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        $rows = $query->limit(500)->get();

        return [
            'rows' => $rows,
            'summary' => [
                'total_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->total_amount), '0'),
                'paid_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->paid_amount), '0'),
                'due_amount' => $rows->reduce(fn ($c, $r) => Money::add($c, $r->due_amount), '0'),
            ],
        ];
    }
}
