<?php

namespace App\Http\Requests;

use App\Support\MasterDataRegistry;
use Illuminate\Foundation\Http\FormRequest;

class AdminResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return MasterDataRegistry::get($this->route('resource'))['rules'];
    }
}
