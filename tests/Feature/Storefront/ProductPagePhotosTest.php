<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Everything the admin enters for the product page reaches it: the short
 * description, each variant's photos and the phone gallery.
 */
class ProductPagePhotosTest extends StorefrontTestCase
{
    public function test_the_short_description_and_variant_photos_are_shown(): void
    {
        $this->signIn();
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp']);
        $cake = $this->variant($product, 'With cake', 'images/t/cake.webp');
        $this->variant($product, 'Plain', null);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()
            ->assertSee('Ten roses, hand tied.')
            ->assertDontSee('gallery-phone')
            ->getContent();

        // The variant's card shows its photo; the plain one the main photo.
        preg_match_all('#<label class="variant-card">.*?</label>#s', $html, $cards);
        $this->assertStringContainsString('images/t/cake.webp', $cards[0][0]);
        $this->assertStringContainsString('images/t/main.webp', $cards[0][1]);
        // The ticked option's photos open the gallery; the product's wait in a template.
        $this->assertMatchesRegularExpression('#data-gallery-showing="'.$cake->id.'">\s*<div class="gallery-main">.*?images/t/cake.webp#s', $html);
        $this->assertMatchesRegularExpression('#<template data-gallery-for="product">.*?images/t/main.webp.*?</template>#s', $html);
    }

    public function test_each_variant_with_photos_gets_its_own_gallery_template_in_order(): void
    {
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp']);
        $plain = $this->variant($product, 'Plain', null);
        $box = $this->variant($product, 'Gift box', null);
        $box->images()->create(['path' => 'images/t/box-1.webp', 'sort_order' => 1]);
        $box->images()->create(['path' => 'images/t/box-0.webp', 'sort_order' => 0]);
        $box->images()->create(['path' => 'images/t/box-2.webp', 'sort_order' => 2]);
        $plain->update(['is_default' => true]);
        $box->update(['is_default' => false]);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()->getContent();

        // The default (plain) has no photos, so the page opens on the product's.
        $this->assertStringContainsString('data-gallery-showing="product"', $html);
        $this->assertStringNotContainsString('data-gallery-for="'.$plain->id.'"', $html);
        preg_match('#<template data-gallery-for="'.$box->id.'">(.*?)</template>#s', $html, $template);
        preg_match_all('#data-src="[^"]*?(images/t/[^"]+)"#', $template[1], $paths);
        $this->assertSame(['images/t/box-0.webp', 'images/t/box-1.webp', 'images/t/box-2.webp'], $paths[1]);
        $this->assertMatchesRegularExpression('#<template data-gallery-for="product">.*?images/t/main.webp#s', $html);
    }

    public function test_no_gallery_templates_without_variant_photos(): void
    {
        $product = $this->productWith(['main_desktop' => 'images/t/main.webp']);
        $this->variant($product, 'Plain', null);

        $this->get(route('product', $product->slug))->assertOk()->assertDontSee('data-gallery-for', false);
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

    private function variant(Product $product, string $name, ?string $image): ProductVariant
    {
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => $name, 'is_active' => true, 'sort_order' => $image === null ? 2 : 1]);

        if ($image !== null) {
            $variant->images()->create(['path' => $image, 'sort_order' => 0]);
        }

        return $variant;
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
