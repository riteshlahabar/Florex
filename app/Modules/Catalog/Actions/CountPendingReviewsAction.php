<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ReviewRepository;

/**
 * How many reviews wait for moderation. Read by the admin dashboard and the
 * sidebar badge.
 */
class CountPendingReviewsAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    public function handle(): int
    {
        return $this->reviews->pendingCount();
    }
}
