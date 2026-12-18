<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Catalog\Actions\ListReviewedProductIdsAction;

/**
 * "Has this customer reviewed this product?" for each order item the API
 * returns, answered from one query per request however many orders and items
 * are on the page. Bound `scoped` in OrdersServiceProvider, so the memo lives
 * for one request only.
 */
class ReviewedProducts
{
    /** @var array<int, array<int, true>> user id => product id set */
    private array $byUser = [];

    public function __construct(private readonly ListReviewedProductIdsAction $listReviewed) {}

    public function has(int $userId, ?int $productId): bool
    {
        if ($productId === null) {
            return false;
        }

        $this->byUser[$userId] ??= array_fill_keys($this->listReviewed->handle($userId), true);

        return isset($this->byUser[$userId][$productId]);
    }
}
