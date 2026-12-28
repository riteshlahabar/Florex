<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Web;

use Florex\Catalog\Http\Requests\AskQuestionRequest;

/**
 * The storefront question form: the app's rules, and a failure goes back to the
 * form on the product page.
 */
class StoreQuestionRequest extends AskQuestionRequest
{
    protected function prepareForValidation(): void
    {
        $this->redirect = route('product', (string) $this->route('slug')).'#ask-question';
    }
}
