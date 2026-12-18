<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Web;

use Florex\Catalog\Http\Requests\SubmitReviewRequest;

/**
 * The storefront review form.
 *
 * Rules and messages are inherited from the API's SubmitReviewRequest, so the
 * website and the app can never disagree about what a valid review is. The
 * only difference is where a failure goes: back to the form on the product
 * page, so the visitor lands on the field that needs fixing.
 */
class StoreReviewRequest extends SubmitReviewRequest
{
    protected function prepareForValidation(): void
    {
        $this->redirect = route('product', (string) $this->route('slug')).'#write-review';
    }
}
