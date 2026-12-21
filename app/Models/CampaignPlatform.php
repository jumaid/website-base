<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A place campaigns run (MKT-002): Instagram, Facebook, TikTok and X are seeded; more are added under Reference Data.
 */
#[Fillable([
    'code',
    'name',
    'is_active',
])]
class CampaignPlatform extends Model
{
    use Auditable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
