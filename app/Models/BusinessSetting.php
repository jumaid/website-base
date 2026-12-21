<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FlushesStorefrontCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $google_translate_enabled
 * @property string|null $google_translate_api_key
 * @property string|null $tax_identification_number
 */
#[Fillable([
    'name',
    'logo_path',
    'address_line_1',
    'address_line_2',
    'city',
    'state',
    'postal_code',
    'country_code',
    'invoice_prefix',
    'invoice_footer',
    'timezone',
    'date_format',
    'number_format',
    'default_currency_code',
    'data_retention_policies',
    'retain_data_indefinitely',
    'google_translate_enabled',
    'google_translate_api_key',
    'tax_identification_number',
])]
#[Hidden(['google_translate_api_key'])]
class BusinessSetting extends Model
{
    use Auditable;
    use FlushesStorefrontCache;

    /**
     * The single settings row, or unsaved defaults when the business has not saved its settings yet.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_retention_policies' => 'array',
            'retain_data_indefinitely' => 'boolean',
            'google_translate_enabled' => 'boolean',
            'google_translate_api_key' => 'encrypted',
        ];
    }
}
