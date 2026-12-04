<?php

declare(strict_types=1);

namespace Florex\Content\Models;

use Florex\Notifications\Enums\NotificationChannel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-editable notification copy, one row per event and channel. Which
 * channels fire for an event is content, not code.
 */
#[Fillable(['event', 'channel', 'subject', 'body', 'is_active'])]
class NotificationTemplate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'is_active' => 'boolean',
        ];
    }
}
