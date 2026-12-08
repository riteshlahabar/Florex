<?php

declare(strict_types=1);

namespace Florex\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One emailed sign-in code.
 *
 * `code_hash` holds a hash, never the digits - see the migration. The model
 * deliberately offers no accessor that could put the code back into a view, a
 * log line or an API response.
 *
 * @property string $email
 * @property string $code_hash
 * @property Carbon $expires_at
 * @property int $attempts
 * @property Carbon|null $consumed_at
 * @property string|null $ip
 * @property Carbon|null $created_at
 */
#[Fillable(['email', 'code_hash', 'expires_at', 'ip'])]
class EmailOtp extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasAttemptsLeft(int $max): bool
    {
        return $this->attempts < $max;
    }

    /**
     * Seconds until another code may be sent to this address, given the
     * configured cooldown. Zero once the wait is over.
     *
     * Rounded up: with 0.4 seconds left this must not answer "0", or the form
     * offers a resend the Action is about to refuse.
     */
    public function cooldownRemaining(int $seconds): int
    {
        $readyAt = ($this->created_at ?? Carbon::now())->copy()->addSeconds($seconds);

        return max(0, (int) ceil(Carbon::now()->diffInSeconds($readyAt, absolute: false)));
    }
}
