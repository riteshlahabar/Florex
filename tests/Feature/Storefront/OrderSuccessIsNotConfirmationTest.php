<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * Business rule 5 on the one screen that is most likely to break it.
 *
 * Placing an order creates an `awaiting_confirmation` record, not a confirmed
 * sale: FLOREX checks stock and date availability and then accepts or
 * rejects, and a rejection triggers a refund. So `/order/{n}/success` must
 * read as **received**, never as confirmed. A customer who reads
 * "confirmed" stops watching for the rejection email and buys nothing else
 * for that occasion - this is a rule broken in copy, which is the kind a
 * customer actually acts on.
 *
 * Nothing is seeded here. Every customer-visible string on this page is an
 * admin-editable row, so the tests write sentinel values and assert on those:
 * an assertion against the seeded wording would be testing the seeder, and
 * would go green again the moment an admin edited the copy - which is exactly
 * when this rule is most at risk.
 *
 * `test_the_page_makes_no_hardcoded_claim_of_confirmation` is the guard
 * against the other half of the risk: wording baked into the Blade file,
 * where no admin edit can take it back out.
 */
class OrderSuccessIsNotConfirmationTest extends StorefrontTestCase
{
    private const AWAITING_LABEL = 'SENTINEL-awaiting-label';

    private const CONFIRMED_LABEL = 'SENTINEL-confirmed-label';

    private const NOTICE = 'SENTINEL-what-happens-next';

    private ?User $customer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'orders.status_label.awaiting_confirmation' => self::AWAITING_LABEL,
            'orders.status_label.confirmed' => self::CONFIRMED_LABEL,
            'orders.status_label.paid' => 'SENTINEL-paid-label',
            'orders.status_label.pending_payment' => 'SENTINEL-pending-label',
            'checkout.confirmation_notice' => self::NOTICE,
        ]);
    }

    /**
     * Asserted against `<main>` rather than the whole response on purpose:
     * the layout's `<title>` is "Order received", so a whole-page
     * `assertSee('received')` passes even with a heading that reads "Your
     * order is confirmed!". That weaker version was written first and did not
     * go red when the heading was deliberately broken.
     */
    public function test_the_page_reads_as_received_and_awaiting_confirmation(): void
    {
        $order = $this->myOrder(OrderStatus::AwaitingConfirmation, PaymentStatus::Paid);

        $main = $this->mainOf(route('order.success', $order->order_number));

        $this->assertStringContainsString('received', $main);
        $this->assertStringContainsString(self::AWAITING_LABEL, $main);
        $this->assertStringNotContainsString(self::CONFIRMED_LABEL, $main);
    }

    /**
     * The explanation of what FLOREX does next is the part that makes
     * "received" mean something. A page that said "received" and then nothing
     * else would satisfy the letter of the rule and still leave the customer
     * believing the sale is done.
     */
    public function test_the_page_explains_that_florex_confirms_before_accepting(): void
    {
        $order = $this->myOrder(OrderStatus::AwaitingConfirmation, PaymentStatus::Paid);

        $this->get(route('order.success', $order->order_number))
            ->assertOk()
            ->assertSee(self::NOTICE);
    }

    /**
     * The page is reachable for any of the customer's own orders - it is a
     * plain GET they can bookmark or revisit. So no state that is not yet
     * confirmed may ever render the confirmed wording.
     */
    public function test_no_pre_confirmation_state_renders_the_confirmed_wording(): void
    {
        $states = [
            [OrderStatus::AwaitingConfirmation, PaymentStatus::Pending],
            [OrderStatus::AwaitingConfirmation, PaymentStatus::Failed],
            [OrderStatus::AwaitingConfirmation, PaymentStatus::Paid],
        ];

        foreach ($states as [$status, $paymentStatus]) {
            $order = $this->myOrder($status, $paymentStatus);

            $this->get(route('order.success', $order->order_number))
                ->assertOk()
                ->assertDontSee(
                    self::CONFIRMED_LABEL,
                    false
                );
        }
    }

    /**
     * With every admin-editable string on the page replaced by a sentinel,
     * anything left that speaks of confirmation is wording baked into the
     * Blade template.
     *
     * The scan is scoped to `<main>` - the chrome outside it is menu and
     * branding rows, not this page's copy.
     *
     * If this fails because genuinely correct copy was added, the copy still
     * belongs in a setting the admin can edit rather than in the template, so
     * the failure is the finding rather than a false alarm.
     */
    public function test_the_page_makes_no_hardcoded_claim_of_confirmation(): void
    {
        $order = $this->myOrder(OrderStatus::AwaitingConfirmation, PaymentStatus::Paid);

        $main = $this->mainOf(route('order.success', $order->order_number));

        $this->assertDoesNotMatchRegularExpression(
            '/\bconfirm/i',
            $main,
            "The order-received page has the word \"confirm\" baked into its template.\n"
            ."Every customer-visible string on this page is an admin-editable row; wording\n"
            ."about confirmation must come from one, so an admin can correct it.\n\nRendered <main>:\n".$main
        );
    }

    /**
     * The money line must not claim a payment that has not happened.
     *
     * Rule 3 is prepaid-only with server-side verification, so an order
     * sitting at `pending_payment` has paid nothing - and this page is a
     * bookmarkable GET, so that state really does reach it.
     */
    public function test_the_money_line_does_not_claim_payment_on_an_unpaid_order(): void
    {
        $paid = $this->myOrder(OrderStatus::AwaitingConfirmation, PaymentStatus::Paid);
        $unpaid = $this->myOrder(OrderStatus::AwaitingConfirmation, PaymentStatus::Pending);

        $this->get(route('order.success', $paid->order_number))
            ->assertOk()
            ->assertSee('Total paid');

        $this->get(route('order.success', $unpaid->order_number))
            ->assertOk()
            ->assertDontSee('Total paid')
            ->assertSee('Order total');
    }

    /**
     * The one case where the confirmed wording is correct: the customer came
     * back to the page after FLOREX accepted the order. The page must then
     * tell the truth too - a blanket suppression of the word would pass every
     * test above and leave this one wrong.
     */
    public function test_a_confirmed_order_is_allowed_to_say_so(): void
    {
        $order = $this->myOrder(OrderStatus::Confirmed, PaymentStatus::Paid);

        $this->get(route('order.success', $order->order_number))
            ->assertOk()
            ->assertSee(self::CONFIRMED_LABEL)
            // "FLOREX still has to confirm" would contradict it.
            ->assertDontSee(self::NOTICE);
    }

    /**
     * The rendered `<main>`, which is this page's own copy with the chrome
     * stripped off.
     */
    private function mainOf(string $url): string
    {
        $body = $this->get($url)->assertOk()->getContent();

        $start = strpos($body, '<main>');
        $end = strpos($body, '</main>');

        $this->assertNotFalse($start, 'The storefront layout rendered no <main> element.');
        $this->assertNotFalse($end, 'The storefront layout rendered no closing </main>.');

        return substr($body, $start, $end - $start);
    }

    /**
     * One signed-in customer per test, so several of their orders can be
     * fetched in the same test without the later sign-in orphaning the
     * earlier order.
     */
    private function myOrder(OrderStatus $status, PaymentStatus $paymentStatus): Order
    {
        $this->customer ??= $this->signIn();

        return Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => $status,
            'payment_status' => $paymentStatus,
        ]);
    }
}
