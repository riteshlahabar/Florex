<?php

declare(strict_types=1);

namespace Florex\Payments\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per gateway event. The unique event_id is what makes a Razorpay retry
 * a no-op instead of a second capture or refund.
 */
#[Fillable(['event_id', 'event_type', 'payload', 'processed_at'])]
class WebhookEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
