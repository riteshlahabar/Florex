<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use Florex\Payments\Models\WebhookEvent;
use Illuminate\Support\Carbon;

class WebhookEventRepository
{
    /**
     * The stored event, written the first time its id is seen. A replay gets
     * the same row back, processed or not.
     *
     * @param  array<string, mixed>  $payload
     */
    public function remember(string $eventId, string $type, array $payload): WebhookEvent
    {
        return WebhookEvent::query()->createOrFirst(
            ['event_id' => $eventId],
            ['event_type' => $type, 'payload' => $payload],
        );
    }

    public function findUnprocessed(int $id): ?WebhookEvent
    {
        return WebhookEvent::query()->whereKey($id)->whereNull('processed_at')->first();
    }

    public function markProcessed(WebhookEvent $event): void
    {
        $event->update(['processed_at' => Carbon::now()]);
    }
}
