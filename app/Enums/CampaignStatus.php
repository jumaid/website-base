<?php

namespace App\Enums;

/**
 * Where a marketing campaign is in its life (MKT-001). Staff set it on the campaign form; any status may follow any
 * other, because campaigns are planned and re-run freely and nothing is posted from the status.
 */
enum CampaignStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Badge tone used by `WorkflowStatusBadge.vue`. */
    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'secondary',
            self::Active => 'default',
            self::Completed => 'outline',
            self::Cancelled => 'destructive',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status): array => ['value' => $status->value, 'label' => $status->label()], self::cases());
    }
}
