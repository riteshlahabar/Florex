<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Exceptions\InvalidReviewRatingException;
use Florex\Catalog\Exceptions\ReviewAlreadySubmittedException;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * A submitted review is never published and never self-certifies: it lands
 * pending for moderation, and the verified badge comes from a delivered order
 * rather than from anything the client sent.
 */
class SubmitReviewTest extends DomainTestCase
{
    private SubmitReviewAction $action;

    private Product $product;

    private ProductVariant $variant;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(SubmitReviewAction::class);
        $this->product = Product::factory()->create();
        $this->variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
        $this->user = User::factory()->create();
    }

    public function test_a_review_lands_pending_and_is_not_publicly_visible(): void
    {
        $review = $this->action->handle($this->product, $this->user, 5, 'Beautiful roses.');

        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertNull($review->approved_at);
        $this->assertCount(0, app(ReviewRepository::class)
            ->approvedFor($this->product)->items());
    }

    public function test_a_review_without_a_delivered_order_is_not_verified(): void
    {
        $review = $this->action->handle($this->product, $this->user, 4);

        $this->assertFalse($review->is_verified);
        $this->assertNull($review->order_id);
    }

    public function test_a_delivered_order_earns_the_verified_badge_and_is_recorded(): void
    {
        $order = $this->deliveredOrder();

        $review = $this->action->handle($this->product, $this->user, 5, 'Arrived perfectly.');

        $this->assertTrue($review->is_verified);
        $this->assertSame($order->id, $review->order_id);
    }

    public function test_an_order_that_is_paid_but_not_delivered_does_not_verify(): void
    {
        $this->orderContainingProduct(OrderStatus::AwaitingConfirmation);

        $review = $this->action->handle($this->product, $this->user, 5);

        $this->assertFalse($review->is_verified);
    }

    public function test_someone_elses_delivered_order_does_not_verify_this_customer(): void
    {
        $this->deliveredOrder(User::factory()->create());

        $review = $this->action->handle($this->product, $this->user, 5);

        $this->assertFalse($review->is_verified);
    }

    public function test_a_delivered_order_for_a_different_product_does_not_verify(): void
    {
        $otherProduct = Product::factory()->create();
        $otherVariant = ProductVariant::factory()->create(['product_id' => $otherProduct->id]);
        $this->deliveredOrder(variant: $otherVariant);

        $review = $this->action->handle($this->product, $this->user, 5);

        $this->assertFalse($review->is_verified);
    }

    public function test_a_second_review_of_the_same_product_is_refused(): void
    {
        $this->action->handle($this->product, $this->user, 5);

        $this->expectException(ReviewAlreadySubmittedException::class);

        $this->action->handle($this->product, $this->user, 1, 'Changed my mind.');
    }

    public function test_a_different_customer_may_still_review_the_same_product(): void
    {
        $this->action->handle($this->product, $this->user, 5);

        $second = $this->action->handle($this->product, User::factory()->create(), 4);

        $this->assertSame(2, Review::query()->count());
        $this->assertSame(4, $second->rating);
    }

    public function test_the_same_customer_may_review_a_different_product(): void
    {
        $other = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $other->id]);

        $this->action->handle($this->product, $this->user, 5);
        $this->action->handle($other, $this->user, 3);

        $this->assertSame(2, Review::query()->count());
    }

    public function test_a_rating_below_one_is_refused(): void
    {
        $this->expectException(InvalidReviewRatingException::class);

        $this->action->handle($this->product, $this->user, 0);
    }

    public function test_a_rating_above_five_is_refused(): void
    {
        $this->expectException(InvalidReviewRatingException::class);

        $this->action->handle($this->product, $this->user, 6);
    }

    public function test_a_refused_rating_writes_nothing(): void
    {
        try {
            $this->action->handle($this->product, $this->user, 9);
        } catch (InvalidReviewRatingException) {
            // expected
        }

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_review_body_is_optional(): void
    {
        $review = $this->action->handle($this->product, $this->user, 5);

        $this->assertNull($review->body);
    }

    public function test_a_pending_review_does_not_move_the_public_rating(): void
    {
        $this->action->handle($this->product, $this->user, 5);

        $this->assertSame('0.00', $this->product->fresh()->rating_avg);
        $this->assertSame(0, $this->product->fresh()->rating_count);
    }

    public function test_status_and_verification_cannot_be_set_by_mass_assignment(): void
    {
        $review = Review::query()->create([
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'rating' => 5,
            'status' => ReviewStatus::Approved,
            'is_verified' => true,
        ]);

        $fresh = $review->fresh();

        $this->assertSame(ReviewStatus::Pending, $fresh->status);
        $this->assertFalse($fresh->is_verified);
    }

    private function deliveredOrder(?User $user = null, ?ProductVariant $variant = null): Order
    {
        return $this->orderContainingProduct(OrderStatus::Delivered, $user, $variant);
    }

    private function orderContainingProduct(
        OrderStatus $status,
        ?User $user = null,
        ?ProductVariant $variant = null,
    ): Order {
        $variant ??= $this->variant;

        $factory = $status === OrderStatus::Delivered
            ? Order::factory()->delivered()
            : Order::factory()->state(['status' => $status]);

        $order = $factory->create(['user_id' => ($user ?? $this->user)->id]);

        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'quantity' => 1,
            'unit_price_paise' => $variant->price_paise->paise,
            'line_total_paise' => $variant->price_paise->paise,
        ]);

        return $order;
    }
}
