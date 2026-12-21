<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Campaign results entered by hand (MKT-004). At least one figure is needed. */
class CampaignMetricUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('marketing.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $figure = ['nullable', 'integer', 'min:0', 'max:999999999999', 'required_without_all:impressions,reach,clicks,engagements,orders,revenue'];

        return [
            'campaign_platform_id' => ['nullable', 'integer', Rule::exists('campaign_platforms', 'id')],
            'recorded_on' => ['required', 'date'],
            'impressions' => $figure,
            'reach' => $figure,
            'clicks' => $figure,
            'engagements' => $figure,
            'orders' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'revenue' => ['nullable', 'numeric', 'min:0', 'max:99999999999.9999', 'decimal:0,4'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'impressions.required_without_all' => __('Enter at least one result.'),
        ];
    }
}
