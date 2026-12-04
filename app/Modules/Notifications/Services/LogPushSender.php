<?php

declare(strict_types=1);

namespace Florex\Notifications\Services;

use Florex\Notifications\Contracts\PushSender;
use Psr\Log\LoggerInterface;

/**
 * Writes the push to the log instead of sending it.
 *
 * Bound whenever Firebase credentials are absent, so a local install and the
 * test suite run the full notification path - template, log row, idempotency -
 * without a service account on disk.
 */
class LogPushSender implements PushSender
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * @param  array<int, string>  $tokens
     * @param  array<string, string>  $data
     */
    public function send(array $tokens, string $title, string $body, array $data = []): ?string
    {
        $this->logger->info('FCM push (not sent - log driver)', [
            'devices' => count($tokens),
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        return null;
    }
}
