<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Tests\TestCase;

/**
 * The stylesheet the shop really serves is the committed build, not the source files.
 */
class BuiltStylesTest extends TestCase
{
    private function builtStorefrontCss(): string
    {
        $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);

        return (string) file_get_contents(public_path('build/'.$manifest['resources/css/storefront.css']['file']));
    }

    public function test_the_message_in_place_of_a_price_is_not_hidden_on_the_product_page(): void
    {
        $css = $this->builtStorefrontCss();

        $this->assertStringContainsString('.price-hidden{', $css);
        $this->assertDoesNotMatchRegularExpression('/\.price-hidden\{display:none/', $css);
    }

    public function test_the_build_holds_the_styles_of_the_latest_shop_pages(): void
    {
        $css = $this->builtStorefrontCss();

        foreach (['.approval-notice', '.question-item', '.product-labels', '.quantity-note', '.consent-bar', '.delete-account', '.footer-social', '.category-seo-text'] as $selector) {
            $this->assertStringContainsString($selector, $css, "{$selector} is missing: run npm run build and commit public/build.");
        }
    }
}
