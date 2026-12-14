<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AccountingSetting;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnService
{
    public function __construct(
        protected NumberingService $numbering,
        protected StockService $stock,
        protected JournalPoster $journals,
        protected LedgerService $ledgers,
    ) {}

    public function create(array $data, int $userId): SalesReturn
    {
        $items = $data['items'] ?? [];
        if (empty($items)) {
            throw new BusinessRuleException('At least one return item is required.');
        }

        $settings = AccountingSetting::firstOrFail();

        return DB::transaction(function () use ($data, $items, $userId, $settings) {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($data['sale_id']);
            if ($sale->status !== 'active') {
                throw new BusinessRuleException('Cannot return items from a cancelled sale.');
            }

            $date = Carbon::parse($data['return_date']);
            $returnNo = $this->numbering->next('sales_return', $date);

            $subtotal = '0';
            $totalTax = '0';
            $totalCost = '0';
            $preparedItems = [];

            foreach ($items as $row) {
                $saleItem = SaleItem::lockForUpdate()->findOrFail($row['sale_item_id']);
                if ((int) $saleItem->sale_id !== (int) $sale->id) {
                    throw new BusinessRuleException('Selected item does not belong to the original sale.');
                }

                $qty = Money::normalize($row['quantity']);
                if (bccomp($qty, '0', 4) <= 0) {
                    throw new BusinessRuleException('Return quantity must be greater than zero.');
                }

                $alreadyReturned = SalesReturnItem::where('sale_item_id', $saleItem->id)
                    ->whereHas('salesReturn', fn ($q) => $q->where('status', 'active'))
                    ->sum('quantity');

                $remaining = Money::sub($saleItem->quantity, Money::normalize($alreadyReturned));
                if (bccomp($qty, $remaining, 4) > 0) {
                    throw ValidationException::withMessages([
                        'items' => ["Return quantity exceeds remaining returnable quantity for {$saleItem->product_name}."],
                    ]);
                }

                $lineSubtotal = Money::mul($qty, $saleItem->unit_price);
                $lineTax = Money::mul($lineSubtotal, Money::div($saleItem->tax_rate ?? 0, '100'));
                $lineCost = Money::mul($qty, $saleItem->unit_cost ?? 0);

                $subtotal = Money::add($subtotal, $lineSubtotal);
                $totalTax = Money::add($totalTax, $lineTax);
                $totalCost = Money::add($totalCost, $lineCost);

                $preparedItems[] = [
                    'sale_item' => $saleItem,
                    'qty' => $qty,
                    'line_subtotal' => $lineSubtotal,
                    'line_tax' => $lineTax,
                    'line_cost' => $lineCost,
                ];
            }

            $totalAmount = Money::add($subtotal, $totalTax);

            $return = SalesReturn::create([
                'return_no' => $returnNo,
                'return_date' => $date->toDateString(),
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'warehouse_id' => $data['warehouse_id'] ?? $sale->warehouse_id,
                'reason' => $data['reason'] ?? null,
                'total_amount' => $totalAmount,
                'status' => 'active',
                'created_by' => $userId,
            ]);

            foreach ($preparedItems as $item) {
                /** @var SaleItem $si */
                $si = $item['sale_item'];
                SalesReturnItem::create([
                    'sales_return_id' => $return->id,
                    'sale_item_id' => $si->id,
                    'product_id' => $si->product_id,
                    'quantity' => $item['qty'],
                    'unit_cost' => $si->unit_cost ?? '0',
                ]);

                $this->stock->receive(
                    $return->warehouse_id,
                    $si->product_id,
                    $item['qty'],
                    $si->unit_cost ?? '0',
                    $date,
                    'sales_return',
                    $return->id,
                    $userId,
                    "Sales return {$returnNo}"
                );
            }

            $revenueAccountId = $settings->sales_return_account_id ?? $settings->sales_account_id;
            $lines = [
                ['account_id' => $revenueAccountId, 'debit' => $subtotal, 'credit' => '0'],
                ['account_id' => $settings->ar_account_id, 'debit' => '0', 'credit' => $totalAmount],
            ];
            if (! Money::isZero($totalTax)) {
                $lines[] = ['account_id' => $settings->tax_account_id, 'debit' => $totalTax, 'credit' => '0'];
            }
            if (! Money::isZero($totalCost)) {
                $lines[] = ['account_id' => $settings->inventory_account_id, 'debit' => $totalCost, 'credit' => '0'];
                $lines[] = ['account_id' => $settings->cogs_account_id, 'debit' => '0', 'credit' => $totalCost];
            }

            $entry = $this->journals->post([
                'entry_date' => $date,
                'reference_type' => 'sales_return',
                'reference_id' => $return->id,
                'description' => "Sales return {$returnNo} for {$sale->invoice_no}",
                'created_by' => $userId,
                'lines' => $lines,
            ]);

            $return->update(['journal_entry_id' => $entry->id]);

            $this->ledgers->record(
                'customer',
                $sale->customer_id,
                $date,
                'sales_return',
                $return->id,
                "Sales return {$returnNo}",
                '0',
                $totalAmount,
                $entry->id
            );

            return $return->fresh();
        });
    }

    public function reverse(SalesReturn $return, int $userId, string $reason): SalesReturn
    {
        if ($return->status === 'cancelled') {
            throw new BusinessRuleException('Sales return is already cancelled.');
        }

        return DB::transaction(function () use ($return, $userId, $reason) {
            if ($return->journal_entry_id) {
                $this->journals->reverse($return->journal_entry_id, Carbon::now(), $reason, $userId);
            }
            $return->update(['status' => 'cancelled']);

            return $return->fresh();
        });
    }
}
