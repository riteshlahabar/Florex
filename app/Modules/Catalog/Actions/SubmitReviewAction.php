<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Contracts\VerifiesPurchase;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Events\ReviewSubmitted;
use Florex\Catalog\Exceptions\InvalidReviewRatingException;
use Florex\Catalog\Exceptions\ReviewAlreadySubmittedException;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Customers\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * A customer reviews a product.
 *
 * Three rules, all enforced here rather than in a controller:
 *
 * 1. The review is created `pending`. It is never visible until a moderator
 *    approves it, so this cannot be used to publish text on the storefront.
 * 2. `is_verified` is decided by whether the customer actually received the
 *    product in a delivered order - never from anything the client sent. The
 *    earning order is recorded on the review.
 * 3. One review per customer per product.
 *
 * `rating_avg` and `rating_count` on the product are deliberately NOT touched: a
 * pending review must not move the public average. That recalculation belongs to
 * moderation, in phase 4.
 */
class SubmitReviewAction
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly VerifiesPurchase $purchases,
    ) {}

    /**
     * @throws InvalidReviewRatingException
     * @throws ReviewAlreadySubmittedException
     */
    public function handle(Product $product, User $user, int $rating, ?string $body = null): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw InvalidReviewRatingException::make();
        }

        if ($this->reviews->existsFor($product->id, $user->id)) {
            throw ReviewAlreadySubmittedException::make();
        }

        $orderId = $this->purchases->deliveredOrderIdFor($user->id, $product->id);

        try {
            $review = $this->reviews->create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'order_id' => $orderId,
                'rating' => $rating,
                'body' => $body,
                'is_verified' => $orderId !== null,
                'status' => ReviewStatus::Pending,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two submissions raced past the check above; the unique index on
            // (product_id, user_id) is what actually decides, and the loser
            // gets the same answer it would have got a moment earlier.
            throw ReviewAlreadySubmittedException::make();
        }

        event(new ReviewSubmitted($review));

        return $review;
    }
}
