<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * A rating outside 1-5. Form Requests validate this too; the Action checks
 * again because the rating column is an unsigned tiny integer and a 0 or a 9
 * would otherwise be stored and then skew the product average.
 */
class InvalidReviewRatingException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('Please give a rating between 1 and 5 stars.');
    }

    public function errorCode(): string
    {
        return 'INVALID_REVIEW_RATING';
    }

    public function field(): ?string
    {
        return 'rating';
    }
}
