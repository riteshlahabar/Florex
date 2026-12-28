<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\QuestionStatus;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\ProductQuestionRepository;

/**
 * Staff turn a question down, or take a published one off the shop. The row and
 * its answer are kept, so it can be published again.
 */
class RejectQuestionAction
{
    public function __construct(private readonly ProductQuestionRepository $questions) {}

    public function handle(ProductQuestion $question): ProductQuestion
    {
        if ($question->status === QuestionStatus::Rejected) {
            return $question;
        }

        return $this->questions->applyDecision($question, [
            'status' => QuestionStatus::Rejected,
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }
}
