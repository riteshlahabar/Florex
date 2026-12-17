<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Data\CategorySelection;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\Admin\OfferAdminRepository;
use Illuminate\Http\UploadedFile;

/**
 * Adds or edits an offer collection.
 *
 * `selection_config` is written here and nowhere else, in the exact keys
 * `GetOfferAction` reads - `product_ids` for a manual pick and
 * `CategorySelection::KEY` for categories. The seeded offers once resolved to
 * zero products because a writer and a reader disagreed on one key; building
 * the config in one place is what stops that recurring.
 */
class SaveOfferAction
{
    public function __construct(
        private readonly OfferAdminRepository $offers,
        private readonly ImageStore $images,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $productIds
     * @param  array<int, int>  $categoryIds
     */
    public function handle(
        ?Offer $offer,
        array $attributes,
        array $productIds = [],
        array $categoryIds = [],
        ?UploadedFile $banner = null,
        bool $removeBanner = false,
    ): Offer {
        $oldBanner = $offer?->banner;

        if ($banner !== null || $removeBanner) {
            $attributes['banner'] = $this->images->resolve($banner, $removeBanner, $oldBanner, 'offers');
        }

        if (isset($attributes['selection_type'])) {
            $type = $attributes['selection_type'] instanceof OfferSelectionType
                ? $attributes['selection_type']
                : OfferSelectionType::from((string) $attributes['selection_type']);

            $attributes['selection_config'] = match ($type) {
                OfferSelectionType::Manual => ['product_ids' => array_values(array_unique($productIds))],
                OfferSelectionType::Category => [CategorySelection::KEY => array_values(array_unique($categoryIds))],
                OfferSelectionType::Newest, OfferSelectionType::Featured => [],
            };
        }

        $saved = $this->offers->save($offer, $attributes);

        if ($oldBanner !== null && $saved->banner !== $oldBanner) {
            $this->images->deleteIfUnused($oldBanner);
        }

        return $saved;
    }
}
