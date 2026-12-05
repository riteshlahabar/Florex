<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Catalog\Events\ReviewSubmitted;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * A new review is waiting for moderation. Pending reviews never show on the
 * storefront, so without this nobody would know to look.
 */
class NotifyAdminReviewPending
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(ReviewSubmitted $event): void
    {
        $review = $event->review->loadMissing('product');

        $this->alertAdmin->handle(
            NotificationEvent::AdminReviewPending,
            [
                'title' => (string) $review->product?->name,
                'message' => sprintf(
                    'A %d-star review of %s is waiting for moderation in the admin panel.',
                    (int) $review->rating,
                    (string) $review->product?->name,
                ),
            ],
            reference: 'review:'.$review->getKey(),
        );
    }
}
