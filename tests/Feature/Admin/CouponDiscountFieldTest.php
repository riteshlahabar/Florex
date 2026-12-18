<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Offers\Enums\CouponType;
use Florex\Offers\Models\Coupon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * A coupon is a percent discount or a fixed amount discount, with one
 * Discount field and no maximum-discount cap (owner, 18-12-2026).
 */
class CouponDiscountFieldTest extends AdminTestCase
{
    public function test_the_form_offers_the_two_types_and_no_cap_field(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.coupons.create'))
            ->assertOk()
            ->assertSee('Percent discount')
            ->assertSee('Fixed amount discount')
            ->assertSee('Percent off the order, 1 to 100.')
            ->assertDontSee('max_discount', false)
            ->assertDontSee('Max discount');
    }

    public function test_editing_a_fixed_coupon_shows_the_rupee_help(): void
    {
        $coupon = Coupon::factory()->fixed(15000)->create();

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.coupons.edit', $coupon))
            ->assertSee('Rupees off the order, e.g. 150.')
            ->assertSee('value="150.00"', false);
    }

    public function test_a_fixed_discount_of_zero_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), ['code' => 'NOTHING', 'type' => 'fixed', 'value' => '0'])
            ->assertSessionHasErrors(['value' => 'A fixed amount discount must be more than ₹0, e.g. 150.']);

        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_a_percent_of_zero_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), ['code' => 'NOTHING', 'type' => 'percent', 'value' => '0'])
            ->assertSessionHasErrors(['value' => 'A percentage is a whole number from 1 to 100.']);
    }

    public function test_a_sent_cap_is_ignored_and_the_column_is_gone(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.store'), [
                'code' => 'HALF', 'type' => 'percent', 'value' => '50', 'max_discount' => '200', 'is_active' => '1',
            ])
            ->assertRedirect(route('admin.offers.coupons.index'));

        $this->assertSame(CouponType::Percent, Coupon::query()->sole()->type);
        $this->assertFalse(Schema::hasColumn('coupons', 'max_discount_paise'));
    }

    /**
     * A sheet exported before the cap was removed still carries the column;
     * it must import, with the cap ignored.
     */
    public function test_an_old_sheet_with_a_max_discount_column_still_imports(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cpn').'.csv';
        file_put_contents($path, implode("\n", [
            'Code,Description,Type,Value (percent or INR),Min order (INR),Max discount (INR),Usage limit,Per customer,Used,Starts,Ends,Status',
            'OLDSHEET,,Percent,20,,300.00,,,0,,,Active',
        ]));

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.coupons.import'), ['file' => new UploadedFile($path, 'c.csv', null, null, true)])
            ->assertSessionHas('status', 'Imported 1 row.');

        $this->assertSame(20, Coupon::query()->where('code', 'OLDSHEET')->value('value'));
    }
}
