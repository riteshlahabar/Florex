<?php

declare(strict_types=1);

namespace Florex\Notifications\Contracts;

/**
 * The transport behind the FCM channel.
 *
 * Separate from the channel so a test and a local install can run the whole
 * notification path without Firebase credentials, and so the channel's
 * behaviour is testable without stubbing an HTTP client.
 */
interface PushSender
{
    /**
     * @param  array<int, string>  $tokens
     * @param  array<string, string>  $data
     * @return string|null the provider's message id, when it returns one
     */
    public function send(array $tokens, string $title, string $body, array $data = []): ?string;
}
