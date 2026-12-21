<?php

namespace App\Enums;

/**
 * What a marketing campaign is meant to achieve (MKT-001).
 */
enum CampaignObjective: string
{
    case Awareness = 'awareness';
    case Engagement = 'engagement';
    case Traffic = 'traffic';
    case Sales = 'sales';
    case Launch = 'launch';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Awareness => 'Brand awareness',
            self::Engagement => 'Engagement',
            self::Traffic => 'Website traffic',
            self::Sales => 'Sales',
            self::Launch => 'Launch',
            self::Other => 'Other',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $objective): array => ['value' => $objective->value, 'label' => $objective->label()], self::cases());
    }
}
