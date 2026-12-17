<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;

/**
 * The checkout screen composing.
 *
 * It is the most assembled page on the storefront - cart, totals, delivery
 * dates, address book and payment methods, five sources - and until now its
 * only test was "an empty cart redirects to the cart". Everything that
 * actually renders was unexercised, which matters because two of those
 * sources came back empty on the second request when the cached-model bug was
 * live: the date and slot pickers vanished and the page still answered 200.
 *
 * Totals are asserted as rendered money, not as paise, because the page is
 * the last thing a customer reads before paying.
 */
class CheckoutPageTest extends CheckoutTestCase
{
    public function test_the_page_renders_the_cart_lines_and_the_recalculated_totals(): void
    {
        $this->guestCartWith(quantity: 2, pricePaise: 79500);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Checkout')
            ->assertSee('Crimson Roses')
            // Two at ₹795: the line price, then the subtotal.
            ->assertSee('₹795')
            ->assertSee('₹1,590');
    }

    /**
     * All three notices are admin rows, and each says something different a
     * customer needs before paying: advance booking only (rule 1), prepaid
     * only (rule 3), and FLOREX confirms before accepting (rule 5).
     */
    public function test_the_page_carries_the_three_notices_the_rules_require(): void
    {
        $this->guestCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('SENTINEL-advance-booking-only')
            ->assertSee('SENTINEL-prepaid-only')
            ->assertSee('SENTINEL-florex-confirms');
    }

    /**
     * Two payment methods: online (Razorpay) and cash on delivery. Online is
     * shown but not selectable until the Razorpay keys are configured; COD is
     * an admin switch.
     */
    public function test_cod_is_offered_and_online_payment_waits_for_razorpay_keys(): void
    {
        config(['services.razorpay.key_id' => null, 'services.razorpay.key_secret' => null]);
        $this->guestCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Cash on delivery')
            ->assertSee('Online (Razorpay)')
            ->assertSee('Not available yet');
    }

    public function test_a_guest_is_told_to_add_an_address_rather_than_shown_an_empty_list(): void
    {
        $this->guestCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('You have no saved addresses.');
    }

    /**
     * The controller documents a trap worth a test: on a session-guard route
     * `$request->user()` reads the session, and naming the wrong guard here
     * would show a signed-in customer an empty address book. So this asserts
     * the book actually appears - and that it is only ever their own.
     */
    public function test_a_signed_in_customer_sees_their_own_address_book_and_only_theirs(): void
    {
        $customer = $this->signIn();

        $stranger = User::factory()->create();
        Address::query()->create($this->rawAddress($stranger->id, ['label' => 'Zz-Not-Mine']));
        Address::query()->create($this->rawAddress($customer->id, ['label' => 'Zz-Mine']));

        $this->cartFor($customer);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Zz-Mine')
            ->assertDontSee('Zz-Not-Mine')
            ->assertDontSee('You have no saved addresses.');
    }

    /**
     * An empty cart is a redirect, not an empty checkout form - there is
     * nothing to check out and no total to quote.
     */
    public function test_an_empty_cart_redirects_to_the_cart(): void
    {
        $this->get(route('checkout'))->assertRedirect(route('cart'));
    }

    /**
     * A cart belonging to another visitor must not furnish this page. The
     * guest cart is keyed by an opaque session token, so a visitor arriving
     * with no token of their own gets an empty cart and the redirect.
     */
    public function test_another_visitors_cart_does_not_reach_this_page(): void
    {
        $theirs = Cart::factory()->guest()->create(['session_token' => 'their-token']);
        $this->lineOn($theirs, 1, 79500);

        // No token in this visitor's session.
        $this->get(route('checkout'))->assertRedirect(route('cart'));
    }
}
