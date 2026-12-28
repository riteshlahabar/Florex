<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ContentReportRepository;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Florex\Catalog\Repositories\ReviewRepository;

/**
 * What an account being deleted wrote about products. Reviews and questions the
 * shop never published are deleted. Published ones stay for other customers,
 * with no name: the account they point at has none any more. A report stays for
 * staff to decide on, without the customer's own words.
 */
class EraseCustomerContributionsAction
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ProductQuestionRepository $questions,
        private readonly ContentReportRepository $reports,
    ) {}

    public function handle(int $userId): void
    {
        $this->reviews->deleteUnpublishedBy($userId);
        $this->questions->deleteUnpublishedBy($userId);
        $this->reports->clearNotesBy($userId);
    }
}
