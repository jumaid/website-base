<?php

namespace App\Models;

use App\Enums\CampaignObjective;
use App\Enums\CampaignStatus;
use App\Models\Concerns\Auditable;
use App\Support\Casts\DecimalCast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A marketing campaign (MKT-001, MKT-002): where it runs, when, its budget and objective, and results recorded by hand.
 *
 * @property CampaignObjective $objective
 * @property CampaignStatus $status
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property string|null $budget_amount
 */
#[Fillable([
    'reference',
    'name',
    'objective',
    'status',
    'starts_on',
    'ends_on',
    'budget_amount',
    'notes',
    'created_by',
])]
class MarketingCampaign extends Model
{
    use Auditable;

    /**
     * Mirrors the column defaults so new instances behave the same before and after saving.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'objective' => 'sales',
        'status' => 'planned',
    ];

    /**
     * @return BelongsToMany<CampaignPlatform, $this>
     */
    public function platforms(): BelongsToMany
    {
        return $this->belongsToMany(CampaignPlatform::class, 'marketing_campaign_platform')->withTimestamps();
    }

    /**
     * @return HasMany<CampaignMetric, $this>
     */
    public function metrics(): HasMany
    {
        return $this->hasMany(CampaignMetric::class);
    }

    /**
     * @return HasMany<MarketingMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(MarketingMessage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'objective' => CampaignObjective::class,
            'status' => CampaignStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'budget_amount' => DecimalCast::class,
        ];
    }
}
