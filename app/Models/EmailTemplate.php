<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A transactional email (order placed, payment confirmed, …) whose subject and body staff edit per language.
 * The set of keys and their placeholders is fixed in `App\Support\EmailTemplateRegistry`.
 *
 * @property string $key
 * @property bool $is_enabled
 */
#[Fillable(['key', 'is_enabled'])]
class EmailTemplate extends Model
{
    use Auditable;

    /** Per-locale fields stored in `email_template_translations`. */
    public const array TRANSLATABLE_FIELDS = ['subject', 'body'];

    /**
     * @return HasMany<EmailTemplateTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(EmailTemplateTranslation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }
}
