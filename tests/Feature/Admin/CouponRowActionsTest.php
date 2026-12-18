<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\CouponRedemption;
use Florex\Orders\Models\Order;

/**
 * The coupon list's row actions: the Active / Inactive switch and the guarded
 * delete. A coupon any order has used must survive - the redemption is the
 * record of what discount that order was given.
 */
class CouponRowActionsTest extends AdminTestCase
{
    public function test_the_list_shows_the_switch_and_the_delete_icon(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ROSES10']);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.coupons.index'))
            ->assertOk()
            ->assertSee(route('admin.offers.coupons.toggle', $coupon), false)
            ->assertSee(route('admin.offers.coupons.destroy', $coupon), false)
            ->assertSee('coupon-active-'.$coupon->id, false);
    }

    public function test_the_switch_turns_a_coupon_off_and_on_again(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ROSES10', 'is_active' => true]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.offers.coupons.toggle', $coupon))
            ->assertSessionHas('status', 'ROSES10 can no longer be used.');
        $this->assertFalse($coupon->refresh()->is_active);

        $this->post(route('admin.offers.coupons.toggle', $coupon))
            ->assertSessionHas('status', 'ROSES10 can be used again.');
        $this->assertTrue($coupon->refresh()->is_active);
    }

    public function test_an_unused_coupon_is_deleted(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'UNUSED']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.offers.coupons.index'))
            ->assertSessionHas('status', 'Coupon UNUSED deleted.');

        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_a_redeemed_coupon_is_refused_and_kept(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'USED']);
        $order = Order::factory()->create(['coupon_id' => $coupon->id]);
        CouponRedemption::query()->create([
            'coupon_id' => $coupon->id, 'user_id' => $order->user_id,
            'order_id' => $order->id, 'discount_paise' => 5000,
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.coupons.destroy', $coupon))
            ->assertSessionHasErrors(['coupon' => 'USED cannot be deleted: it has 1 redemption and 1 order. '
                .'Switch it off instead - customers can no longer use it and order history stays intact.']);

        $this->assertTrue(Coupon::query()->whereKey($coupon->id)->exists());
        $this->assertSame(1, CouponRedemption::query()->count());
    }

    /**
     * A rejected or cancelled order has its redemption released, but the
     * order still names the coupon it was placed with.
     */
    public function test_a_coupon_named_by_an_order_without_a_redemption_is_refused(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'RELEASED']);
        Order::factory()->create(['coupon_id' => $coupon->id]);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.coupons.destroy', $coupon))
            ->assertSessionHasErrors('coupon');

        $this->assertTrue(Coupon::query()->whereKey($coupon->id)->exists());
    }

    public function test_a_role_without_the_offers_ability_cannot_toggle_or_delete(): void
    {
        $coupon = Coupon::factory()->create(['is_active' => true]);
        $this->actingAs($this->admin(AdminRole::Operations), 'admin');

        $this->post(route('admin.offers.coupons.toggle', $coupon))->assertForbidden();
        $this->delete(route('admin.offers.coupons.destroy', $coupon))->assertForbidden();

        $this->assertTrue($coupon->refresh()->is_active);
    }
}
