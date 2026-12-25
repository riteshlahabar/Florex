<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ProductQuestionRepository;

/**
 * How many questions wait for staff; read by the sidebar badge.
 */
class CountPendingQuestionsAction
{
    public function __construct(private readonly ProductQuestionRepository $questions) {}

    public function handle(): int
    {
        return $this->questions->pendingCount();
    }
}
