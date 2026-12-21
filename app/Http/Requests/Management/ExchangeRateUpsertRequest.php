<?php

namespace App\Http\Requests\Management;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExchangeRateUpsertRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $exchangeRateRouteValue = $this->route('exchangeRate');
        $exchangeRateId = $exchangeRateRouteValue instanceof ExchangeRate ? $exchangeRateRouteValue->id : null;
        $rateDate = $this->string('rate_date')->toString();

        return [
            'from_currency' => [
                'required',
                'string',
                'size:3',
                Rule::exists(Currency::class, 'code'),
                Rule::unique(ExchangeRate::class, 'from_currency')
                    ->where(fn ($query) => $query
                        ->where('to_currency', $this->string('to_currency')->value())
                        ->where('rate_date', $rateDate !== '' ? $rateDate : null)
                    )
                    ->ignore($exchangeRateId),
            ],
            'to_currency' => ['required', 'string', 'size:3', 'different:from_currency', Rule::exists(Currency::class, 'code')],
            'rate' => ['required', 'numeric', 'gt:0', 'max:99999999999.9999', 'decimal:0,4'],
            'rate_date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_currency.unique' => 'An exchange rate already exists for this currency pair and date.',
        ];
    }
}
