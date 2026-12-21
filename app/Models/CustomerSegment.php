<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\CustomerSegmentService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer segment (MKT-005): saved rules on order history and permitted profile attributes. Members are worked
 * out live by {@see CustomerSegmentService}, so the segment is always current.
 *
 * @property array<string, mixed> $rules
 */
#[Fillable([
    'name',
    'description',
    'rules',
])]
class CustomerSegment extends Model
{
    use Auditable;

    /**
     * @return HasMany<MarketingMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(MarketingMessage::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rules' => 'array',
        ];
    }
}
