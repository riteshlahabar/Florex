<?php

declare(strict_types=1);

namespace Florex\Catalog\Events;

use Florex\Catalog\Models\Review;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A customer submitted a review; it is pending moderation. Notifications
 * raises the admin "reviews awaiting moderation" alert.
 */
class ReviewSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Review $review) {}
}
