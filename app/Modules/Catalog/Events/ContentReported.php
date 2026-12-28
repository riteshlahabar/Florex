<?php

declare(strict_types=1);

namespace Florex\Catalog\Events;

use Florex\Catalog\Models\ContentReport;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A customer reported a review, a question or an answer; staff decide.
 */
class ContentReported implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly ContentReport $report) {}
}
