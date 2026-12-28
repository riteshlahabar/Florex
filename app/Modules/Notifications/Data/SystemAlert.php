<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

/**
 * An email to staff about the system itself. Alerts of one group within the
 * quiet time are counted, not sent. Never put an exception's message, request
 * data or anything about a customer in it.
 */
final readonly class SystemAlert
{
    /**
     * @param  bool  $limited  counts against the hourly limit: for errors, which can come in any number
     */
    public function __construct(
        public string $group,
        public string $subject,
        public string $body,
        public int $quietMinutes,
        public bool $limited = false,
    ) {}
}
