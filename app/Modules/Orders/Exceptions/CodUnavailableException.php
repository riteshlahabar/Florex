<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Cash on delivery is switched off in the admin settings.
 */
class CodUnavailableException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('Cash on delivery is not available right now. Please pay online.');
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
