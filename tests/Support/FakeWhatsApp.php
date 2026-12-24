<?php

declare(strict_types=1);

namespace Tests\Support;

use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Exceptions\WhatsAppFailedException;

/**
 * Keeps what would have been sent, or refuses like a service that is down.
 */
final class FakeWhatsApp implements WhatsAppSender
{
    /** @var array<int, array{phone: string, message: string}> */
    public array $sent = [];

    public bool $isDown = false;

    public function send(string $phone, string $message): void
    {
        if ($this->isDown) {
            throw new WhatsAppFailedException('WhatsApp is not connected. Scan QR first.');
        }

        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    /**
     * @return array<int, string>
     */
    public function messagesTo(string $phone): array
    {
        return array_column(array_filter($this->sent, fn (array $sent): bool => $sent['phone'] === $phone), 'message');
    }
}
