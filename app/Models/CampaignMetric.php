<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Casts\DecimalCast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Campaign results recorded by hand (MKT-004), optionally per platform, e.g. copied from the platform's insights.
 *
 * @property CarbonImmutable $recorded_on
 * @property int|null $impressions
 * @property int|null $reach
 * @property int|null $clicks
 * @property int|null $engagements
 * @property int|null $orders
 * @property string|null $revenue
 */
#[Fillable([
    'marketing_campaign_id',
    'campaign_platform_id',
    'recorded_on',
    'impressions',
    'reach',
    'clicks',
    'engagements',
    'orders',
    'revenue',
    'notes',
    'recorded_by',
])]
class CampaignMetric extends Model
{
    use Auditable;

    /**
     * @return BelongsTo<MarketingCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'marketing_campaign_id');
    }

    /**
     * @return BelongsTo<CampaignPlatform, $this>
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(CampaignPlatform::class, 'campaign_platform_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_on' => 'date',
            'impressions' => 'integer',
            'reach' => 'integer',
            'clicks' => 'integer',
            'engagements' => 'integer',
            'orders' => 'integer',
            'revenue' => DecimalCast::class,
        ];
    }
}
