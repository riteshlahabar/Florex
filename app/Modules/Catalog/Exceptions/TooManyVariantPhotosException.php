<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * A variant would end up with more photos than it may have, by whatever path
 * the photos arrived. The form checks first; this is the rule itself.
 */
class TooManyVariantPhotosException extends DomainRuleException
{
    public static function limit(int $max): self
    {
        return new self("A variant can have at most {$max} photos.");
    }

    public function errorCode(): string
    {
        return 'TOO_MANY_VARIANT_PHOTOS';
    }

    public function field(): ?string
    {
        return 'variant_photos';
    }
}
