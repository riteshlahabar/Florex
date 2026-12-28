<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Events\QuestionAsked;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Florex\Customers\Models\User;

/**
 * A signed-in customer asks a question or leaves a comment on a product. It
 * waits for staff: nothing a customer writes is public before that.
 */
class AskQuestionAction
{
    public function __construct(private readonly ProductQuestionRepository $questions) {}

    public function handle(Product $product, User $user, string $body): ProductQuestion
    {
        $question = $this->questions->create($product->id, $user->id, $body);

        event(new QuestionAsked($question));

        return $question;
    }
}
