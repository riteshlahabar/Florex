<?php

declare(strict_types=1);

namespace Florex\Notifications\Contracts;

use Florex\Notifications\Exceptions\WhatsAppFailedException;

/**
 * Sends one WhatsApp text. Sign-in codes and order updates both go through
 * here, so neither knows which service is behind it.
 */
interface WhatsAppSender
{
    /**
     * @param  string  $phone  a 10-digit Indian mobile number
     *
     * @throws WhatsAppFailedException when the message was not handed over
     */
    public function send(string $phone, string $message): void;
}
