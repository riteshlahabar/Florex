<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

use Florex\Customers\Models\User;

/**
 * Where one notification is going.
 *
 * Deliberately **primitives, not a User model**. The context travels through a
 * queue payload, and a serialized model would either bloat the payload or be
 * rehydrated hours later holding a stale email address. The id, email and phone
 * are captured at the moment the event fired, which is the state the
 * notification is about.
 *
 * A customer recipient has a user id, so the in-app centre has something to
 * attach a row to and FCM has device tokens to look up. An operations recipient
 * has an email address and nothing else - FLOREX staff have no customer
 * account, no registered handset and no in-app centre.
 */
final class NotificationRecipient
{
    private function __construct(
        public readonly ?int $userId,
        public readonly ?string $email,
        public readonly ?string $phone,
    ) {}

    public static function customer(User $user): self
    {
        // A deleted account's email is a placeholder nobody can receive.
        return new self((int) $user->getKey(), $user->isDeleted() ? null : $user->email, $user->phone);
    }

    public static function operator(string $email): self
    {
        return new self(null, $email, null);
    }

    public function isCustomer(): bool
    {
        return $this->userId !== null;
    }

    /**
     * The `notifiable_type` / `notifiable_id` pair for the log and the in-app
     * centre. An operations alert has no notifiable, which is why both columns
     * are nullable.
     *
     * @return array{notifiable_type: string|null, notifiable_id: int|null}
     */
    public function notifiableAttributes(): array
    {
        return [
            'notifiable_type' => $this->userId === null ? null : (new User)->getMorphClass(),
            'notifiable_id' => $this->userId,
        ];
    }

    /**
     * Stable fragment of the idempotency key. Two sends to the same person for
     * the same event and order must collide, so this must not vary per request.
     */
    public function keyFragment(): string
    {
        return $this->userId === null
            ? 'operator:'.$this->email
            : 'user:'.$this->userId;
    }
}
