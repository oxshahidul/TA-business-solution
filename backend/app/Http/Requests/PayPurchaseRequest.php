<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.0001'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:128'],
        ];
    }
}
