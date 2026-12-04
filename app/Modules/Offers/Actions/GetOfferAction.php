<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Offers\Data\OfferWithProducts;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\OfferRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * One offer with its products resolved - the single place an offer's
 * `selection_config` becomes real products, so the storefront page and the API
 * cannot show different contents for the same offer.
 *
 * Returns null for a missing, inactive or expired offer rather than throwing.
 */
class GetOfferAction
{
    public function __construct(
        private readonly OfferRepository $offers,
        private readonly ProductRepository $products,
    ) {}

    public function handle(string $slug, int $limit = 24): ?OfferWithProducts
    {
        $offer = $this->offers->findLiveBySlug($slug);

        if ($offer === null) {
            return null;
        }

        return new OfferWithProducts($offer, $this->productsFor($offer, $limit));
    }

    /**
     * @return Collection<int, mixed>
     */
    private function productsFor(Offer $offer, int $limit): Collection
    {
        $config = $offer->selection_config ?? [];

        return match ($offer->selection_type) {
            OfferSelectionType::Manual => $this->products->byIds($this->intList($config['product_ids'] ?? []), $limit),
            OfferSelectionType::Category => $this->categoryProducts($config, $limit),
            OfferSelectionType::Newest => $this->products->newest($limit),
            OfferSelectionType::Featured => $this->products->featured($limit),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function categoryProducts(array $config, int $limit): Collection
    {
        return $this->products->byCategories(CategorySelection::fromConfig($config), $limit);
    }

    /**
     * @return array<int, int>
     */
    private function intList(mixed $value): array
    {
        return array_values(array_filter(array_map('intval', (array) $value)));
    }
}
