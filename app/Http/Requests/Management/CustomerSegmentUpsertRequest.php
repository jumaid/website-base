<?php

namespace App\Http\Requests\Management;

use App\Services\CustomerSegmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A customer segment's name and rules (MKT-005). Rules use the permitted profile attributes only.
 */
class CustomerSegmentUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('post') ? 'marketing.create' : 'marketing.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'rules' => ['required', 'array'],
            'rules.customer_type' => ['nullable', Rule::in(['individual', 'business'])],
            'rules.country' => ['nullable', 'string', 'size:2'],
            'rules.has_account' => ['nullable', 'boolean'],
            'rules.marketing_consent' => ['required', Rule::in(CustomerSegmentService::CONSENT_OPTIONS)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rules = (array) $this->input('rules', []);

        $this->merge(['rules' => array_map(fn ($value) => $value === '' ? null : $value, $rules)]);
    }
}
