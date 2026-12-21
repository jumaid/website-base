<?php

namespace App\Http\Requests\Website;

use App\Support\StorefrontCurrency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorefrontCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'currency' => ['required', 'string', Rule::in(array_column(StorefrontCurrency::options(), 'code'))],
        ];
    }
}
