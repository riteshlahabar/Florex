<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

/**
 * What the admin's WhatsApp card shows. `qr` is a `data:image/png` URL, set
 * only while the service is waiting to be scanned.
 */
final readonly class WhatsAppStatus
{
    public function __construct(
        public bool $configured,
        public bool $connected,
        public ?string $number = null,
        public ?string $qr = null,
        public ?string $problem = null,
    ) {}

    public static function notConfigured(): self
    {
        return new self(false, false, problem: 'Save the service address and API key below first.');
    }

    public static function unreachable(string $problem): self
    {
        return new self(true, false, problem: $problem);
    }

    /**
     * @return array{configured: bool, connected: bool, number: string|null, qr: string|null, problem: string|null}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
