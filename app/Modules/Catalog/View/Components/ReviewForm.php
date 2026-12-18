<?php

declare(strict_types=1);

namespace Florex\Catalog\View\Components;

use Florex\Catalog\Actions\GetOwnReviewStatusesAction;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Support\ReviewCopy;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-product.review-form :product="$product" />` - the "Write a review" block
 * on the product page, in one of four states:
 *
 * - `guest`: a link to sign in that brings the visitor back to the form;
 * - `thanks`: straight after a submission;
 * - `reviewed`: the customer already reviewed this product - say where it
 *   stands in moderation instead of offering a form that would be refused;
 * - `form`: the form itself.
 *
 * Class-based so the status Action is constructor-injected and the product
 * page controller (shared with other work) needs no change.
 */
class ReviewForm extends Component
{
    public string $state;

    public ?string $ownStatusText = null;

    public function __construct(
        GetOwnReviewStatusesAction $ownStatuses,
        AuthFactory $auth,
        public Product $product,
    ) {
        $userId = $auth->guard('web')->id();

        if ($userId === null) {
            $this->state = 'guest';

            return;
        }

        if (session()->has('review_submitted')) {
            $this->state = 'thanks';

            return;
        }

        $status = $ownStatuses->handle((int) $userId, [$product->id])[$product->id] ?? null;

        $this->state = $status === null ? 'form' : 'reviewed';
        $this->ownStatusText = match ($status) {
            ReviewStatus::Pending => ReviewCopy::get('own_pending'),
            ReviewStatus::Approved => ReviewCopy::get('own_approved'),
            ReviewStatus::Rejected => ReviewCopy::get('own_rejected'),
            null => null,
        };
    }

    public function copy(string $key): string
    {
        return ReviewCopy::get($key);
    }

    public function render(): View
    {
        return view('components.product.review-form');
    }
}
