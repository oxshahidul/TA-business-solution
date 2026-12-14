<?php

namespace App\Services;

use App\Exceptions\FinancialException;
use App\Models\AccountingSetting;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\TaxSetting;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected StockService $stock,
        protected JournalPoster $journal,
        protected LedgerService $ledger,
        protected NumberingService $numbering,
    ) {
    }

    public function create(array $data, int $userId): Purchase
    {
        $settings = AccountingSetting::first();
        if (! $settings) {
            throw new FinancialException('Accounting settings are not configured for this company.');
        }

        $tax = TaxSetting::first();
        $taxEnabled = (bool) ($tax?->enabled);
        $taxRate = $taxEnabled ? Money::normalize($tax->rate ?? 0) : '0';

        if (! $data['items']) {
            throw new FinancialException('A purchase requires at least one product.');
        }

        return DB::transaction(function () use ($data, $userId, $settings, $taxRate, $taxEnabled) {
            $date = Carbon::parse($data['purchase_date']);
            $subtotal = '0';
            $taxAmount = '0';

            foreach ($data['items'] as $item) {
                $line = Money::mul(Money::normalize($item['quantity']), Money::normalize($item['unit_price']));
                $subtotal = Money::add($subtotal, $line);
                if ($taxEnabled) {
                    $taxAmount = Money::add($taxAmount, Money::mul($line, Money::div($taxRate, '100')));
                }
            }

            $total = Money::add($subtotal, $taxAmount);
            $paid = Money::normalize($data['paid_amount'] ?? 0);
            if (Money::greaterThan($paid, $total)) {
                throw new FinancialException('Paid amount cannot exceed the purchase total.');
            }
            $due = Money::sub($total, $paid);

            $purchase = Purchase::create([
                'tenant_id' => app(TenantContext::class)->id(),
                'purchase_ref' => $this->numbering->next('purchase_ref', $date),
                'challan_no' => $data['challan_no'] ?? null,
                'purchase_date' => $date,
                'warehouse_id' => $data['warehouse_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => Money::isZero($due) ? 'paid' : (Money::isZero($paid) ? 'unpaid' : 'partial'),
                'status' => 'active',
                'created_by' => $userId,
            ]);

            foreach ($data['items'] as $item) {
                $quantity = Money::normalize($item['quantity']);
                $unitPrice = Money::normalize($item['unit_price']);
                $line = Money::mul($quantity, $unitPrice);
                $lineTax = $taxEnabled ? Money::mul($line, Money::div($taxRate, '100')) : '0';

                $this->stock->receive(
                    $purchase->warehouse_id,
                    $item['product_id'],
                    $quantity,
                    $unitPrice,
                    'purchase_in',
                    'purchase',
                    $purchase->id,
                    $date
                );

                PurchaseItem::create([
                    'tenant_id' => $purchase->tenant_id,
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => Money::add($line, $lineTax),
                ]);
            }

            $lines = [
                ['account_id' => $settings->inventory_account_id, 'debit' => $subtotal, 'credit' => '0'],
            ];
            if (! Money::isZero($taxAmount)) {
                $lines[] = ['account_id' => $settings->tax_account_id, 'debit' => $taxAmount, 'credit' => '0'];
            }
            if (! Money::isZero($paid)) {
                $lines[] = ['account_id' => $settings->cash_account_id, 'debit' => '0', 'credit' => $paid];
            }
            if (! Money::isZero($due) && $purchase->supplier_id) {
                $lines[] = ['account_id' => $settings->ap_account_id, 'debit' => '0', 'credit' => $due];
            }
            // No supplier selected means the whole amount was paid immediately.
            if ($purchase->supplier_id === null && Money::greaterThan($due, '0')) {
                throw new FinancialException('A supplier is required when a purchase has an outstanding balance.');
            }

            $entry = $this->journal->post([
                'reference_type' => 'purchase',
                'reference_id' => $purchase->id,
                'description' => "Purchase {$purchase->purchase_ref}",
                'date' => $date,
                'lines' => $lines,
                'idempotency_key' => "purchase-{$purchase->id}",
                'created_by' => $userId,
            ]);

            $purchase->journal_entry_id = $entry->id;
            $purchase->save();

            if (! Money::isZero($paid)) {
                PurchasePayment::create([
                    'tenant_id' => $purchase->tenant_id,
                    'purchase_id' => $purchase->id,
                    'payment_date' => $date,
                    'amount' => $paid,
                    'payment_method_id' => $data['payment_method_id'] ?? $this->defaultPaymentMethod(),
                    'reference' => $data['payment_reference'] ?? null,
                    'journal_entry_id' => $entry->id,
                    'recorded_by' => $userId,
                ]);
            }

            if ($purchase->supplier_id) {
                $this->ledger->record('supplier', $purchase->supplier_id, $date, 'purchase', $purchase->id,
                    "Purchase {$purchase->purchase_ref}", '0', $total, $entry->id, $entry->entry_no);
                if (! Money::isZero($paid)) {
                    $this->ledger->record('supplier', $purchase->supplier_id, $date, 'purchase_payment', $purchase->id,
                        'Paid at purchase', $paid, '0', $entry->id, $entry->entry_no);
                }
            }

            return $purchase->load(['items', 'supplier', 'warehouse']);
        });
    }

    public function pay(Purchase $purchase, string $amount, ?int $paymentMethodId, ?string $reference, int $userId, ?string $key = null): PurchasePayment
    {
        $amount = Money::normalize($amount);

        if (Money::isZero($amount) || Money::lessThan($amount, '0')) {
            throw new FinancialException('Payment amount must be greater than zero.');
        }
        if (Money::greaterThan($amount, $purchase->due_amount)) {
            throw new FinancialException('Payment exceeds the outstanding payable amount.');
        }
        if (! $purchase->supplier_id) {
            throw new FinancialException('This purchase has no supplier payable.');
        }

        return DB::transaction(function () use ($purchase, $amount, $paymentMethodId, $reference, $userId, $key) {
            $settings = AccountingSetting::first();
            $date = Carbon::now();

            $entry = $this->journal->post([
                'reference_type' => 'purchase_payment',
                'reference_id' => $purchase->id,
                'description' => "Payment for {$purchase->purchase_ref}",
                'date' => $date,
                'lines' => [
                    ['account_id' => $settings->ap_account_id, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $settings->cash_account_id, 'debit' => '0', 'credit' => $amount],
                ],
                'idempotency_key' => $key ?? "purchase-payment-{$purchase->id}-".md5($amount.$reference),
                'created_by' => $userId,
            ]);

            $payment = PurchasePayment::create([
                'tenant_id' => $purchase->tenant_id,
                'purchase_id' => $purchase->id,
                'payment_date' => $date,
                'amount' => $amount,
                'payment_method_id' => $paymentMethodId ?? $this->defaultPaymentMethod(),
                'reference' => $reference,
                'journal_entry_id' => $entry->id,
                'recorded_by' => $userId,
            ]);

            $this->ledger->record('supplier', $purchase->supplier_id, $date, 'purchase_payment', $purchase->id,
                "Payment {$purchase->purchase_ref}", $amount, '0', $entry->id, $entry->entry_no);

            $purchase->paid_amount = Money::add($purchase->paid_amount, $amount);
            $purchase->due_amount = Money::sub($purchase->due_amount, $amount);
            $purchase->payment_status = Money::isZero($purchase->due_amount) ? 'paid' : 'partial';
            $purchase->save();

            return $payment;
        });
    }

    public function reverse(Purchase $purchase, int $userId, string $reason = 'Purchase cancelled'): void
    {
        if ($purchase->status === 'cancelled') {
            throw new FinancialException('This purchase has already been cancelled.');
        }

        DB::transaction(function () use ($purchase, $userId, $reason) {
            foreach ($purchase->items as $item) {
                $this->stock->issue(
                    $purchase->warehouse_id,
                    $item->product_id,
                    $item->quantity,
                    'purchase_return_out',
                    'purchase_cancellation',
                    $purchase->id,
                    Carbon::now(),
                    true
                );
            }

            if ($purchase->journal_entry_id) {
                $this->journal->reverse(\App\Models\JournalEntry::findOrFail($purchase->journal_entry_id), $reason);
            }

            if ($purchase->supplier_id) {
                $this->ledger->record('supplier', $purchase->supplier_id, Carbon::now(), 'purchase_cancellation',
                    $purchase->id, $reason, $purchase->due_amount, '0');
            }

            $purchase->status = 'cancelled';
            $purchase->save();
        });
    }

    private function defaultPaymentMethod(): ?int
    {
        return \App\Models\PaymentMethod::where('type', 'cash')->first()?->id;
    }
}
