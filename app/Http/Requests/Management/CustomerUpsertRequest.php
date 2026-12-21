<?php

namespace App\Http\Requests\Management;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CustomerUpsertRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $country = $this->input('country');

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'country' => is_string($country) && $country !== '' ? strtoupper(trim($country)) : null,
        ]);
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($this->isMethod('POST')) {
            return $user->can('customers.create');
        }

        return $user->can('customers.update');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $customerRouteValue = $this->route('customer');
        $customerId = $customerRouteValue instanceof Customer ? $customerRouteValue->id : null;

        return [
            'type' => ['required', 'string', Rule::in(['individual', 'business'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customerId)],
            'phone' => ['nullable', 'string', 'max:60', Rule::unique('customers', 'phone')->ignore($customerId)],
            'country' => ['nullable', 'string', 'size:2'],
            'notes' => ['nullable', 'string'],
            'consent_at' => ['nullable', 'date'],
            'redirect_to' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $name = trim((string) $this->input('name'));
            $email = trim((string) $this->input('email'));
            $phone = trim((string) $this->input('phone'));

            if ($name === '' || ($email === '' && $phone === '')) {
                return;
            }

            $customerRouteValue = $this->route('customer');
            $customerId = $customerRouteValue instanceof Customer ? $customerRouteValue->id : null;

            $duplicateExists = Customer::query()
                ->where('name', $name)
                ->where(function ($query) use ($email, $phone): void {
                    if ($email !== '') {
                        $query->orWhere('email', $email);
                    }

                    if ($phone !== '') {
                        $query->orWhere('phone', $phone);
                    }
                })
                ->when($customerId !== null, fn ($query) => $query->whereKeyNot($customerId))
                ->exists();

            if ($duplicateExists) {
                $validator->errors()->add(
                    'name',
                    __('A customer with matching details already exists. Please review before saving.')
                );
            }
        });
    }
}
