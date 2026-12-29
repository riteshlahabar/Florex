<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Enums\SignInMode;
use Illuminate\Contracts\Session\Session;

/**
 * The web sign-in in progress, held in the session between "enter your mobile
 * number" and "enter your code".
 *
 * The number lives here and never in a form field: a code only proves anything
 * against the number it was sent to, and a field would let anyone post somebody
 * else's number beside a code of their own.
 */
final class PendingSignIn
{
    private const KEY = 'florex.pending_sign_in';

    public function __construct(private readonly Session $session) {}

    public function start(string $phone, SignInMode $mode, ?SignUpDetails $details = null, bool $wantsOffers = false): void
    {
        $this->session->put(self::KEY, [
            'phone' => $phone,
            'mode' => $mode->value,
            'details' => $details?->toArray(),
            'wants_offers' => $wantsOffers,
            'ask_details' => false,
        ]);
    }

    public function phone(): ?string
    {
        $phone = $this->session->get(self::KEY.'.phone');

        return is_string($phone) && $phone !== '' ? $phone : null;
    }

    public function mode(): SignInMode
    {
        return SignInMode::tryFrom((string) $this->session->get(self::KEY.'.mode')) ?? SignInMode::Login;
    }

    public function details(): ?SignUpDetails
    {
        $details = $this->session->get(self::KEY.'.details');

        return is_array($details) ? SignUpDetails::fromInput($details) : null;
    }

    /**
     * The offers box was ticked on the sign-up form. Saved once the code is
     * right: until then nobody knows whose number it is.
     */
    public function wantsOffers(): bool
    {
        return (bool) $this->session->get(self::KEY.'.wants_offers', false);
    }

    /**
     * A login found no account, or the email given is already taken: the code
     * screen now shows the sign-up fields, and the same code signs up.
     */
    public function askForDetails(): void
    {
        $this->session->put(self::KEY.'.ask_details', true);
    }

    public function asksForDetails(): bool
    {
        return (bool) $this->session->get(self::KEY.'.ask_details', false);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }
}
