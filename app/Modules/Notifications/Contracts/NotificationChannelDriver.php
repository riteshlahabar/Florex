<?php

declare(strict_types=1);

namespace Florex\Notifications\Contracts;

use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;

/**
 * One delivery channel.
 */
interface NotificationChannelDriver
{
    public function channel(): NotificationChannel;

    /**
     * Deliver the message, returning the provider's message id when it gives
     * one. A failure **throws**: the job catches it, marks that one channel
     * failed and leaves the others alone, because a bounced email must not stop
     * the SMS.
     */
    public function send(NotificationContext $context, RenderedMessage $message): ?string;
}
