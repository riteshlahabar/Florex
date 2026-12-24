<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;
use Florex\Customers\Enums\ApprovalStatus;

class IllegalApprovalChangeException extends DomainRuleException
{
    public static function from(ApprovalStatus $current): self
    {
        return new self("This customer is already \"{$current->label()}\". Please check the account again.");
    }

    public function errorCode(): string
    {
        return ErrorCode::ILLEGAL_STATUS_TRANSITION;
    }

    public function field(): string
    {
        return 'approval_status';
    }
}
