<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\FaqRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Repositories\MenuRepository;
use Florex\Content\Repositories\PageRepository;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\PincodeRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps the cache hardening shut, from the API side.
 *
 * Background: Laravel 13 ships `cache.serializable_classes => false`, so a
 * cached Eloquent model comes back as __PHP_Incomplete_Class. The write
 * succeeds, so the failure lands on the SECOND request - every cached endpoint
 * answered 200 cold and 500 warm, `/delivery/slots` and `/delivery/dates`
 * among them. Reproduced against the real MySQL database.
 *
 * Two fixes were possible. An allow-list of the cached classes in
 * config/cache.php was tried here and **rejected**: it reopens part of the
 * gadget-chain surface the flag exists to close, and the first person to cache
 * a new class without listing it breaks production silently. The repositories
 * cache primitive attribute rows instead (App\Support\Cache\ModelCache), so
 * there is nothing to allow-list.
 *
 * tests/Feature/CachedReadsSurviveTheCacheTest covers the repository reads.
 * This covers the two things that are the API's business: that the flag has not
 * been widened, and that no cached value would need it to be.
 */
class CacheSerializationTest extends ApiTestCase
{
    public function test_the_cache_hardening_is_not_widened(): void
    {
        $this->assertFalse(
            config('cache.serializable_classes'),
            'cache.serializable_classes must stay false. If a cached value needs a class '
            .'allow-listed, cache primitive rows instead - see App\Support\Cache\ModelCache.',
        );
    }

    /**
     * The real invariant: nothing object-shaped goes into the cache.
     *
     * Checked by doing exactly what a serializing store does - round-trip with
     * `allowed_classes: false` - to every value a repository caches.
     */
    public function test_no_cached_value_would_need_an_allow_list(): void
    {
        $this->seedCachedContent();

        // Self-check first: prove the assertion below can actually fail. A raw
        // Eloquent collection is what used to be cached, and it must not
        // survive - otherwise this whole test is decoration.
        $this->assertNotSame(
            [],
            $this->incompleteClassesIn($this->roundTrip(Colour::query()->get())),
            'The round-trip check is not detecting unserializable classes, so the '
            .'assertions below prove nothing',
        );

        $cached = [
            'colours' => app(ColourRepository::class)->active(),
            'category menu tree' => app(CategoryRepository::class)->menuTree(),
            'faqs' => app(FaqRepository::class)->groupedActive(),
            'home sections' => app(HomeSectionRepository::class)->activeOrdered(),
            'header menu' => app(MenuRepository::class)->byLocation(MenuLocation::Header),
            'page by slug' => app(PageRepository::class)->findBySlug('about-us'),
            'settings' => app(SettingsRepository::class)->all(),
            'serviceable pincodes' => app(PincodeRepository::class)->active(),
            'delivery slots' => app(SlotRepository::class)->active(),
        ];

        foreach ($cached as $label => $value) {
            // What the repository RETURNS is hydrated models - that is fine.
            // What matters is what it PUT in the cache, so the stored payload
            // is what gets checked.
            $this->assertStoredPayloadIsPrimitive($label);

            $this->assertNotNull($value, "{$label} returned null");
        }
    }

    public function test_a_cached_endpoint_answers_the_same_twice(): void
    {
        $this->seedCachedContent();

        $first = $this->getJson($this->url('colours'))->assertOk();
        $second = $this->getJson($this->url('colours'))->assertOk();

        $this->assertSame($first->json('data'), $second->json('data'));
    }

    public function test_the_home_screen_answers_the_same_twice(): void
    {
        $this->seedCachedContent();

        $first = $this->getJson($this->url('content/home'))->assertOk();
        $second = $this->getJson($this->url('content/home'))->assertOk();

        $this->assertSame($first->json('data'), $second->json('data'));
    }

    /**
     * Every key now in the cache must hold primitives only.
     */
    private function assertStoredPayloadIsPrimitive(string $label): void
    {
        foreach ($this->storedPayloads() as $key => $payload) {
            $this->assertSame(
                [],
                $this->incompleteClassesIn($this->roundTrip($payload)),
                "The cached payload at '{$key}' (reached via {$label}) contains an object "
                .'that cannot be unserialized. Cache attribute rows, not models.',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPayloads(): array
    {
        $keys = [
            ColourRepository::CACHE_KEY,
            CategoryRepository::MENU_CACHE_KEY,
            FaqRepository::CACHE_KEY,
            HomeSectionRepository::CACHE_KEY,
            SettingsRepository::CACHE_KEY,
            PincodeRepository::CACHE_KEY,
            SlotRepository::CACHE_KEY,
        ];

        $found = [];

        foreach ($keys as $key) {
            $value = Cache::get($key);

            if ($value !== null) {
                $found[$key] = $value;
            }
        }

        return $found;
    }

    private function roundTrip(mixed $value): mixed
    {
        return unserialize(serialize($value), ['allowed_classes' => false]);
    }

    /**
     * Walks an unserialized graph and collects anything PHP refused to
     * instantiate.
     *
     * @return array<int, string>
     */
    private function incompleteClassesIn(mixed $value, int $depth = 0): array
    {
        if ($depth > 12) {
            return [];
        }

        if ($value instanceof \__PHP_Incomplete_Class) {
            $name = ((array) $value)['__PHP_Incomplete_Class_Name'] ?? 'unknown';

            return [(string) $name];
        }

        if (is_array($value)) {
            return $this->scanMany($value, $depth);
        }

        if (is_object($value)) {
            return $this->scanMany((array) $value, $depth);
        }

        return [];
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return array<int, string>
     */
    private function scanMany(array $items, int $depth): array
    {
        $found = [];

        foreach ($items as $item) {
            $found = [...$found, ...$this->incompleteClassesIn($item, $depth + 1)];
        }

        return array_values(array_unique($found));
    }

    /**
     * One row for each cached read, so none of them short-circuits on an empty
     * result and skips the cache write entirely.
     */
    private function seedCachedContent(): void
    {
        Colour::query()->create([
            'name' => 'Red', 'slug' => 'red', 'hex' => '#ff0000', 'sort_order' => 0, 'is_active' => true,
        ]);
        Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);

        Faq::query()->create([
            'category' => 'Delivery',
            'question' => 'When do you deliver?',
            'answer' => 'On your chosen date.',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        HomeSection::query()->create([
            'type' => 'cta_strip',
            'title' => 'Pre-book today',
            'config' => ['button_label' => 'Shop now'],
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $menu = Menu::query()->create(['location' => 'header', 'name' => 'Header']);
        MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'Shop',
            'url' => '/shop',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        Page::query()->create([
            'slug' => 'about-us',
            'title' => 'About FLOREX',
            'body' => '<p>Nashik flowers.</p>',
            'is_published' => true,
        ]);

        // Carries a MoneyCast - the value object must not reach the cache.
        ServicePincode::factory()->create(['pincode' => '422001', 'delivery_charge_paise' => 5000]);
        DeliverySlot::factory()->withCapacity(5)->create();
    }
}
