<?php

namespace App\Services;

use App\Exceptions\FinancialException;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The single gateway for posting double-entry journals.
 * Refuses unbalanced postings and is idempotent when a key is supplied.
 */
class JournalPoster
{
    public function __construct(protected NumberingService $numbering)
    {
    }

    /**
     * @param  array{reference_type?: string, reference_id?: int, description?: string, date?: Carbon, lines: array, idempotency_key?: string|null, created_by?: int|null}  $payload
     */
    public function post(array $payload): JournalEntry
    {
        $lines = $payload['lines'] ?? [];
        $idempotencyKey = $payload['idempotency_key'] ?? null;

        if (count($lines) < 2) {
            throw new FinancialException('A journal must contain at least two lines.');
        }

        $debits = [];
        $credits = [];
        foreach ($lines as $line) {
            if (empty($line['account_id'])) {
                throw new FinancialException('Every journal line requires an account.');
            }

            $debit = Money::normalize($line['debit'] ?? 0);
            $credit = Money::normalize($line['credit'] ?? 0);

            if (Money::lessThan($debit, '0') || Money::lessThan($credit, '0')) {
                throw new FinancialException('Journal amounts cannot be negative.');
            }

            if (! Money::isZero($debit) && ! Money::isZero($credit)) {
                throw new FinancialException('A journal line cannot be both debit and credit.');
            }

            if (Money::isZero($debit) && Money::isZero($credit)) {
                throw new FinancialException('A journal line cannot be empty.');
            }

            $debits[] = $debit;
            $credits[] = $credit;
        }

        $totalDebit = Money::add(...$debits);
        $totalCredit = Money::add(...$credits);

        if (! Money::equals($totalDebit, $totalCredit)) {
            throw new FinancialException(
                "Unbalanced journal: debits {$totalDebit} do not equal credits {$totalCredit}."
            );
        }

        /** @var Carbon $date */
        $date = $payload['date'] ?? Carbon::now();

        return DB::transaction(function () use ($payload, $lines, $idempotencyKey, $date, $totalDebit, $totalCredit): JournalEntry {
            if ($idempotencyKey) {
                $existing = JournalEntry::where('idempotency_key', $idempotencyKey)->first();

                if ($existing) {
                    return $existing;
                }
            }

            $entryNo = $this->numbering->next('journal_entry', $date);

            $entry = JournalEntry::create([
                'tenant_id' => app(TenantContext::class)->id(),
                'entry_no' => $entryNo,
                'entry_date' => $date->toDateString(),
                'reference_type' => $payload['reference_type'] ?? null,
                'reference_id' => $payload['reference_id'] ?? null,
                'description' => $payload['description'] ?? null,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'posted',
                'idempotency_key' => $idempotencyKey,
                'created_by' => $payload['created_by'] ?? auth()->id(),
                'posted_at' => now(),
            ]);

            $lineNo = 1;
            foreach ($lines as $line) {
                JournalLine::create([
                    'tenant_id' => app(TenantContext::class)->id(),
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'debit' => Money::normalize($line['debit'] ?? 0),
                    'credit' => Money::normalize($line['credit'] ?? 0),
                    'narration' => $line['narration'] ?? null,
                    'line_no' => $lineNo++,
                ]);
            }

            return $entry->load('lines');
        });
    }

    /**
     * Corrections never edit a posted journal; they post an exact reversal.
     */
    public function reverse(JournalEntry $entry, string $reason = 'Reversal'): JournalEntry
    {
        if ($entry->status === 'reversed') {
            throw new FinancialException('This journal has already been reversed.');
        }

        $reversalLines = $entry->lines->map(fn (JournalLine $line) => [
            'account_id' => $line->account_id,
            'debit' => $line->credit,
            'credit' => $line->debit,
            'narration' => $reason,
        ])->all();

        return DB::transaction(function () use ($entry, $reversalLines, $reason): JournalEntry {
            $reversal = $this->post([
                'reference_type' => 'reversal',
                'reference_id' => $entry->id,
                'description' => $reason.' (reverses '.$entry->entry_no.')',
                'date' => Carbon::now(),
                'lines' => $reversalLines,
                'idempotency_key' => 'reversal-'.$entry->id,
                'created_by' => auth()->id(),
            ]);

            $entry->status = 'reversed';
            $entry->save();

            return $reversal;
        });
    }
}
