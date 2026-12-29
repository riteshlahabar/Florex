<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Models\Product;
use Florex\Content\Actions\ResolveHomeSectionsAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Offers\Actions\GetOfferAction;
use Florex\Offers\Actions\ListOffersAction;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seeders and the resolvers are a contract: a config key the seeder writes
 * and the resolver does not read produces an **empty section**, not an error.
 *
 * That is how every seeded offer silently resolved to zero products -
 * `OffersSeeder` wrote `category_ids` while `GetOfferAction` read `category_id`.
 * A test asserting the Action returned a non-null result passed the whole time.
 *
 * So these tests run the real seeders and assert the resolvers return
 * **non-empty** results. Anything asserting only shape would not have caught it.
 */
class SeededContentResolvesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_seeded_offer_resolves_at_least_one_product(): void
    {
        $offers = app(ListOffersAction::class)->handle();

        $this->assertGreaterThan(0, $offers->count(), 'The seeders should ship live offers.');

        foreach ($offers as $offer) {
            $resolved = app(GetOfferAction::class)->handle($offer->slug);

            $this->assertNotNull($resolved, "Offer [{$offer->slug}] did not resolve.");
            $this->assertFalse(
                $resolved->isEmpty(),
                "Offer [{$offer->slug}] resolved to zero products - check its selection_config keys."
            );
        }
    }

    public function test_every_seeded_category_offer_names_categories_the_resolver_can_read(): void
    {
        $categoryOffers = Offer::query()
            ->where('selection_type', OfferSelectionType::Category)
            ->get();

        $this->assertGreaterThan(0, $categoryOffers->count());

        foreach ($categoryOffers as $offer) {
            $this->assertNotSame(
                [],
                CategorySelection::fromConfig($offer->selection_config ?? []),
                "Offer [{$offer->slug}] has a category selection the resolver cannot read."
            );
        }
    }

    public function test_the_seeded_homepage_resolves_renderable_sections(): void
    {
        $sections = app(ResolveHomeSectionsAction::class)->handle();

        $this->assertGreaterThan(0, $sections->count());

        $byType = $sections->groupBy(fn ($section): string => $section->type->value);

        // The three section types that draw rows from other modules must all
        // actually resolve rows on seeded data.
        $this->assertTrue($byType->has(HomeSectionType::HeroSlider->value));
        $this->assertTrue($byType->has(HomeSectionType::CategoryGrid->value));
        $this->assertTrue($byType->has(HomeSectionType::ProductCarousel->value));

        foreach ([HomeSectionType::HeroSlider, HomeSectionType::CategoryGrid] as $type) {
            $this->assertGreaterThan(
                0,
                $byType->get($type->value)->first()->items->count(),
                "Seeded [{$type->value}] resolved no items."
            );
        }

        foreach ($byType->get(HomeSectionType::ProductCarousel->value) as $carousel) {
            $this->assertGreaterThan(
                0,
                $carousel->items->count(),
                'A seeded product carousel resolved no products - check its config keys.'
            );
        }
    }

    public function test_a_self_contained_seeded_section_is_still_rendered(): void
    {
        $types = app(ResolveHomeSectionsAction::class)
            ->handle()
            ->pluck('type')
            ->map(fn (HomeSectionType $type): string => $type->value)
            ->all();

        // These carry their own copy, so they must survive the skip-empty pass.
        $this->assertContains(HomeSectionType::CtaStrip->value, $types);
    }

    /** The one-line summary is the first sentence: it ends in one full stop, not two. */
    public function test_no_seeded_product_summary_ends_in_two_full_stops(): void
    {
        $summaries = Product::query()->pluck('short_description');

        $this->assertNotEmpty($summaries);
        foreach ($summaries as $summary) {
            $this->assertMatchesRegularExpression('/[^.]\.$/', (string) $summary);
        }
    }
}
