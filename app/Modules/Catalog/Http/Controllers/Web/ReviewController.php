<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Exceptions\ReviewAlreadySubmittedException;
use Florex\Catalog\Http\Requests\Web\StoreReviewRequest;
use Florex\Catalog\Support\ReviewCopy;
use Florex\Customers\Models\User;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The storefront review form. Validates and delegates to SubmitReviewAction -
 * the same Action the API calls - so pending moderation, the verified badge
 * and one-review-per-product are decided in one place for both clients.
 */
class ReviewController
{
    /**
     * GET /product/{slug}/review - the "Sign in to write a review" link.
     *
     * Behind `auth`, so a guest is sent to sign in with this URL remembered as
     * the intended one, and comes straight back to the form afterwards.
     */
    public function create(string $slug): RedirectResponse
    {
        return redirect()->to($this->formUrl($slug));
    }

    /**
     * POST /product/{slug}/reviews
     */
    public function store(
        StoreReviewRequest $request,
        string $slug,
        FindProductAction $findProduct,
        SubmitReviewAction $submitReview,
    ): RedirectResponse {
        $product = $findProduct->handle($slug) ?? throw new NotFoundHttpException;

        /** @var User $user */
        $user = $request->user();

        try {
            $submitReview->handle($product, $user, $request->rating(), $request->body());
        } catch (ReviewAlreadySubmittedException $e) {
            return redirect()->to($this->formUrl($slug))->with('review_notice', $e->getMessage());
        }

        return redirect()->to($this->formUrl($slug))->with('review_submitted', ReviewCopy::get('thanks'));
    }

    private function formUrl(string $slug): string
    {
        return route('product', $slug).'#write-review';
    }
}
