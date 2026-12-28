<?php

declare(strict_types=1);

namespace Florex\Catalog\View\Components;

use Florex\Catalog\Actions\ListApprovedQuestionsAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Support\PublicAuthor;
use Florex\Catalog\Support\QuestionCopy;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-product.questions :product="$product" />` - the published questions of a
 * product and the form to ask one, open to any signed-in customer.
 */
class ProductQuestions extends Component
{
    private const string PAGE_NAME = 'questions_page';

    private const int PER_PAGE = 5;

    /** @var LengthAwarePaginator<int, ProductQuestion> */
    public LengthAwarePaginator $questions;

    public bool $signedIn;

    public function __construct(ListApprovedQuestionsAction $list, AuthFactory $auth, public Product $product)
    {
        $this->questions = $list->handle($product, self::PER_PAGE, self::PAGE_NAME)
            ->withQueryString()
            ->fragment('questions');
        $this->signedIn = $auth->guard('web')->check();
    }

    public function copy(string $key): string
    {
        return QuestionCopy::get($key);
    }

    public function author(ProductQuestion $question): string
    {
        return PublicAuthor::name($question->user);
    }

    public function render(): View
    {
        return view('components.product.questions');
    }
}
