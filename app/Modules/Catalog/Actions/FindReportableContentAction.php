<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\ReportableContent;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductQuestionRepository;
use Florex\Catalog\Repositories\ReviewRepository;

/**
 * The review, question or answer a customer wants to report, or null.
 *
 * Null for anything that is not public on this product and for the customer's
 * own words, so an id in a URL never tells whether a hidden row exists.
 */
class FindReportableContentAction
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ProductQuestionRepository $questions,
    ) {}

    public function handle(Product $product, ReportTarget $target, int $contentId, int $userId): ?ReportableContent
    {
        if ($target === ReportTarget::Review) {
            $review = $this->reviews->findApproved($product->id, $contentId);

            return $review === null || $review->user_id === $userId
                ? null
                : new ReportableContent($target, $review->id, $review->body);
        }

        $question = $this->questions->findApproved($product->id, $contentId);

        if ($question === null) {
            return null;
        }

        if ($target === ReportTarget::Answer) {
            return $question->answer === null ? null : new ReportableContent($target, $question->id, $question->answer);
        }

        return $question->user_id === $userId ? null : new ReportableContent($target, $question->id, $question->body);
    }
}
