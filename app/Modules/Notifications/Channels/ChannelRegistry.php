<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Enums\NotificationChannel;
use RuntimeException;

/**
 * Resolves a channel enum to its driver.
 *
 * Drivers are registered by the module's ServiceProvider and looked up here, so
 * adding WhatsApp later is one enum case, one driver and one registration -
 * nothing in the send path, the job or any listener changes.
 */
class ChannelRegistry
{
    /** @var array<string, NotificationChannelDriver> */
    private array $drivers = [];

    /**
     * @param  iterable<NotificationChannelDriver>  $drivers
     */
    public function __construct(iterable $drivers = [])
    {
        foreach ($drivers as $driver) {
            $this->register($driver);
        }
    }

    public function register(NotificationChannelDriver $driver): void
    {
        $this->drivers[$driver->channel()->value] = $driver;
    }

    public function driver(NotificationChannel $channel): NotificationChannelDriver
    {
        return $this->drivers[$channel->value]
            ?? throw new RuntimeException("No driver is registered for the [{$channel->value}] channel.");
    }
}
