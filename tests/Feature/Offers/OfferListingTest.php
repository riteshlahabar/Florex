<?php

declare(strict_types=1);

namespace Tests\Feature\Offers;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Offers\Actions\GetOfferAction;
use Florex\Offers\Actions\ListOffersAction;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Tests\Feature\DomainTestCase;

/**
 * Offers are a curated grouping for display - an offer grants no discount by
 * itself, which is what coupons do. Their products resolve in one place so the
 * storefront page and the API cannot disagree.
 */
class OfferListingTest extends DomainTestCase
{
    public function test_live_offers_come_back_in_the_admins_order(): void
    {
        $this->offer('Second', sortOrder: 1);
        $this->offer('First', sortOrder: 0);

        $titles = app(ListOffersAction::class)->handle()->pluck('title')->all();

        $this->assertSame(['First', 'Second'], $titles);
    }

    public function test_an_inactive_offer_is_not_listed(): void
    {
        $this->offer('Live');
        $this->offer('Off', isActive: false);

        $this->assertSame(['Live'], app(ListOffersAction::class)->handle()->pluck('title')->all());
    }

    public function test_an_offer_scheduled_for_later_is_not_live_yet(): void
    {
        $this->offer('Later', startsAt: now()->addDay());

        $this->assertCount(0, app(ListOffersAction::class)->handle());
    }

    public function test_an_expired_offer_is_not_live(): void
    {
        $this->offer('Done', startsAt: now()->subWeek(), endsAt: now()->subDay());

        $this->assertCount(0, app(ListOffersAction::class)->handle());
    }

    public function test_an_unscheduled_offer_is_always_live(): void
    {
        $this->offer('Evergreen');

        $this->assertCount(1, app(ListOffersAction::class)->handle());
    }

    public function test_a_manual_offer_resolves_products_in_the_admins_order(): void
    {
        $first = $this->product('First');
        $second = $this->product('Second');

        $this->offer('Picks', OfferSelectionType::Manual, ['product_ids' => [$second->id, $first->id]]);

        $resolved = app(GetOfferAction::class)->handle('picks');

        $this->assertNotNull($resolved);
        $this->assertSame(['Second', 'First'], $resolved->products->pluck('name')->all());
    }

    public function test_a_featured_offer_resolves_only_featured_products(): void
    {
        $this->product('Plain');
        $this->product('Starred')->update(['is_featured' => true]);

        $this->offer('Best', OfferSelectionType::Featured);

        $resolved = app(GetOfferAction::class)->handle('best');

        $this->assertSame(['Starred'], $resolved->products->pluck('name')->all());
    }

    public function test_a_category_offer_resolves_that_categorys_products(): void
    {
        $category = Category::factory()->create();
        $inCategory = $this->product('In Category');
        $inCategory->update(['category_id' => $category->id]);
        $this->product('Elsewhere');

        $this->offer('Cat', OfferSelectionType::Category, ['category_id' => $category->id]);

        $resolved = app(GetOfferAction::class)->handle('cat');

        $this->assertSame(['In Category'], $resolved->products->pluck('name')->all());
    }

    public function test_a_category_offer_with_no_category_resolves_empty(): void
    {
        $this->product('Anything');
        $this->offer('Broken', OfferSelectionType::Category, []);

        $resolved = app(GetOfferAction::class)->handle('broken');

        $this->assertTrue($resolved->isEmpty());
    }

    public function test_an_unknown_offer_slug_returns_null(): void
    {
        $this->assertNull(app(GetOfferAction::class)->handle('no-such-offer'));
    }

    public function test_an_expired_offer_cannot_be_opened_directly(): void
    {
        $this->offer('Done', endsAt: now()->subDay());

        $this->assertNull(app(GetOfferAction::class)->handle('done'));
    }

    private function offer(
        string $title,
        OfferSelectionType $selectionType = OfferSelectionType::Newest,
        array $config = [],
        int $sortOrder = 0,
        bool $isActive = true,
        mixed $startsAt = null,
        mixed $endsAt = null,
    ): Offer {
        return Offer::query()->create([
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'selection_type' => $selectionType,
            'selection_config' => $config,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);
    }

    private function product(string $name): Product
    {
        $product = Product::factory()->create(['name' => $name]);
        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }
}
