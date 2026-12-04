<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\ProductDetailData;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Catalog\Repositories\ReviewRepository;

/**
 * The whole product page in one call: the product with its gallery, sellable
 * variants and colours, plus related products and the approved reviews.
 *
 * Returns null for a missing or inactive product rather than throwing - the
 * caller decides whether that is a 404 page or an error envelope.
 */
class GetProductDetailAction
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly ReviewRepository $reviews,
        private readonly GetRelatedProductsAction $relatedProducts,
    ) {}

    public function handle(string $slug, int $reviewsPerPage = 10): ?ProductDetailData
    {
        $product = $this->products->findBySlugForDetail($slug);

        if ($product === null) {
            return null;
        }

        return new ProductDetailData(
            product: $product,
            related: $this->relatedProducts->handle($product),
            reviews: $this->reviews->approvedFor($product, $reviewsPerPage),
            ratingBreakdown: $this->reviews->ratingBreakdown($product),
        );
    }
}
