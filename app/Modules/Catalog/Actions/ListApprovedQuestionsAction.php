<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A product's published questions with their answers, newest first.
 *
 * The page name is the caller's: the product page already uses `page` for its
 * reviews.
 */
class ListApprovedQuestionsAction
{
    public function __construct(private readonly ProductQuestionRepository $questions) {}

    /**
     * @return LengthAwarePaginator<int, ProductQuestion>
     */
    public function handle(Product $product, int $perPage = 10, string $pageName = 'page'): LengthAwarePaginator
    {
        return $this->questions->approvedFor($product, $perPage, $pageName);
    }
}
