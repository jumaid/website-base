<?php

namespace App\Services;

use App\Models\MarketingCampaign;
use App\Support\DecimalMath;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;

/**
 * Marketing campaigns (MKT-001, MKT-002). Results are recorded by hand as campaign metrics.
 *
 * @phpstan-type CampaignPerformance array{budget: string|null, impressions: int, reach: int, clicks: int, engagements: int, reported_orders: int, reported_revenue: string}
 */
class MarketingCampaignService
{
    /**
     * @param  array<string, mixed>  $data  Validated campaign fields plus `platform_ids`.
     */
    public function create(array $data, ?int $actorId): MarketingCampaign
    {
        return DB::transaction(function () use ($data, $actorId): MarketingCampaign {
            $campaign = MarketingCampaign::query()->create([
                ...$this->attributes($data),
                'reference' => DocumentNumber::next('marketing_campaign', 'CMP'),
                'created_by' => $actorId,
            ]);

            $campaign->platforms()->sync($data['platform_ids'] ?? []);

            return $campaign;
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated campaign fields plus `platform_ids`.
     */
    public function update(MarketingCampaign $campaign, array $data): MarketingCampaign
    {
        return DB::transaction(function () use ($campaign, $data): MarketingCampaign {
            $campaign->update($this->attributes($data));
            $campaign->platforms()->sync($data['platform_ids'] ?? []);

            return $campaign;
        });
    }

    /**
     * Budget and recorded results for the campaign, in MVR.
     *
     * @return CampaignPerformance
     */
    public function performance(MarketingCampaign $campaign): array
    {
        $metrics = $campaign->metrics()->get();

        return [
            'budget' => $campaign->budget_amount === null ? null : (string) $campaign->budget_amount,
            'impressions' => (int) $metrics->sum('impressions'),
            'reach' => (int) $metrics->sum('reach'),
            'clicks' => (int) $metrics->sum('clicks'),
            'engagements' => (int) $metrics->sum('engagements'),
            'reported_orders' => (int) $metrics->sum('orders'),
            'reported_revenue' => $metrics->reduce(fn (string $carry, $metric): string => DecimalMath::add($carry, (string) ($metric->revenue ?? '0')), '0'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return collect($data)->only([
            'name', 'objective', 'status', 'starts_on', 'ends_on', 'budget_amount', 'notes',
        ])->all();
    }
}
