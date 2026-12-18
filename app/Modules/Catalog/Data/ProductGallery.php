<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\ProductVariantImage;
use Illuminate\Support\Collection;

/**
 * The photos of a product page, per device.
 *
 * The product's own: the main photo then the gallery. A phone photo that was
 * never uploaded is replaced by its desktop one, main and gallery separately.
 *
 * A variant's: its own photos (up to five, the same on every device) when it
 * has any, otherwise the product's. The page renders one per variant and
 * swaps them as the customer picks a variant.
 *
 * Reads the relations ProductRepository::findBySlugForDetail() loaded.
 */
final readonly class ProductGallery
{
    /**
     * @param  Collection<int, array{path: string, alt: string}>  $desktop
     * @param  Collection<int, array{path: string, alt: string}>  $phone
     */
    private function __construct(
        public Collection $desktop,
        public Collection $phone,
    ) {}

    public static function for(Product $product): self
    {
        [$main, $gallery] = self::split($product->images, ProductImageKind::MainDesktop);
        [$phoneMain, $phoneGallery] = self::split($product->mobileImages, ProductImageKind::MainMobile);

        $photos = fn (Collection $first, Collection $more): Collection => $first->concat($more)
            ->map(fn (ProductImage $image): array => ['path' => $image->path, 'alt' => $image->alt ?: $product->name])
            ->unique('path')
            ->values();

        return new self(
            desktop: $photos($main, $gallery),
            phone: $photos($phoneMain->isEmpty() ? $main : $phoneMain, $phoneGallery->isEmpty() ? $gallery : $phoneGallery),
        );
    }

    public static function forVariant(Product $product, ProductVariant $variant): self
    {
        if ($variant->images->isEmpty()) {
            return self::for($product);
        }

        $photos = $variant->images
            ->map(fn (ProductVariantImage $image): array => ['path' => $image->path, 'alt' => "{$product->name} - {$variant->name}"])
            ->unique('path')
            ->values()
            ->toBase();

        return new self(desktop: $photos, phone: $photos);
    }

    public function isSameOnPhones(): bool
    {
        return $this->phone->all() === $this->desktop->all();
    }

    /**
     * @param  Collection<int, ProductImage>  $images
     * @return array{0: Collection<int, ProductImage>, 1: Collection<int, ProductImage>}
     */
    private static function split(Collection $images, ProductImageKind $main): array
    {
        return [
            $images->where('kind', $main)->toBase()->values(),
            $images->where('kind', '!=', $main)->toBase()->values(),
        ];
    }
}
