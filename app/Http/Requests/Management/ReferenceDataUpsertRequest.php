<?php

namespace App\Http\Requests\Management;

use App\Models\CampaignPlatform;
use App\Models\NumberingSequence;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReferenceDataUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $resource = (string) $this->route('resource');
        $recordId = (int) $this->route('record');

        return match ($resource) {
            'numbering-sequences' => [
                'entity_type' => [
                    'required',
                    'string',
                    'max:80',
                    Rule::unique(NumberingSequence::class, 'entity_type')->ignore($recordId),
                ],
                'prefix' => ['nullable', 'string', 'max:20'],
                'next_number' => ['required', 'integer', 'min:1'],
                'padding' => ['required', 'integer', 'between:1,12'],
            ],
            'payment-methods' => [
                'code' => [
                    'required',
                    'string',
                    'max:30',
                    'regex:/^[A-Z0-9_-]+$/',
                    Rule::unique(PaymentMethod::class, 'code')->ignore($recordId),
                ],
                'name' => ['required', 'string', 'max:255'],
                'method_type' => ['required', 'string', 'max:30'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'campaign-platforms' => [
                'code' => [
                    'required',
                    'string',
                    'max:30',
                    'regex:/^[A-Z0-9_-]+$/',
                    Rule::unique(CampaignPlatform::class, 'code')->ignore($recordId),
                ],
                'name' => ['required', 'string', 'max:255'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            default => [],
        };
    }
}
