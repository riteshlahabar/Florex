<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;

/**
 * Write confirmations as staff actually see them.
 *
 * `assertSessionHas('status', ...)` is not enough, and this suite exists
 * because my own toggle tests had only that. It passes against a layout that
 * renders nothing - the phase 3 session shipped exactly that on the storefront:
 * four confirmations written into the session and read by no view, so a
 * customer who saved something to their wishlist was told nothing at all.
 *
 * So every test here **follows the redirect** and asserts the words on the
 * rendered page. Anything only a human reads needs a human-readable assertion
 * or it is unguarded by construction.
 *
 * The messages are also checked for being *correct*, not merely present: the
 * PIN toggle shipped with a message that announced the opposite of what it had
 * just done, because it read the flag after the Action had refreshed the model.
 */
class AdminFlashMessagesTest extends AdminTestCase
{
    public function test_confirming_an_order_tells_the_admin_on_the_page(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertRedirect();

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee("Order {$order->order_number} confirmed.");
    }

    public function test_rejecting_an_order_says_it_was_refunded(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/orders/{$order->id}/reject", ['reason' => 'Roses sold out at market.'])
            ->assertRedirect();

        // Staff need to know the refund happened, not just that the order went.
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee("Order {$order->order_number} rejected and refunded.");
    }

    public function test_the_pincode_toggle_says_what_it_actually_did(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->get('/admin/delivery/pincodes')
            ->assertOk()
            ->assertSee('FLOREX no longer delivers to 422001.')
            // The wording the bug produced: it read the flag after the Action
            // refreshed the model, so switching off announced switching on.
            ->assertDontSee('FLOREX now delivers to 422001.');
    }

    public function test_reopening_a_pincode_says_the_opposite(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);
        $pincode->forceFill(['is_active' => false])->save();
        $admin = $this->admin();

        // The paired direction. A suite that only tested one would pass against
        // a message hardcoded to that one.
        $this->actingAs($admin, 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->get('/admin/delivery/pincodes')
            ->assertOk()
            ->assertSee('FLOREX now delivers to 422001.')
            ->assertDontSee('FLOREX no longer delivers to 422001.');
    }

    public function test_closing_a_slot_says_orders_already_in_it_are_safe(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create(['label' => 'Morning']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/delivery/slots/{$slot->id}/toggle")
            ->assertRedirect();

        // The reassurance is the point: an admin closing a slot needs to know
        // they have not just cancelled the orders in it.
        $this->actingAs($admin, 'admin')
            ->get('/admin/delivery/slots')
            ->assertOk()
            ->assertSee('Orders already in it are unaffected.');
    }

    public function test_publishing_a_review_tells_the_moderator(): void
    {
        $review = new Review;
        $review->forceFill([
            'product_id' => Product::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'body' => 'Lovely roses.',
            'status' => ReviewStatus::Pending,
        ])->save();

        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/reviews/{$review->id}/approve")
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->get('/admin/reviews')
            ->assertOk()
            ->assertSee('Review published.');
    }

    public function test_a_refused_rule_is_shown_as_an_error_not_as_success(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post("/admin/orders/{$order->id}/confirm");

        /*
         * The second confirm is refused by the domain. Staff must see why, and
         * must NOT see a success message.
         *
         * `from()` then `followingRedirects()` rather than asserting the
         * session and fetching the page separately: the renderer uses `back()`,
         * so without a referer the redirect goes to `/` - the storefront home
         * page - which renders and consumes the flashed errors before the admin
         * page is ever asked for. Following the real redirect from the real
         * page is both more faithful and the only version that works.
         */
        $this->actingAs($admin, 'admin')
            ->from('/admin/orders/confirmation-queue')
            ->followingRedirects()
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertOk()
            ->assertSee('An order cannot move from confirmed to confirmed.')
            ->assertDontSee("Order {$order->order_number} confirmed.");
    }
}
