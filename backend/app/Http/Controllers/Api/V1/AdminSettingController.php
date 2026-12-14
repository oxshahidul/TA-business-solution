<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\InvoiceSetting;
use App\Models\NumberSequence;
use App\Models\TaxSetting;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    private const KEYS = [
        'company' => CompanyProfile::class,
        'invoice' => InvoiceSetting::class,
        'tax' => TaxSetting::class,
    ];

    public function show(string $key): JsonResponse
    {
        if ($key === 'numbering') {
            return ApiResponse::success(NumberSequence::orderBy('key')->get()->map(fn (NumberSequence $sequence) => [
                'id' => $sequence->id,
                'key' => $sequence->key,
                'prefix' => $sequence->prefix,
                'suffix' => $sequence->suffix,
                'padding' => $sequence->padding,
                'next_value' => $sequence->next_value,
            ]));
        }

        $model = $this->model($key);

        return ApiResponse::success($model::first());
    }

    public function update(Request $request, string $key): JsonResponse
    {
        if ($key === 'numbering') {
            $data = $request->validate([
                'sequences' => ['required', 'array'],
                'sequences.*.id' => ['required', 'exists:number_sequences,id'],
                'sequences.*.prefix' => ['nullable', 'string', 'max:32'],
                'sequences.*.suffix' => ['nullable', 'string', 'max:32'],
                'sequences.*.padding' => ['nullable', 'integer', 'min:1', 'max:10'],
                'sequences.*.next_value' => ['nullable', 'integer', 'min:1'],
            ]);

            foreach ($data['sequences'] as $item) {
                $sequence = NumberSequence::findOrFail($item['id']);
                foreach (['prefix', 'suffix', 'padding', 'next_value'] as $field) {
                    if (array_key_exists($field, $item)) $sequence->{$field} = $item[$field];
                }
                $sequence->save();
            }

            return ApiResponse::success(null, 'Numbering configuration updated.');
        }

        $model = $this->model($key);
        $record = $model::firstOrNew([]);

        foreach ($request->all() as $field => $value) {
            if (in_array($field, ['id', 'tenant_id', 'created_at', 'updated_at'], true)) continue;
            $record->{$field} = $value;
        }
        $record->save();

        return ApiResponse::success($record, 'Configuration updated.');
    }

    private function model(string $key): string
    {
        if (! isset(self::KEYS[$key])) {
            abort(404, 'Unknown configuration section.');
        }

        return self::KEYS[$key];
    }
}
