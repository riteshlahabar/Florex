<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Offers\Actions\GetOfferAction;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Http\Livewire\Admin\CouponHeadings;
use Florex\Offers\Http\Livewire\Admin\CouponsTable;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\CouponRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Coupons and offer collections.
 *
 * What matters is that what the admin saves is what checkout and the Offers
 * page read: a code stored lower-case never matches, a fixed amount stored in
 * rupees is a hundredth of the discount, and an offer config under the wrong
 * key resolves to nothing - each verified against the reading Action, not
 * just the row.
 */
class PromotionsAdminTest extends AdminTestCase
{
    public function test_a_coupon_is_stored_in_capitals_and_paise(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), [
                'code' => 'diwali150', 'type' => 'fixed', 'value' => '150.50',
                'min_order' => '999', 'starts_at' => '01-11-2027 00:00', 'ends_at' => '10-11-2027 23:59',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.offers.coupons.index'));

        $coupon = app(CouponRepository::class)->findActiveByCode('Diwali150');

        $this->assertNotNull($coupon);
        $this->assertSame(CouponType::Fixed, $coupon->type);
        $this->assertSame(15050, $coupon->value);
        $this->assertSame(99900, $coupon->min_order_paise->paise);
        $this->assertSame('01-11-2027 00:00', Dates::dateTime($coupon->starts_at));
    }

    public function test_a_percentage_over_100_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), ['code' => 'HALF', 'type' => 'percent', 'value' => '150'])
            ->assertSessionHasErrors('value');

        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_a_coupon_must_end_after_it_starts_in_the_project_format(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), [
                'code' => 'BACK', 'type' => 'percent', 'value' => '10',
                'starts_at' => '10-11-2027 00:00', 'ends_at' => '2027-11-01',
            ])
            ->assertSessionHasErrors('ends_at');
    }

    public function test_switching_a_coupon_off_stops_checkout_finding_it(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SPRING']);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.offers.coupons.toggle', $coupon));

        $this->assertNull(app(CouponRepository::class)->findActiveByCode('SPRING'));
    }

    public function test_the_coupon_list_counts_redemptions_and_filters_expired(): void
    {
        Coupon::factory()->create(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'NEW']);

        Livewire::actingAs($this->admin())
            ->test(CouponsTable::class)
            ->set('filters.status', 'expired')
            ->assertViewHas('rows', fn ($rows): bool => $rows->pluck('code')->all() === ['OLD']);
    }

    public function test_a_hand_picked_offer_keeps_its_products_in_the_order_chosen(): void
    {
        $first = Product::factory()->create(['sku' => 'FLO-ROSE-001']);
        $second = Product::factory()->create(['sku' => 'FLO-LILY-001']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Valentines Week', 'selection_type' => 'manual',
                'product_ids' => [(string) $second->id, (string) $first->id], 'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $offer = Offer::query()->firstOrFail();
        $this->assertSame('valentines-week', $offer->slug);
        $this->assertSame([$second->id, $first->id], $offer->selection_config['product_ids']);
        $this->assertCount(2, app(GetOfferAction::class)->handle('valentines-week')->products);
    }

    public function test_an_unknown_product_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Typos', 'selection_type' => 'manual', 'product_ids' => ['999999'],
            ])
            ->assertSessionHasErrors(['product_ids.0' => 'One of those products no longer exists.']);
    }

    public function test_a_category_offer_is_written_under_the_key_the_reader_uses(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'All Roses', 'selection_type' => 'category',
                'category_ids' => [(string) $category->id], 'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNotEmpty(app(GetOfferAction::class)->handle('all-roses')->products);
    }

    /**
     * The banner is uploaded on the offer form; a typed path or URL is no
     * longer accepted at all, so nothing can point off the site.
     */
    public function test_an_offer_banner_is_an_upload_and_a_typed_url_is_ignored(): void
    {
        Storage::fake(ImageStore::DISK);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Week of roses', 'selection_type' => 'newest', 'banner' => 'https://evil.example/x.png',
                'banner_file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf'),
            ])
            ->assertSessionHasErrors('banner_file');

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Week of roses', 'selection_type' => 'newest', 'banner' => 'https://evil.example/x.png',
                'banner_file' => UploadedFile::fake()->image('roses.jpg', 1200, 400),
            ])
            ->assertSessionHasNoErrors();

        $this->assertStringStartsWith('uploads/offers/', (string) Offer::query()->sole()->banner);
    }

    public function test_promotions_need_the_offers_ability(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.offers.coupons.index'))
            ->assertForbidden();
    }

    public function test_the_screens_render(): void
    {
        $admin = $this->admin();
        $coupon = Coupon::factory()->create();

        foreach ([
            route('admin.offers.coupons.index'), route('admin.offers.coupons.create'),
            route('admin.offers.coupons.edit', $coupon), route('admin.offers.collections.index'),
            route('admin.offers.collections.create'),
        ] as $url) {
            $this->actingAs($admin, 'admin')->get($url)->assertOk();
        }
    }

    public function test_coupons_import_with_rupees_and_percentages(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cpn').'.csv';
        file_put_contents($path, implode('
', [
            implode(',', CouponHeadings::ALL),
            'welcome10,First order,Percent,10,,,1,0,,,Active',
            'FLAT50,,Fixed,50.00,499.00,100,,0,01-01-2027 00:00,31-01-2027 23:59,Inactive',
        ]));

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.import'), ['file' => new UploadedFile($path, 'c.csv', null, null, true)])
            ->assertSessionHas('status', 'Imported 2 rows.');

        $welcome = Coupon::query()->where('code', 'WELCOME10')->firstOrFail();
        $this->assertSame(10, $welcome->value);
        $this->assertSame(1, $welcome->per_user_limit);
        $this->assertSame(5000, Coupon::query()->where('code', 'FLAT50')->value('value'));
    }
}
