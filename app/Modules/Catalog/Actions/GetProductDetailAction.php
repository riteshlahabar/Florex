<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\DisplayPrice;
use Florex\Catalog\Data\ProductDetailData;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Catalog\Repositories\ReviewRepository;

/**
 * The whole product page in one call: the product with its gallery, sellable
 * variants and colours, plus related products, the approved reviews, the
 * variant the headline price quotes and each active variant's price (which the
 * page's variant picker swaps in without doing any price maths).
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
        private readonly GetDisplayVariantAction $displayVariant,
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
            displayVariant: $this->displayVariant->handle($product),
            variantPrices: $this->variantPrices($product),
        );
    }

    /**
     * @return array<int, DisplayPrice>
     */
    private function variantPrices(Product $product): array
    {
        return $product->variants
            ->where('is_active', true)
            ->mapWithKeys(fn (ProductVariant $variant): array => [$variant->id => DisplayPrice::forVariant($variant)])
            ->all();
    }
}
