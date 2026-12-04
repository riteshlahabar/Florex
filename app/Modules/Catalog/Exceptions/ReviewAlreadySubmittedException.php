<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * One review per customer per product - enforced by a unique index on
 * (product_id, user_id) as well as here, so a double submit cannot slip through
 * between the check and the insert.
 */
class ReviewAlreadySubmittedException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('You have already reviewed this product.');
    }

    public function errorCode(): string
    {
        return 'REVIEW_ALREADY_SUBMITTED';
    }
}
