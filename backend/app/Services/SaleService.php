<?php

namespace App\Services;

use App\Exceptions\FinancialException;
use App\Models\AccountingSetting;
use App\Models\CourierShipment;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\TaxSetting;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        protected StockService $stock,
        protected JournalPoster $journal,
        protected LedgerService $ledger,
        protected NumberingService $numbering,
    ) {
    }

    public function create(array $data, int $userId): Sale
    {
        $settings = AccountingSetting::first();
        if (! $settings) {
            throw new FinancialException('Accounting settings are not configured for this company.');
        }

        $tax = TaxSetting::first();
        $taxEnabled = (bool) ($tax?->enabled);
        $taxRate = $taxEnabled ? Money::normalize($tax->rate ?? 0) : '0';

        $items = $data['items'];
        if (! $items) {
            throw new FinancialException('A sale requires at least one product.');
        }

        // Pre-check stock so we never post a partially fulfilled sale.
        foreach ($items as $item) {
            $available = $this->stock->balance($data['warehouse_id'], $item['product_id'])->quantity;
            if (Money::greaterThan(Money::normalize($item['quantity']), $available)
                && ! ($data['allow_negative'] ?? false)) {
                throw new \App\Exceptions\StockException(
                    "Insufficient stock for product {$item['product_id']}. Available: {$available}."
                );
            }
        }

        return DB::transaction(function () use ($data, $items, $userId, $settings, $taxRate, $taxEnabled) {
            $subtotal = '0';
            $taxAmount = '0';
            $cogs = '0';

            foreach ($items as $item) {
                $lineSubtotal = Money::mul(Money::normalize($item['quantity']), Money::normalize($item['unit_price']));
                $lineDiscount = Money::normalize($item['discount_amount'] ?? 0);
                $lineNet = Money::sub($lineSubtotal, $lineDiscount);
                $lineTax = $taxEnabled ? Money::mul($lineNet, Money::div($taxRate, '100')) : '0';

                $subtotal = Money::add($subtotal, $lineSubtotal);
                $taxAmount = Money::add($taxAmount, $lineTax);
            }

            $discount = Money::normalize($data['discount_amount'] ?? 0);
            $total = Money::add(Money::sub($subtotal, $discount), $taxAmount);
            $received = Money::normalize($data['received_amount'] ?? 0);
            if (Money::greaterThan($received, $total)) {
                throw new FinancialException('Received amount cannot exceed the sale total.');
            }
            $due = Money::sub($total, $received);

            $date = Carbon::parse($data['sale_date']);
            $sale = Sale::create([
                'tenant_id' => app(TenantContext::class)->id(),
                'invoice_no' => $this->numbering->next('sale_invoice', $date),
                'sale_date' => $date,
                'warehouse_id' => $data['warehouse_id'],
                'customer_id' => $data['customer_id'],
                'remarks' => $data['remarks'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'received_amount' => $received,
                'due_amount' => $due,
                'payment_status' => Money::isZero($due) ? 'paid' : (Money::isZero($received) ? 'unpaid' : 'partial'),
                'courier_enabled' => (bool) ($data['courier_enabled'] ?? false),
                'courier_id' => $data['courier_id'] ?? null,
                'courier_charge' => Money::normalize($data['courier_charge'] ?? 0),
                'cod_amount' => Money::normalize($data['cod_amount'] ?? 0),
                'courier_remarks' => $data['courier_remarks'] ?? null,
                'status' => 'active',
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $quantity = Money::normalize($item['quantity']);
                $unitPrice = Money::normalize($item['unit_price']);
                $lineSubtotal = Money::mul($quantity, $unitPrice);
                $lineDiscount = Money::normalize($item['discount_amount'] ?? 0);
                $lineNet = Money::sub($lineSubtotal, $lineDiscount);
                $lineTax = $taxEnabled ? Money::mul($lineNet, Money::div($taxRate, '100')) : '0';

                $unitCost = $this->stock->issue(
                    $sale->warehouse_id,
                    $item['product_id'],
                    $quantity,
                    'sale_out',
                    'sale',
                    $sale->id,
                    $date,
                    (bool) ($data['allow_negative'] ?? false)
                );

                $lineCogs = Money::mul($quantity, $unitCost);
                $cogs = Money::add($cogs, $lineCogs);

                SaleItem::create([
                    'tenant_id' => $sale->tenant_id,
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'product_name' => \App\Models\Product::find($item['product_id'])?->name ?? 'Product',
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $lineDiscount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => Money::add($lineNet, $lineTax),
                    'unit_cost' => $unitCost,
                    'cogs_amount' => $lineCogs,
                ]);
            }

            $netRevenue = Money::sub($subtotal, $discount);
            $lines = [];

            if (! Money::isZero($received)) {
                $lines[] = ['account_id' => $settings->cash_account_id, 'debit' => $received, 'credit' => '0'];
            }
            if (! Money::isZero($due)) {
                $lines[] = ['account_id' => $settings->ar_account_id, 'debit' => $due, 'credit' => '0'];
            }
            if (! Money::isZero($netRevenue)) {
                $lines[] = ['account_id' => $settings->sales_account_id, 'debit' => '0', 'credit' => $netRevenue];
            }
            if (! Money::isZero($taxAmount)) {
                $lines[] = ['account_id' => $settings->tax_account_id, 'debit' => '0', 'credit' => $taxAmount];
            }
            if (! Money::isZero($cogs)) {
                $lines[] = ['account_id' => $settings->cogs_account_id, 'debit' => $cogs, 'credit' => '0'];
                $lines[] = ['account_id' => $settings->inventory_account_id, 'debit' => '0', 'credit' => $cogs];
            }

            $entry = $this->journal->post([
                'reference_type' => 'sale',
                'reference_id' => $sale->id,
                'description' => "Sale {$sale->invoice_no}",
                'date' => $date,
                'lines' => $lines,
                'idempotency_key' => "sale-{$sale->id}",
                'created_by' => $userId,
            ]);

            $sale->journal_entry_id = $entry->id;
            $sale->save();

            if (! Money::isZero($received)) {
                SalePayment::create([
                    'tenant_id' => $sale->tenant_id,
                    'sale_id' => $sale->id,
                    'payment_date' => $date,
                    'amount' => $received,
                    'payment_method_id' => $data['payment_method_id'] ?? $this->defaultPaymentMethod(),
                    'reference' => $data['payment_reference'] ?? null,
                    'journal_entry_id' => $entry->id,
                    'recorded_by' => $userId,
                ]);
            }

            // Customer ledger: sale increases the due, cash and COD reduce it.
            $this->ledger->record('customer', $sale->customer_id, $date, 'sale', $sale->id,
                "Sale {$sale->invoice_no}", $total, '0', $entry->id, $entry->entry_no);
            if (! Money::isZero($received)) {
                $this->ledger->record('customer', $sale->customer_id, $date, 'sale_payment', $sale->id,
                    'Cash received', '0', $received, $entry->id, $entry->entry_no);
            }

            if ($sale->courier_enabled && $sale->courier_id && ! Money::isZero($sale->cod_amount)) {
                $cod = Money::lessThan($sale->cod_amount, $due) ? $sale->cod_amount : $due;
                $this->transferCodToCourier($sale, $cod, $date, $entry);
            }

            if ($sale->courier_enabled && $sale->courier_id) {
                CourierShipment::create([
                    'tenant_id' => $sale->tenant_id,
                    'sale_id' => $sale->id,
                    'courier_id' => $sale->courier_id,
                    'consignment_no' => $data['consignment_no'] ?? null,
                    'tracking_no' => $data['tracking_no'] ?? null,
                    'courier_charge' => $sale->courier_charge,
                    'cod_amount' => $sale->cod_amount,
                    'remarks' => $sale->courier_remarks,
                    'status' => 'in_transit',
                ]);
            }

            return $sale->load(['items', 'customer', 'warehouse']);
        });
    }

    public function collectDue(Sale $sale, string $amount, ?int $paymentMethodId, ?string $reference, int $userId, ?string $key = null): SalePayment
    {
        $amount = Money::normalize($amount);

        if (Money::isZero($amount) || Money::lessThan($amount, '0')) {
            throw new FinancialException('Collection amount must be greater than zero.');
        }
        if (Money::greaterThan($amount, $sale->due_amount)) {
            throw new FinancialException('Collection exceeds the outstanding due amount.');
        }

        return DB::transaction(function () use ($sale, $amount, $paymentMethodId, $reference, $userId, $key) {
            $settings = AccountingSetting::first();
            $date = Carbon::now();

            $entry = $this->journal->post([
                'reference_type' => 'sale_due_collection',
                'reference_id' => $sale->id,
                'description' => "Due collection for {$sale->invoice_no}",
                'date' => $date,
                'lines' => [
                    ['account_id' => $settings->cash_account_id, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $settings->ar_account_id, 'debit' => '0', 'credit' => $amount],
                ],
                'idempotency_key' => $key ?? "due-collection-{$sale->id}-".md5($amount.$reference),
                'created_by' => $userId,
            ]);

            $payment = SalePayment::create([
                'tenant_id' => $sale->tenant_id,
                'sale_id' => $sale->id,
                'payment_date' => $date,
                'amount' => $amount,
                'payment_method_id' => $paymentMethodId ?? $this->defaultPaymentMethod(),
                'reference' => $reference,
                'journal_entry_id' => $entry->id,
                'recorded_by' => $userId,
            ]);

            $this->ledger->record('customer', $sale->customer_id, $date, 'due_collection', $sale->id,
                "Due collection {$sale->invoice_no}", '0', $amount, $entry->id, $entry->entry_no);

            $sale->received_amount = Money::add($sale->received_amount, $amount);
            $sale->due_amount = Money::sub($sale->due_amount, $amount);
            $sale->payment_status = Money::isZero($sale->due_amount) ? 'paid' : 'partial';
            $sale->save();

            return $payment;
        });
    }

    public function markFullyPaid(Sale $sale, int $userId, ?int $paymentMethodId = null): ?SalePayment
    {
        if (Money::isZero($sale->due_amount)) {
            return null;
        }

        return $this->collectDue($sale, $sale->due_amount, $paymentMethodId, 'full payment', $userId, "full-payment-{$sale->id}");
    }

    public function reverse(Sale $sale, int $userId, string $reason = 'Sale cancelled'): void
    {
        if ($sale->status === 'cancelled') {
            throw new FinancialException('This sale has already been cancelled.');
        }

        DB::transaction(function () use ($sale, $userId, $reason) {
            foreach ($sale->items as $item) {
                $this->stock->receive(
                    $sale->warehouse_id,
                    $item->product_id,
                    Money::sub($item->quantity, $item->returned_quantity),
                    $item->unit_cost,
                    'sales_return_in',
                    'sale_cancellation',
                    $sale->id,
                    Carbon::now()
                );
            }

            if ($sale->journal_entry_id) {
                $this->journal->reverse(\App\Models\JournalEntry::findOrFail($sale->journal_entry_id), $reason);
            }

            $date = Carbon::now();
            $this->ledger->record('customer', $sale->customer_id, $date, 'sale_cancellation', $sale->id,
                $reason, '0', Money::sub($sale->total_amount, $sale->received_amount), null, null);

            $sale->status = 'cancelled';
            $sale->updated_by = $userId;
            $sale->save();
        });
    }

    private function transferCodToCourier(Sale $sale, string $amount, Carbon $date, \App\Models\JournalEntry $saleEntry): void
    {
        if (Money::isZero($amount)) {
            return;
        }

        $settings = AccountingSetting::first();
        $entry = $this->journal->post([
            'reference_type' => 'courier_cod_transfer',
            'reference_id' => $sale->id,
            'description' => "COD receivable transferred to courier for {$sale->invoice_no}",
            'date' => $date,
            'lines' => [
                ['account_id' => $settings->courier_receivable_account_id, 'debit' => $amount, 'credit' => '0'],
                ['account_id' => $settings->ar_account_id, 'debit' => '0', 'credit' => $amount],
            ],
            'idempotency_key' => "cod-transfer-{$sale->id}",
        ]);

        $this->ledger->record('customer', $sale->customer_id, $date, 'courier_cod_transfer', $sale->id,
            'COD transferred to courier', '0', $amount, $entry->id, $entry->entry_no);
        $this->ledger->record('courier', $sale->courier_id, $date, 'courier_cod_transfer', $sale->id,
            "COD from {$sale->invoice_no}", $amount, '0', $entry->id, $entry->entry_no);
    }

    private function defaultPaymentMethod(): ?int
    {
        return \App\Models\PaymentMethod::where('type', 'cash')->first()?->id;
    }
}
