<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Http\Livewire\Storefront\ShopFilters;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Storefront\StorefrontTestCase;

/**
 * Every sort the shop offers really sorts, whichever spelling the settings row
 * was saved with, and the price sorts exist only for an approved customer.
 */
class ShopSortOptionsTest extends StorefrontTestCase
{
    /** What live databases hold: the older spelling, with labels the owner may have edited. */
    private const array SAVED = [
        'featured' => 'Our picks', 'newest' => 'Newest', 'name_asc' => 'Name: A to Z',
        'name_desc' => 'Name: Z to A', 'price_asc' => 'Cheapest first', 'price_desc' => 'Price: High to Low',
    ];

    private const array EXPECTED = [
        'featured' => ['Sort Mango', 'Sort Zinnia', 'Sort Aster'],
        'newest' => ['Sort Zinnia', 'Sort Aster', 'Sort Mango'],
        'name-asc' => ['Sort Aster', 'Sort Mango', 'Sort Zinnia'],
        'name-desc' => ['Sort Zinnia', 'Sort Mango', 'Sort Aster'],
        'price-low' => ['Sort Zinnia', 'Sort Mango', 'Sort Aster'],
        'price-high' => ['Sort Aster', 'Sort Mango', 'Sort Zinnia'],
    ];

    private const array SPELLINGS = [
        'featured' => 'featured', 'newest' => 'newest', 'name_asc' => 'name-asc', 'name_desc' => 'name-desc',
        'price_asc' => 'price-low', 'price_desc' => 'price-high', 'name-asc' => 'name-asc', 'name-desc' => 'name-desc',
        'price-low' => 'price-low', 'price-high' => 'price-high',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['Sort Mango', 20000, true, 1, 3], ['Sort Zinnia', 10000, false, 2, 1], ['Sort Aster', 30000, false, 3, 2]] as [$name, $paise, $featured, $order, $daysOld]) {
            $product = Product::factory()->create([
                'name' => $name, 'is_featured' => $featured, 'sort_order' => $order, 'created_at' => now()->subDays($daysOld),
            ]);
            ProductVariant::factory()->for($product)->create(['price_paise' => $paise]);
        }

        $this->saveOptions(self::SAVED);
    }

    public function test_each_option_offered_to_an_approved_customer_sorts_the_shop(): void
    {
        $this->actingAs(User::factory()->create());

        $offered = $this->offered((string) $this->get('/shop')->assertOk()->getContent());
        $this->assertSame(array_combine(array_keys(self::EXPECTED), array_values(self::SAVED)), $offered);

        foreach (array_keys($offered) as $value) {
            $page = $this->get("/shop?sort={$value}")->assertOk()->assertSeeInOrder(self::EXPECTED[$value]);
            $page->assertSee('<option value="'.$value.'" selected', false);
        }
    }

    public function test_a_new_install_offers_the_same_working_options(): void
    {
        Setting::query()->where('key', 'shop.sort_options')->delete();
        $this->seed(ContentSettingsSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->assertSame(array_keys(self::EXPECTED), array_keys($this->offered((string) $this->get('/shop')->getContent())));
    }

    public function test_the_api_sorts_by_either_spelling(): void
    {
        $token = User::factory()->create()->createToken('t')->plainTextToken;

        foreach (self::SPELLINGS as $sent => $sort) {
            foreach (["products?sort={$sent}", "search?q=Sort&sort={$sent}"] as $path) {
                $answer = $this->withToken($token)->getJson("/api/v1/{$path}")->assertOk();
                $this->assertSame(self::EXPECTED[$sort], $answer->json('data.*.name'), $path);
            }
        }
    }

    public function test_an_old_link_still_sorts_and_selects_its_option(): void
    {
        $this->actingAs(User::factory()->create())->get('/shop?sort=price_desc')->assertOk()
            ->assertSeeInOrder(self::EXPECTED['price-high'])
            ->assertSee('<option value="price-high" selected', false);
    }

    /**
     * @return array<string, array{ApprovalStatus|null}>
     */
    public static function callersWithoutPrices(): array
    {
        return ['guest' => [null], ...array_combine(
            ['pending', 'information requested', 'rejected', 'suspended'],
            [[ApprovalStatus::Pending], [ApprovalStatus::InfoRequested], [ApprovalStatus::Rejected], [ApprovalStatus::Suspended]],
        )];
    }

    #[DataProvider('callersWithoutPrices')]
    public function test_without_price_access_the_price_sorts_are_neither_offered_nor_usable(?ApprovalStatus $status): void
    {
        $customer = $status === null ? null : User::factory()->approval($status)->create();

        if ($customer !== null) {
            $this->actingAs($customer);
        }

        $offered = $this->offered((string) $this->get('/shop')->getContent());
        $this->assertSame(['featured', 'newest', 'name-asc', 'name-desc'], array_keys($offered));

        foreach (['price-low', 'price-high', 'price_asc', 'price_desc'] as $sort) {
            $this->get("/shop?sort={$sort}")->assertOk()
                ->assertSeeInOrder(self::EXPECTED['featured'])
                ->assertSee('<option value="featured" selected', false);
        }

        $this->app['auth']->forgetGuards();
        $headers = $customer === null ? [] : ['Authorization' => 'Bearer '.$customer->createToken('t')->plainTextToken];

        foreach (['price-low', 'price_asc', 'price-high', 'price_desc'] as $sort) {
            $names = $this->getJson("/api/v1/products?sort={$sort}", $headers)->assertOk()->json('data.*.name');
            $this->assertSame(self::EXPECTED['featured'], $names, $sort);
        }
    }

    public function test_an_option_that_names_no_sort_is_not_offered_and_a_broken_value_is_harmless(): void
    {
        $this->saveOptions(['newest' => 'Newest', 'popular' => 'Most popular']);

        $this->assertSame(['newest' => 'Newest'], $this->offered((string) $this->get('/shop')->getContent()));
        $this->get('/shop?sort[]=price-low')->assertOk()->assertSeeInOrder(self::EXPECTED['featured']);
        $this->getJson('/api/v1/products?sort=popular')->assertStatus(422);
    }

    public function test_the_filters_keep_the_chosen_sort(): void
    {
        Livewire::withQueryParams(['sort' => 'name_desc'])
            ->test(ShopFilters::class, ['categories' => collect(), 'colours' => collect()])
            ->assertSet('carry', ['sort' => 'name-desc']);
    }

    /**
     * @param  array<string, string>  $options
     */
    private function saveOptions(array $options): void
    {
        Setting::query()->updateOrCreate(['key' => 'shop.sort_options'], ['value' => json_encode($options), 'group' => 'shop', 'type' => 'json']);
        app(SettingsRepository::class)->forget();
    }

    /**
     * @return array<string, string> value => label, as the sort box lists them
     */
    private function offered(string $html): array
    {
        $this->assertSame(1, preg_match('#<select name="sort".*?</select>#s', $html, $select));
        preg_match_all('#<option value="([^"]+)"[^>]*>([^<]+)</option>#', $select[0], $options);

        return array_combine($options[1], $options[2]);
    }
}
