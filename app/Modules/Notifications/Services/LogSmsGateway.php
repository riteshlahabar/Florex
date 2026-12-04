<?php

declare(strict_types=1);

namespace Florex\Notifications\Services;

use Florex\Notifications\Contracts\SmsGateway;
use Psr\Log\LoggerInterface;

/**
 * Writes the SMS to the log instead of sending it.
 *
 * This is the **only** legal implementation until DLT/TRAI template
 * registration completes - sending transactional SMS in India without it is
 * not a configuration shortcut, it is blocked by the carriers. `SMS_DRIVER=log`
 * is therefore the default, and the whole notification path is exercisable
 * without a gateway account.
 */
class LogSmsGateway implements SmsGateway
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function send(string $phone, string $message): ?string
    {
        $this->logger->info('SMS (not sent - log driver)', [
            'phone' => $phone,
            'message' => $message,
        ]);

        return null;
    }
}
