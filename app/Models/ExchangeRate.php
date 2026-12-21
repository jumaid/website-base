<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'from_currency',
    'to_currency',
    'rate',
    'rate_date',
    'source',
])]
class ExchangeRate extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'rate_date' => 'date',
        ];
    }
}
