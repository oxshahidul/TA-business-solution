<?php

namespace App\Services;

use App\Models\NumberSequence;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NumberingService
{
    /**
     * Atomically issue the next tenant-scoped document number.
     */
    public function next(string $key, ?Carbon $date = null, ?string $overridePrefix = null): string
    {
        $date ??= Carbon::now();

        return DB::transaction(function () use ($key, $date, $overridePrefix): string {
            $sequence = NumberSequence::withoutGlobalScopes()
                ->where('tenant_id', app(TenantContext::class)->id())
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = new NumberSequence([
                    'tenant_id' => app(TenantContext::class)->id(),
                    'key' => $key,
                    'prefix' => strtoupper(substr($key, 0, 3)),
                    'padding' => 5,
                    'next_value' => 1,
                    'reset_frequency' => 'never',
                ]);
                $sequence->save();
            }

            $value = (int) $sequence->next_value;

            $tokens = [
                '{Y}' => $date->format('Y'),
                '{y}' => $date->format('y'),
                '{M}' => $date->format('m'),
                '{D}' => $date->format('d'),
            ];

            $prefix = strtr((string) ($overridePrefix ?? $sequence->prefix ?? ''), $tokens);
            $suffix = strtr((string) ($sequence->suffix ?? ''), $tokens);

            $sequence->next_value = $value + 1;
            $sequence->save();

            return $prefix.str_pad((string) $value, (int) $sequence->padding, '0', STR_PAD_LEFT).$suffix;
        });
    }

    public function seedDefaults(): void
    {
        $defaults = [
            'sale_invoice' => 'INV',
            'purchase_ref' => 'PUR',
            'transfer_ref' => 'TRF',
            'return_ref' => 'RET',
            'customer_receipt' => 'RCP',
            'courier_receipt' => 'CRC',
            'journal_entry' => 'JV',
            'expense_ref' => 'EXP',
        ];

        foreach ($defaults as $key => $prefix) {
            NumberSequence::firstOrCreate(
                ['key' => $key],
                [
                    'tenant_id' => app(TenantContext::class)->id(),
                    'prefix' => $prefix.'-{Y}',
                    'padding' => 5,
                    'next_value' => 1,
                    'reset_frequency' => 'never',
                ]
            );
        }
    }
}
