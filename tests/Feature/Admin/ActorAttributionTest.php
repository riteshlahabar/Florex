<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\ApproveReviewAction;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;

/**
 * Who did what, resolved to the right person.
 *
 * Staff live in `admin_users` and customers in `users`, so an id is not an
 * identity on its own. These tests exist because the columns were moved onto
 * `admin_users` while the Eloquent relations still pointed at `users` - which
 * does not fail, it resolves to **whichever customer happens to share the id**.
 * Admin #1 confirming an order read back as customer #1 having done it.
 *
 * Every test here deliberately arranges for the two tables to share an id, so a
 * relation pointing at the wrong one produces a real person rather than null.
 */
class ActorAttributionTest extends AdminTestCase
{
    public function test_an_orders_confirmer_resolves_to_the_staff_member_not_a_customer(): void
    {
        [$admin, $customer] = $this->collidingIds();

        $order = Order::factory()->awaitingConfirmation()->create();
        app(ConfirmOrderAction::class)->handle($order, $admin->id);

        $confirmer = $order->fresh()?->confirmedBy;

        $this->assertInstanceOf(AdminUser::class, $confirmer);
        $this->assertSame('Priya the manager', $confirmer->name);
        $this->assertNotSame($customer->name, $confirmer->name);
    }

    public function test_a_reviews_approver_resolves_to_the_staff_member(): void
    {
        [$admin, $customer] = $this->collidingIds();

        $review = new Review;
        $review->forceFill([
            'product_id' => Product::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'body' => 'Lovely.',
            'status' => ReviewStatus::Pending,
        ])->save();

        app(ApproveReviewAction::class)->handle($review->refresh(), $admin->id);

        $approver = $review->fresh()?->approver;

        $this->assertInstanceOf(AdminUser::class, $approver);
        $this->assertSame('Priya the manager', $approver->name);
        $this->assertNotSame($customer->name, $approver->name);
    }

    public function test_a_staff_transition_names_the_staff_member(): void
    {
        [$admin, $customer] = $this->collidingIds();

        $order = Order::factory()->awaitingConfirmation()->create();
        app(ConfirmOrderAction::class)->handle($order, $admin->id);

        $entry = $this->lastEntry($order);

        $this->assertSame(OrderActorType::Admin, $entry->changed_by_type);
        $this->assertInstanceOf(AdminUser::class, app(OrderStatusHistoryRepository::class)->actorOf($entry));
        $this->assertSame('Priya the manager', app(OrderStatusHistoryRepository::class)->actorOf($entry)?->name);
        $this->assertNotSame($customer->name, app(OrderStatusHistoryRepository::class)->actorOf($entry)?->name);
    }

    public function test_a_customer_transition_names_the_customer(): void
    {
        [$admin, $customer] = $this->collidingIds();

        // The same column, the same id range, the other table. This is why a
        // single belongsTo could never have been right.
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);
        app(CancelOrderAction::class)->handle($order, $customer->id, 'Changed my mind.');

        $entry = $this->lastEntry($order);

        $this->assertSame(OrderActorType::Customer, $entry->changed_by_type);
        $this->assertInstanceOf(User::class, app(OrderStatusHistoryRepository::class)->actorOf($entry));
        $this->assertSame('Alice the customer', app(OrderStatusHistoryRepository::class)->actorOf($entry)?->name);
        $this->assertNotSame($admin->name, app(OrderStatusHistoryRepository::class)->actorOf($entry)?->name);
    }

    public function test_a_system_transition_names_nobody_rather_than_guessing(): void
    {
        $this->collidingIds();

        $order = Order::factory()->create();
        // Payment verification is nobody's click - it arrives from the gateway.
        app(MarkOrderPaidAction::class)->handle($order);

        $entry = $this->lastEntry($order);

        $this->assertSame(OrderActorType::System, $entry->changed_by_type);
        $this->assertNull(app(OrderStatusHistoryRepository::class)->actorOf($entry));
    }

    /**
     * An admin and a customer carrying the SAME id, so a relation pointing at
     * the wrong table returns a real row instead of null.
     *
     * @return array{0: AdminUser, 1: User}
     */
    private function collidingIds(): array
    {
        $admin = AdminUser::factory()->manager()->create(['name' => 'Priya the manager']);
        $customer = User::factory()->create(['name' => 'Alice the customer']);

        $customer->forceFill(['id' => $admin->id])->save();

        $this->assertSame(
            $admin->id,
            $customer->fresh()?->id,
            'The fixture needs both tables to share an id, or this test proves nothing',
        );

        return [$admin, $customer->fresh()];
    }

    private function lastEntry(Order $order): OrderStatusHistory
    {
        return $order->statusHistory()->orderByDesc('id')->firstOrFail();
    }
}
