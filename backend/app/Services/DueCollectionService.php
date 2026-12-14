<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AccountingSetting;
use App\Models\Courier;
use App\Models\CourierCollection;
use App\Models\Customer;
use App\Models\CustomerDueCollection;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DueCollectionService
{
    public function __construct(
        protected NumberingService $numbering,
        protected JournalPoster $journals,
        protected LedgerService $ledgers,
    ) {}

    public function collectCustomerDue(array $data, int $userId): CustomerDueCollection
    {
        $amount = Money::normalize($data['amount']);
        if (bccomp($amount, '0', 4) <= 0) {
            throw new BusinessRuleException('Collection amount must be greater than zero.');
        }

        $settings = AccountingSetting::firstOrFail();

        return DB::transaction(function () use ($data, $amount, $userId, $settings) {
            $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);
            $sale = ! empty($data['sale_id']) ? Sale::lockForUpdate()->findOrFail($data['sale_id']) : null;

            if ($sale && bccomp($amount, $sale->due_amount, 4) > 0) {
                throw new BusinessRuleException('Collection amount cannot exceed the invoice due amount.');
            }

            $date = Carbon::parse($data['collection_date']);
            $receiptNo = $this->numbering->next('customer_due_collection', $date);

            $collection = CustomerDueCollection::create([
                'receipt_no' => $receiptNo,
                'collection_date' => $date->toDateString(),
                'warehouse_id' => $data['warehouse_id'],
                'customer_id' => $customer->id,
                'payment_method_id' => $data['payment_method_id'] ?? PaymentMethod::value('id'),
                'amount' => $amount,
                'reference' => $data['reference'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $cashAccountId = $this->resolveCashAccount($collection->payment_method_id, $settings);

            $entry = $this->journals->post([
                'entry_date' => $date,
                'reference_type' => 'customer_due_collection',
                'reference_id' => $collection->id,
                'description' => "Customer due collection {$receiptNo}",
                'created_by' => $userId,
                'lines' => [
                    ['account_id' => $cashAccountId, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $settings->ar_account_id, 'debit' => '0', 'credit' => $amount],
                ],
            ]);

            $collection->update(['journal_entry_id' => $entry->id]);

            $this->ledgers->record(
                'customer',
                $customer->id,
                $date,
                'customer_due_collection',
                $collection->id,
                "Due collection {$receiptNo}",
                '0',
                $amount,
                $entry->id
            );

            if ($sale) {
                $newReceived = Money::add($sale->received_amount, $amount);
                $newDue = Money::sub($sale->due_amount, $amount);
                $sale->update([
                    'received_amount' => $newReceived,
                    'due_amount' => $newDue,
                    'payment_status' => Money::isZero($newDue) ? 'paid' : 'partial',
                ]);
            }

            return $collection->fresh();
        });
    }

    public function collectCourierDue(array $data, int $userId): CourierCollection
    {
        $amount = Money::normalize($data['amount']);
        if (bccomp($amount, '0', 4) <= 0) {
            throw new BusinessRuleException('Collection amount must be greater than zero.');
        }

        $settings = AccountingSetting::firstOrFail();

        return DB::transaction(function () use ($data, $amount, $userId, $settings) {
            $courier = Courier::lockForUpdate()->findOrFail($data['courier_id']);
            $date = Carbon::parse($data['collection_date']);
            $receiptNo = $this->numbering->next('courier_collection', $date);

            $collection = CourierCollection::create([
                'receipt_no' => $receiptNo,
                'collection_date' => $date->toDateString(),
                'warehouse_id' => $data['warehouse_id'],
                'courier_id' => $courier->id,
                'category_id' => $data['courier_category_id'],
                'payment_method_id' => $data['payment_method_id'] ?? PaymentMethod::value('id'),
                'amount' => $amount,
                'reference' => $data['reference'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $cashAccountId = $this->resolveCashAccount($collection->payment_method_id, $settings);

            $entry = $this->journals->post([
                'entry_date' => $date,
                'reference_type' => 'courier_collection',
                'reference_id' => $collection->id,
                'description' => "Courier due collection {$receiptNo}",
                'created_by' => $userId,
                'lines' => [
                    ['account_id' => $cashAccountId, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $settings->courier_receivable_account_id ?? $settings->ar_account_id, 'debit' => '0', 'credit' => $amount],
                ],
            ]);

            $collection->update(['journal_entry_id' => $entry->id]);

            $this->ledgers->record(
                'courier',
                $courier->id,
                $date,
                'courier_collection',
                $collection->id,
                "Courier collection {$receiptNo}",
                '0',
                $amount,
                $entry->id
            );

            return $collection->fresh();
        });
    }

    private function resolveCashAccount(?int $paymentMethodId, AccountingSetting $settings): int
    {
        if ($paymentMethodId) {
            $pm = PaymentMethod::find($paymentMethodId);
            if ($pm && $pm->account_id) {
                return $pm->account_id;
            }
        }

        return $settings->cash_account_id;
    }
}
