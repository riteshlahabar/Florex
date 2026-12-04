<?php

declare(strict_types=1);

namespace Florex\Content\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * The topic list is admin-editable content (the `contact.topics` setting), not a
 * hardcoded set, so it is validated against that setting rather than an enum.
 */
class InvalidContactTopicException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('Please choose what your message is about.');
    }

    public function errorCode(): string
    {
        return 'INVALID_CONTACT_TOPIC';
    }

    public function field(): ?string
    {
        return 'topic';
    }
}
