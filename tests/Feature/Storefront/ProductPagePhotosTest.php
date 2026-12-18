<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Everything the admin enters for the product page reaches it: the short
 * description, each variant's photo and the phone gallery.
 */
class ProductPagePhotosTest extends StorefrontTestCase
{
    public function test_the_short_description_and_variant_photos_are_shown(): void
    {
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp']);
        $this->variant($product, 'With cake', 'images/t/cake.webp');
        $this->variant($product, 'Plain', null);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()
            ->assertSee('Ten roses, hand tied.')
            ->assertDontSee('gallery-phone')
            ->getContent();

        // The variant's card and a thumbnail; the plain one shows the main photo.
        preg_match_all('#<label class="variant-card">.*?</label>#s', $html, $cards);
        $this->assertStringContainsString('images/t/cake.webp', $cards[0][0]);
        $this->assertStringContainsString('images/t/main.webp', $cards[0][1]);
        $this->assertSame(['images/t/main.webp', 'images/t/cake.webp'], $this->thumbs($html, 'gallery-thumbs'));
    }

    public function test_the_only_variants_photo_is_shown_too(): void
    {
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp']);
        $this->variant($product, 'Standard', 'images/t/standard.webp');

        $this->get(route('product', $product->slug))->assertOk()->assertSee('images/t/standard.webp');
    }

    public function test_phones_get_the_mobile_gallery_and_desktops_do_not(): void
    {
        $product = $this->productWith([
            'main_desktop' => 'images/t/main.webp', 'gallery_desktop' => 'images/t/side.webp',
            'main_mobile' => 'images/t/m-main.webp', 'gallery_mobile' => 'images/t/m-side.webp',
        ]);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()->getContent();

        $this->assertSame(['images/t/main.webp', 'images/t/side.webp'], $this->thumbs($html, 'gallery-desktop'));
        $this->assertSame(['images/t/m-main.webp', 'images/t/m-side.webp'], $this->thumbs($html, 'gallery-phone'));
        $this->assertMatchesRegularExpression('#<source data-gallery-mobile[^>]+images/t/m-main.webp#', $html);
    }

    public function test_a_phone_without_its_own_main_photo_keeps_the_desktop_one(): void
    {
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp', 'gallery_mobile' => 'images/t/m-side.webp']);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()->assertDontSee('data-gallery-mobile')->getContent();

        $this->assertSame(['images/t/main.webp', 'images/t/m-side.webp'], $this->thumbs($html, 'gallery-phone'));
    }

    /**
     * @param  array<string, string>  $photos  kind => path
     */
    private function productWith(array $photos): Product
    {
        $product = Product::factory()->create(['short_description' => 'Ten roses, hand tied.', 'is_active' => true]);

        foreach ($photos as $kind => $path) {
            $product->allImages()->create(['kind' => ProductImageKind::from($kind), 'path' => $path, 'sort_order' => 0]);
        }

        return $product;
    }

    private function variant(Product $product, string $name, ?string $image): void
    {
        ProductVariant::factory()->create(['product_id' => $product->id, 'name' => $name, 'image' => $image, 'is_active' => true, 'sort_order' => $image === null ? 2 : 1]);
    }

    /**
     * @return array<int, string>
     */
    private function thumbs(string $html, string $class): array
    {
        preg_match('#<div class="[^"]*'.$class.'[^"]*">(.*?)</div>#s', $html, $row);
        preg_match_all('#data-src="[^"]*?(images/t/[^"]+)"#', $row[1] ?? '', $paths);

        return $paths[1];
    }
}
