<?php

namespace App\Http\Requests\Management;

use App\Models\TaxCode;
use App\Support\DateValueFormatter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TaxCodeUpsertRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'sector' => ['required', Rule::in(['general', 'tourism', 'exempt'])],
            'rate' => ['required', 'numeric', 'min:0', 'max:99999999999.9999', 'decimal:0,4'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_inclusive' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $existingTaxCode = $this->route('taxCode');
            $query = TaxCode::query()
                ->where('code', $this->string('code')->value())
                ->where('sector', $this->string('sector')->value());

            if ($existingTaxCode instanceof TaxCode) {
                $query->whereKeyNot($existingTaxCode->getKey());
            }

            $newFrom = DateValueFormatter::toDateString($this->input('effective_from'));
            $newTo = DateValueFormatter::toDateString($this->input('effective_to'));

            $overlaps = $query->get()->contains(function (TaxCode $taxCode) use ($newFrom, $newTo): bool {
                $existingFrom = DateValueFormatter::toDateString($taxCode->effective_from);
                $existingTo = DateValueFormatter::toDateString($taxCode->effective_to);

                if ($newFrom === null || $existingFrom === null) {
                    return false;
                }

                $normalizedNewTo = $newTo ?? '9999-12-31';
                $normalizedExistingTo = $existingTo ?? '9999-12-31';

                return $newFrom <= $normalizedExistingTo && $existingFrom <= $normalizedNewTo;
            });

            if ($overlaps) {
                $validator->errors()->add('effective_from', 'The effective date range overlaps with an existing record for this tax code and sector.');
            }
        });
    }
}
