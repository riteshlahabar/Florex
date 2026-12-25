<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;
use Florex\Catalog\Support\QuestionCopy;

/**
 * One report per customer for each review, question or answer.
 */
class AlreadyReportedException extends DomainRuleException
{
    public static function make(): self
    {
        return new self(QuestionCopy::get('report_already'));
    }

    public function errorCode(): string
    {
        return ErrorCode::ALREADY_REPORTED;
    }
}
