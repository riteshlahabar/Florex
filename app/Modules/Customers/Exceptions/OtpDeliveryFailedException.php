<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The code was issued but the email could not be handed to the mail server.
 *
 * Almost always the mail settings: a wrong SMTP host, a refused password, a
 * blocked port on a new server. The customer is told plainly that FLOREX could
 * not send it - not "check your inbox" for an email that does not exist - and
 * the transport's own error goes to the log for whoever fixes the settings.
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
        return 'email';
    }
}
