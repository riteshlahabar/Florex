<?php

declare(strict_types=1);

namespace Florex\Notifications\Contracts;

use Florex\Notifications\Data\WhatsAppStatus;
use Florex\Notifications\Exceptions\WhatsAppFailedException;

/**
 * The link between FLOREX and the WhatsApp number it sends from: whether it is
 * connected, the QR code that connects it, and disconnecting it.
 */
interface WhatsAppLink
{
    /**
     * Never throws: a service that is down is a status, not an error.
     */
    public function status(): WhatsAppStatus;

    /**
     * @throws WhatsAppFailedException
     */
    public function disconnect(): void;
}
