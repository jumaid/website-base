<?php

namespace App\Http\Requests\Management;

use App\Enums\CampaignObjective;
use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Core fields of a marketing campaign (MKT-001, MKT-002). Results are managed on its page.
 */
class MarketingCampaignUpsertRequest extends FormRequest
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
            'objective' => ['required', Rule::enum(CampaignObjective::class)],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'budget_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999999.9999', 'decimal:0,4'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'platform_ids' => ['present', 'array'],
            'platform_ids.*' => ['integer', 'distinct', Rule::exists('campaign_platforms', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['platform_ids' => array_values(array_filter((array) $this->input('platform_ids', []), fn ($id): bool => filled($id)))]);
    }
}
