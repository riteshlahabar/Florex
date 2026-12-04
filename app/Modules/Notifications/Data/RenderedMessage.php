<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

/**
 * A template with its variables merged in. `subject` doubles as the push and
 * in-app title; SMS has no subject and uses the body alone.
 */
final class RenderedMessage
{
    public function __construct(
        public readonly string $body,
        public readonly ?string $subject = null,
    ) {}
}
