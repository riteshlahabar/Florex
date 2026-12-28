<?php

declare(strict_types=1);

namespace Florex\Notifications\Models;

use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's promotional opt-ins. Transactional notifications are not
 * represented here because they are not optional.
 */
#[Fillable(['user_id', 'promotional_push', 'promotional_email'])]
class NotificationPreference extends Model
{
    /**
     * What the API reports for a customer who has never saved preferences, and
     * what the table defaults to. Declared once so the two cannot drift. Off:
     * marketing needs the customer's own yes (D-23a).
     *
     * @var array<string, bool>
     */
    public const DEFAULTS = [
        'promotional_push' => false,
        'promotional_email' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'promotional_push' => 'boolean',
            'promotional_email' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
