<?php

declare(strict_types=1);

namespace Florex\Catalog\Events;

use Florex\Catalog\Models\ProductQuestion;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * FLOREX's answer to a customer's question became public.
 */
class QuestionAnswered implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly ProductQuestion $question) {}
}
