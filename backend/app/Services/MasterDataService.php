<?php

namespace App\Services;

use App\Models\AccountingSetting;
use App\Support\MasterDataRegistry;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class MasterDataService
{
    public function __construct(
        protected NumberingService $numbering,
        protected JournalPoster $journal,
        protected LedgerService $ledger,
    ) {
    }

    public function list(string $resource, array $filters): LengthAwarePaginator
    {
        $config = MasterDataRegistry::get($resource);
        $model = $config['model'];

        return $model::query()
            ->when($filters['search'] ?? null, function ($query, $search) use ($config) {
                $query->where(function ($q) use ($search, $config) {
                    foreach ($config['search'] as $column) {
                        $q->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->when(($filters['is_active'] ?? null) !== null, fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->orderBy('id', 'desc')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function create(string $resource, array $data, ?UploadedFile $image = null): Model
    {
        $config = MasterDataRegistry::get($resource);
        $modelClass = $config['model'];

        $attributes = $this->attributes($config, $data);
        $attributes['code'] = $this->numbering->next(
            'master_'.$resource,
            null,
            $config['code_prefix'].'-{Y}'
        );

        if ($image) {
            $attributes['image_path'] = $image->store('products', 'public');
        }

        $record = $modelClass::create($attributes);

        $this->postOpeningBalance($resource, $record, $data);

        return $record;
    }

    public function update(string $resource, Model $record, array $data, ?UploadedFile $image = null): Model
    {
        $config = MasterDataRegistry::get($resource);

        foreach ($config['fields'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            if (in_array($field, ['opening_balance', 'current_balance', 'code'], true)) {
                continue;
            }

            $record->{$field} = $data[$field];
        }

        if ($image) {
            if ($record->image_path) {
                Storage::disk('public')->delete($record->image_path);
            }
            $record->image_path = $image->store('products', 'public');
        }

        $record->save();

        return $record;
    }

    /**
     * Records are never hard-deleted; deactivation preserves transaction history.
     */
    public function deactivate(Model $record): Model
    {
        $record->is_active = false;
        $record->save();

        return $record;
    }

    private function attributes(array $config, array $data): array
    {
        $attributes = [];
        foreach ($config['fields'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            if (in_array($field, ['current_balance'], true)) {
                continue;
            }

            $attributes[$field] = $data[$field];
        }
        $attributes['tenant_id'] = app(TenantContext::class)->id();

        return $attributes;
    }

    private function postOpeningBalance(string $resource, Model $record, array $data): void
    {
        $partyType = match ($resource) {
            'customers' => 'customer',
            'suppliers' => 'supplier',
            'couriers' => 'courier',
            default => null,
        };

        if (! $partyType) {
            return;
        }

        $opening = Money::normalize($data['opening_balance'] ?? 0);
        if (Money::isZero($opening)) {
            return;
        }

        $settings = AccountingSetting::first();
        if (! $settings) {
            return;
        }

        [$debitAccount, $creditAccount, $ledgerDebit, $ledgerCredit] = match ($partyType) {

            'customer' => [$settings->ar_account_id, $settings->opening_equity_account_id, $opening, '0'],
            'courier' => [$settings->courier_receivable_account_id, $settings->opening_equity_account_id, $opening, '0'],
            'supplier' => [$settings->opening_equity_account_id, $settings->ap_account_id, '0', $opening],
        };

        if (! $debitAccount || ! $creditAccount) {
            return;
        }

        $entry = $this->journal->post([
            'reference_type' => 'opening_balance',
            'reference_id' => $record->id,
            'description' => "Opening balance for {$record->name}",
            'lines' => [
                ['account_id' => $debitAccount, 'debit' => $opening, 'credit' => '0'],
                ['account_id' => $creditAccount, 'debit' => '0', 'credit' => $opening],
            ],
            'idempotency_key' => "opening-{$resource}-{$record->id}",
        ]);

        $this->ledger->record(
            $partyType,
            $record->id,
            now(),
            'opening_balance',
            $record->id,
            'Opening balance',
            $ledgerDebit,
            $ledgerCredit,
            $entry->id,
            $entry->entry_no
        );
    }
}
