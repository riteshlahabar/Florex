<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\QuestionStatus;
use Florex\Catalog\Events\QuestionAnswered;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Staff write, change or remove FLOREX's answer, and may publish the question in
 * the same step. The answer of a published question is public straight away.
 */
class AnswerQuestionAction
{
    public function __construct(
        private readonly ProductQuestionRepository $questions,
        private readonly PublishQuestionAction $publish,
    ) {}

    public function handle(ProductQuestion $question, int $adminId, ?string $answer, bool $publish = false): ProductQuestion
    {
        return DB::transaction(function () use ($question, $adminId, $answer, $publish): ProductQuestion {
            if ($question->answer !== $answer) {
                $firstAnswer = $question->answer === null;

                $this->questions->applyDecision($question, [
                    'answer' => $answer,
                    'answered_by' => $answer === null ? null : $adminId,
                    'answered_at' => $answer === null ? null : Carbon::now(),
                ]);

                // Not published yet: PublishQuestionAction says it then.
                if ($firstAnswer && $question->status === QuestionStatus::Approved) {
                    event(new QuestionAnswered($question));
                }
            }

            return $publish ? $this->publish->handle($question, $adminId) : $question;
        });
    }
}
