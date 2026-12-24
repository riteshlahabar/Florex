<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The code was issued but WhatsApp did not take the message.
 *
 * Almost always the number is not connected (Settings > WhatsApp) or its
 * service is down. The customer is told plainly that FLOREX could not send it,
 * and the service's own error goes to the log for whoever fixes the settings.
 */
class OtpDeliveryFailedException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('We could not send your code just now. Please try again in a moment.');
    }

    public function errorCode(): string
    {
        return ErrorCode::OTP_SEND_FAILED;
    }

    public function field(): ?string
    {
        return 'phone';
    }
}
