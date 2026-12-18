<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Cash on delivery is switched off in the admin settings.
 */
class CodUnavailableException extends DomainRuleException
{
    public static function make(bool $onlineAvailable): self
    {
        return new self($onlineAvailable
            ? 'Cash on delivery is not available right now. Please pay online.'
            : 'No payment method is open at the moment. Please contact FLOREX.');
    }

    public function errorCode(): string
    {
        return 'COD_UNAVAILABLE';
    }

    public function field(): ?string
    {
        return 'payment_method';
    }
}
