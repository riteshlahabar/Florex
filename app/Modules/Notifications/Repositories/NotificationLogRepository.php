<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Customers\Models\User;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Models\NotificationLog;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * The send audit trail, and the thing that makes a queue retry safe.
 *
 * `idempotency_key` is unique in the database, so claim() leans on the
 * constraint rather than a read-then-write: two workers picking up the same
 * retry at the same moment would both pass an exists() check and the customer
 * would get two SMS. The loser of the insert race gets null and sends nothing.
 */
class NotificationLogRepository
{
    /**
     * Reserve the right to send this event to this recipient on this channel.
     *
     * @return NotificationLog|null null when this exact send is already logged
     */
    public function claim(NotificationContext $context, NotificationChannel $channel): ?NotificationLog
    {
        try {
            return NotificationLog::query()->create([
                'event' => $context->event->value,
                'channel' => $channel->value,
                ...$context->recipient->notifiableAttributes(),
                'order_id' => $context->orderId,
                'campaign_id' => $context->campaignId,
                'status' => NotificationLogStatus::Queued->value,
                'idempotency_key' => $context->idempotencyKey($channel->value),
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    public function markSent(NotificationLog $log, ?string $providerMessageId): void
    {
        $log->update([
            'status' => NotificationLogStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'error' => null,
            'sent_at' => now(),
        ]);
    }

    /**
     * A failed channel is recorded and the others carry on: a bounced email
     * must not stop the SMS.
     */
    public function markFailed(NotificationLog $log, string $error): void
    {
        $log->update([
            'status' => NotificationLogStatus::Failed,
            'error' => $error,
        ]);
    }

    public function find(int $logId): ?NotificationLog
    {
        return NotificationLog::query()->find($logId);
    }

    /**
     * A mail server's or gateway's answer can quote the address or number. The
     * log line itself stays: it says an event was sent, not to whom or what.
     */
    public function clearErrorsForUser(int $userId): void
    {
        NotificationLog::query()
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('notifiable_id', $userId)
            ->update(['error' => null]);
    }
}
