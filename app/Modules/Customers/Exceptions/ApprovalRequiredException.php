<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;
use Florex\Customers\Enums\ApprovalStatus;

/**
 * Prices, the cart and ordering are for customers FLOREX has approved.
 */
class ApprovalRequiredException extends DomainRuleException
{
    public static function make(?ApprovalStatus $status): self
    {
        return new self($status === null || $status === ApprovalStatus::Approved
            ? 'Please sign in with an approved FLOREX account to see prices and order.'
            : $status->customerMessage());
    }

    public function errorCode(): string
    {
        return ErrorCode::APPROVAL_REQUIRED;
    }
}
