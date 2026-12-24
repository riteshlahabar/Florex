<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Exceptions\WebhookSignatureInvalidException;
use Florex\Payments\Jobs\ProcessWebhookEventJob;
use Florex\Payments\Repositories\WebhookEventRepository;
use Florex\Payments\Support\RazorpaySignature;

/**
 * Checks and stores a Razorpay event and leaves the work to the queue, so
 * Razorpay gets its answer quickly. An event already processed is a no-op; one
 * that failed on the way is queued again.
 */
class ReceiveWebhookAction
{
    public function __construct(private readonly WebhookEventRepository $events) {}

    /**
     * @throws WebhookSignatureInvalidException
     */
    public function handle(string $rawBody, string $signature, string $eventId): void
    {
        if (! RazorpaySignature::isValidWebhook($rawBody, $signature)) {
            throw WebhookSignatureInvalidException::make();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = is_string($payload['event'] ?? null) ? $payload['event'] : 'unknown';

        $event = $this->events->remember(
            // The header is always sent; the body's own hash keeps a delivery
            // without it idempotent all the same.
            $eventId !== '' ? mb_substr($eventId, 0, 255) : 'sha256_'.hash('sha256', $rawBody),
            mb_substr($type, 0, 64),
            $payload,
        );

        if ($event->processed_at === null) {
            ProcessWebhookEventJob::dispatch($event->id);
        }
    }
}
