<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

use Florex\Customers\Models\User;

/**
 * Where one notification is going.
 *
 * A customer recipient carries the User, so the database channel has something
 * to attach a row to and the FCM channel has device tokens to look up. An
 * operations recipient carries only an email address - FLOREX staff have no
 * customer account, no handset registered and no in-app centre.
 */
final class NotificationRecipient
{
    private function __construct(
        public readonly ?User $user,
        public readonly ?string $email,
        public readonly ?string $phone,
    ) {}

    public static function customer(User $user): self
    {
        return new self($user, $user->email, $user->phone);
    }

    public static function operator(string $email): self
    {
        return new self(null, $email, null);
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
            'notifiable_type' => $this->user === null ? null : $this->user->getMorphClass(),
            'notifiable_id' => $this->user?->getKey(),
        ];
    }

    /**
     * Stable fragment of the idempotency key. Two sends to the same person for
     * the same event and order must collide, so this must not vary per request.
     */
    public function keyFragment(): string
    {
        return $this->user === null
            ? 'operator:'.$this->email
            : 'user:'.$this->user->getKey();
    }
}
