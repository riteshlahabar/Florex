<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Enums\ReportTarget;

/**
 * One public review, question or answer, as a report sees it. `$contentId` is
 * the review's id, or the question's for a question and for its answer.
 */
final readonly class ReportableContent
{
    public function __construct(
        public ReportTarget $target,
        public int $contentId,
        public ?string $text,
    ) {}
}
