<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductRepository;

/**
 * A slug to Product lookup with nothing eager-loaded, for callers that need the
 * product itself rather than the whole product page - the related and reviews
 * endpoints, and review submission.
 *
 * GetProductDetailAction would run the reviews pagination, the rating breakdown
 * and a related query to answer this, then throw all three away.
 *
 * Null for a missing or inactive product rather than throwing: the caller
 * decides between a 404 page and an error envelope.
 */
class FindProductAction
{
    public function __construct(private readonly ProductRepository $products) {}

    public function handle(string $slug): ?Product
    {
        return $this->products->findBySlug($slug);
    }
}
