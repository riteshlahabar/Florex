<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Content\Models\NotificationTemplate;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only access to Content's `notification_templates`.
 *
 * The table belongs to Content, because the admin edits this copy in the same
 * place as every other customer-facing string. This module only reads it; the
 * write side is the admin screen.
 *
 * **An active template row is what enables a channel.** Turning a channel off
 * for an event means deactivating its row, which is why the channel matrix in
 * the docs is a seeded default rather than a constant in code.
 */
class NotificationTemplateRepository
{
    public const CACHE_KEY = 'notifications.templates.active';

    /**
     * The channels an event can actually reach, in the order the enum declares.
     *
     * @return array<int, NotificationChannel>
     */
    public function activeChannelsFor(NotificationEvent $event): array
    {
        $active = $this->activeRows();

        return array_values(array_filter(
            $event->defaultChannels(),
            fn (NotificationChannel $channel): bool => isset($active[$event->value.'|'.$channel->value]),
        ));
    }

    public function find(NotificationEvent $event, NotificationChannel $channel): ?NotificationTemplate
    {
        return $this->activeRows()[$event->value.'|'.$channel->value] ?? null;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Keyed `event|channel`.
     *
     * Rendering an order confirmation must not cost a query per channel. The
     * cache holds attribute rows, never models - see
     * docs/01-architecture/caching.md for why that distinction is load-bearing.
     *
     * @return array<string, NotificationTemplate>
     */
    private function activeRows(): array
    {
        $templates = ModelCache::rememberMany(
            self::CACHE_KEY,
            NotificationTemplate::class,
            fn () => NotificationTemplate::query()->where('is_active', true)->orderBy('id')->get(),
        );

        $keyed = [];

        foreach ($templates as $template) {
            $keyed[$template->event.'|'.$template->channel->value] = $template;
        }

        return $keyed;
    }
}
