<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\AskQuestionAction;
use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Http\Requests\Web\StoreQuestionRequest;
use Florex\Catalog\Support\QuestionCopy;
use Florex\Customers\Models\User;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The storefront question form. AskQuestionAction is the one the app calls too.
 */
class QuestionController
{
    /**
     * GET /product/{slug}/question - the "Sign in to ask" link. Behind `auth`,
     * so signing in comes back here and lands on the form.
     */
    public function create(string $slug): RedirectResponse
    {
        return redirect()->to($this->formUrl($slug));
    }

    /**
     * POST /product/{slug}/questions
     */
    public function store(
        StoreQuestionRequest $request,
        string $slug,
        FindProductAction $findProduct,
        AskQuestionAction $ask,
    ): RedirectResponse {
        $product = $findProduct->handle($slug) ?? throw new NotFoundHttpException;

        /** @var User $user */
        $user = $request->user();

        $ask->handle($product, $user, $request->question());

        return redirect()->to($this->formUrl($slug))->with('question_submitted', QuestionCopy::get('thanks'));
    }

    private function formUrl(string $slug): string
    {
        return route('product', $slug).'#ask-question';
    }
}
