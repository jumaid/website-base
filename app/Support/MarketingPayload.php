<?php

namespace App\Support;

use App\Enums\CampaignObjective;
use App\Enums\CampaignStatus;
use App\Models\CampaignPlatform;
use App\Models\CustomerSegment;
use App\Models\MarketingCampaign;
use App\Models\MarketingMessage;
use App\Services\CustomerSegmentService;
use App\Services\MarketingMessageService;
use Illuminate\Http\Request;

/**
 * Inertia payloads shared by the marketing pages (campaigns, segments, messages), so index and show pages and the
 * shared form modals receive the same shapes.
 */
class MarketingPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function campaign(MarketingCampaign $campaign): array
    {
        return [
            'id' => $campaign->id,
            'reference' => $campaign->reference,
            'name' => $campaign->name,
            'objective' => $campaign->objective->value,
            'objective_label' => $campaign->objective->label(),
            'status' => $campaign->status->value,
            'status_label' => $campaign->status->label(),
            'status_tone' => $campaign->status->tone(),
            'starts_on' => DateValueFormatter::toDateString($campaign->starts_on),
            'ends_on' => DateValueFormatter::toDateString($campaign->ends_on),
            'budget_amount' => $campaign->budget_amount,
            'notes' => $campaign->notes,
            'platform_ids' => $campaign->relationLoaded('platforms') ? $campaign->platforms->pluck('id')->values()->all() : [],
            'platform_names' => $campaign->relationLoaded('platforms') ? $campaign->platforms->pluck('name')->values()->all() : [],
        ];
    }

    /**
     * Options for the campaign form modal.
     *
     * @return array<string, mixed>
     */
    public static function campaignFormProps(): array
    {
        return [
            'objective_options' => CampaignObjective::options(),
            'status_options' => CampaignStatus::options(),
            'platform_options' => CampaignPlatform::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (CampaignPlatform $platform): array => ['value' => $platform->id, 'label' => $platform->name])
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function segment(CustomerSegment $segment, CustomerSegmentService $segments): array
    {
        return [
            'id' => $segment->id,
            'name' => $segment->name,
            'description' => $segment->description,
            'rules' => $segments->formRules($segment),
            'rules_summary' => $segments->describe($segment->rules),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function message(MarketingMessage $message): array
    {
        return [
            'id' => $message->id,
            'subject' => $message->subject,
            'body' => $message->body,
            'link_url' => $message->link_url,
            'channels' => $message->channels,
            'audience_label' => $message->audience_label,
            'status' => $message->status->value,
            'status_label' => $message->status->label(),
            'status_tone' => $message->status->tone(),
            'recipients_count' => $message->recipients_count,
            'emails_count' => $message->emails_count,
            'pushes_count' => $message->pushes_count,
            'sent_at' => DateValueFormatter::toIso8601String($message->sent_at),
            'created_at' => DateValueFormatter::toIso8601String($message->created_at),
            'sender_name' => $message->relationLoaded('sender') ? $message->sender?->name : null,
            'campaign' => $message->relationLoaded('campaign') && $message->campaign !== null
                ? ['id' => $message->campaign->id, 'name' => $message->campaign->name]
                : null,
            'segment' => $message->relationLoaded('segment') && $message->segment !== null
                ? ['id' => $message->segment->id, 'name' => $message->segment->name]
                : null,
        ];
    }

    /**
     * Options for the "Send message" modal: every segment with its audience size, the "everyone" audience, and
     * campaigns to file the message under.
     *
     * @return array<string, mixed>
     */
    public static function messageFormProps(MarketingMessageService $messages): array
    {
        return [
            'audience_options' => [
                ['value' => null, 'label' => MarketingMessageService::AUDIENCE_EVERYONE, 'size' => $messages->audienceSize(null)],
                ...CustomerSegment::query()
                    ->orderBy('name')
                    ->get()
                    ->map(fn (CustomerSegment $segment): array => ['value' => $segment->id, 'label' => $segment->name, 'size' => $messages->audienceSize($segment)])
                    ->all(),
            ],
            'campaign_options' => MarketingCampaign::query()
                ->orderByDesc('starts_on')
                ->limit(200)
                ->get(['id', 'reference', 'name'])
                ->map(fn (MarketingCampaign $campaign): array => ['value' => $campaign->id, 'label' => "{$campaign->reference} · {$campaign->name}"])
                ->values(),
        ];
    }

    /**
     * @return array{can_create: bool, can_update: bool, can_delete: bool, can_send: bool}
     */
    public static function permissions(Request $request): array
    {
        $user = $request->user();

        return [
            'can_create' => $user?->can('marketing.create') ?? false,
            'can_update' => $user?->can('marketing.update') ?? false,
            'can_delete' => $user?->can('marketing.delete') ?? false,
            'can_send' => $user?->can('marketing.approve') ?? false,
        ];
    }
}
