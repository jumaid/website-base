<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class BusinessSettingUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:32'],
            'country_code' => ['required', 'string', 'size:2'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'invoice_footer' => ['nullable', 'string'],
            'timezone' => ['required', 'string', 'timezone'],
            'date_format' => ['required', 'string', 'max:30'],
            'number_format' => ['required', 'string', 'max:30'],
            'default_currency_code' => ['required', 'string', 'size:3'],
            'data_retention_policies' => ['nullable', 'json'],
            'retain_data_indefinitely' => ['required', 'boolean'],
            'tax_identification_number' => ['nullable', 'string', 'max:40'],
            'google_translate_enabled' => ['required', 'boolean'],
            'google_translate_api_key' => ['nullable', 'string', 'max:255'],
            'clear_google_translate_api_key' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'country_code' => strtoupper($this->string('country_code')->value()),
            'default_currency_code' => strtoupper($this->string('default_currency_code')->value()),
        ]);
    }
}
