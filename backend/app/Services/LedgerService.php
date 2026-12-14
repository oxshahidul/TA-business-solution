<?php

namespace App\Services;

use App\Models\Courier;
use App\Models\CourierLedger;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Maintains running party balances. Debit increases customer/courier dues,
 * credit increases supplier payables.
 */
class LedgerService
{
    public function record(
        string $partyType,
        int $partyId,
        Carbon|string $date,
        string $referenceType,
        int $referenceId,
        string $description,
        string $debit,
        string $credit,
        ?int $journalEntryId = null,
        ?string $entryNo = null
    ): Model {
        [$ledgerModel, $partyModel] = match ($partyType) {
            'customer' => [CustomerLedger::class, Customer::class],
            'supplier' => [SupplierLedger::class, Supplier::class],
            'courier' => [CourierLedger::class, Courier::class],
            default => throw new \InvalidArgumentException("Unknown party type: {$partyType}"),
        };

        $partyColumn = $partyType.'_id';

        return DB::transaction(function () use ($ledgerModel, $partyModel, $partyId, $partyColumn, $date, $referenceType, $referenceId, $description, $debit, $credit, $journalEntryId, $entryNo, $partyType) {
            $last = $ledgerModel::where($partyColumn, $partyId)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $previous = $last ? Money::normalize($last->balance) : '0.0000';
            $delta = $partyType === 'supplier'
                ? Money::sub($credit, $debit)
                : Money::sub($debit, $credit);
            $balance = Money::add($previous, $delta);

            $ledger = $ledgerModel::create([
                $partyColumn => $partyId,
                'transaction_date' => $date instanceof Carbon ? $date->toDateString() : $date,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'entry_no' => $entryNo,
                'description' => $description,
                'debit' => Money::normalize($debit),
                'credit' => Money::normalize($credit),
                'balance' => $balance,
                'journal_entry_id' => $journalEntryId,
            ]);

            $party = $partyModel::find($partyId);
            if ($party) {
                $party->current_balance = $balance;
                $party->save();
            }

            return $ledger;
        });
    }
}
