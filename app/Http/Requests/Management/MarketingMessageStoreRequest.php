<?php

namespace App\Http\Requests\Management;

use App\Support\NotificationTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A promotional message to send (MKT-008). Sending reaches customers, so it needs `marketing.approve`.
 */
class MarketingMessageStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('marketing.approve') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'marketing_campaign_id' => ['nullable', 'integer', Rule::exists('marketing_campaigns', 'id')],
            'customer_segment_id' => ['nullable', 'integer', Rule::exists('customer_segments', 'id')],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', 'distinct', Rule::in(NotificationTypeRegistry::CHANNELS)],
        ];
    }
}
