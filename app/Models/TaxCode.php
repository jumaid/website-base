<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code',
    'name',
    'sector',
    'rate',
    'effective_from',
    'effective_to',
    'is_inclusive',
    'is_active',
    'reference',
])]
class TaxCode extends Model
{
    use Auditable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_inclusive' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
