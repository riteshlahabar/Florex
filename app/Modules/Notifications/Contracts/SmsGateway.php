<?php

declare(strict_types=1);

namespace Florex\Notifications\Contracts;

/**
 * The transport behind the SMS channel.
 *
 * Separate from the channel so the DLT/TRAI-registered gateway can be dropped
 * in without touching notification logic. Until that registration completes,
 * `LogSmsGateway` is the only legal implementation - see docs/06-integrations/sms.md.
 */
interface SmsGateway
{
    /**
     * @return string|null the provider's message id, when it returns one
     */
    public function send(string $phone, string $message): ?string;
}
