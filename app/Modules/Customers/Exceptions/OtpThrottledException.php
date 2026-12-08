<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * A code was sent to this address moments ago.
 *
 * The cooldown protects the address, not the server: without it the sign-in
 * form is a button anyone can press to post email at somebody else, from
 * FLOREX's own mailbox and reputation.
 *
 * The wait is carried in seconds so the form can show a countdown instead of
 * an instruction to try again at some unspecified point.
 */
class OtpThrottledException extends DomainRuleException
{
    private function __construct(string $message, public readonly int $retryAfter)
    {
        parent::__construct($message);
    }

    public static function after(int $seconds): self
    {
        $seconds = max(1, $seconds);

        return new self(
            sprintf('A code was just sent. Please wait %d second%s before asking for another.', $seconds, $seconds === 1 ? '' : 's'),
            $seconds,
        );
    }

    public function errorCode(): string
    {
        return ErrorCode::OTP_THROTTLED;
    }

    public function field(): ?string
    {
        return 'email';
    }

    /**
     * The wait is in the envelope as well as the message, so a client shows a
     * countdown instead of parsing seconds out of an English sentence.
     *
     * @return array{code: string, message: string, errors?: array<string, array<int, string>>, retry_after: int}
     */
    public function toErrorArray(): array
    {
        return parent::toErrorArray() + ['retry_after' => $this->retryAfter];
    }
}
