<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\NotificationPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's choice for one notification type on one channel (`push` or `mail`). Types and their defaults live in
 * `App\Support\NotificationTypeRegistry`; read and write preferences through `NotificationPreferenceService`.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $channel
 * @property bool $enabled
 */
#[Fillable(['user_id', 'type', 'channel', 'enabled'])]
class NotificationPreference extends Model
{
    use Auditable;

    /** @use HasFactory<NotificationPreferenceFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }
}
