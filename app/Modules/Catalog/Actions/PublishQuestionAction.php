<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\QuestionStatus;
use Florex\Catalog\Events\QuestionAnswered;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Illuminate\Support\Carbon;

/**
 * Staff publish a question, with or without an answer. The only way one becomes
 * public.
 */
class PublishQuestionAction
{
    public function __construct(private readonly ProductQuestionRepository $questions) {}

    public function handle(ProductQuestion $question, int $adminId): ProductQuestion
    {
        if ($question->status === QuestionStatus::Approved) {
            return $question;
        }

        $question = $this->questions->applyDecision($question, [
            'status' => QuestionStatus::Approved,
            'approved_at' => Carbon::now(),
            'approved_by' => $adminId,
        ]);

        if ($question->answer !== null) {
            event(new QuestionAnswered($question));
        }

        return $question;
    }
}
