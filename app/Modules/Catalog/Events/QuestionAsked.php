<?php

declare(strict_types=1);

namespace Florex\Catalog\Events;

use Florex\Catalog\Models\ProductQuestion;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A customer asked a question about a product; it waits for staff.
 */
class QuestionAsked implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly ProductQuestion $question) {}
}
