<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Customers\Enums\SignInMode;
use Illuminate\Contracts\Session\Session;

/**
 * The web sign-in in progress, held in the session between "enter your email"
 * and "enter your code".
 *
 * The address lives here and never in a form field: a code only proves
 * anything against the address it was sent to, and a field would let anyone
 * post somebody else's address beside a code of their own.
 */
final class PendingSignIn
{
    private const KEY = 'florex.pending_sign_in';

    public function __construct(private readonly Session $session) {}

    public function start(string $email, SignInMode $mode, ?string $name = null): void
    {
        $this->session->put(self::KEY, [
            'email' => $email,
            'mode' => $mode->value,
            'name' => $name,
            'ask_name' => false,
        ]);
    }

    public function email(): ?string
    {
        $email = $this->session->get(self::KEY.'.email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    public function mode(): SignInMode
    {
        return SignInMode::tryFrom((string) $this->session->get(self::KEY.'.mode')) ?? SignInMode::Login;
    }

    public function name(): ?string
    {
        $name = $this->session->get(self::KEY.'.name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * A login found no account: the code screen now asks for a name, and the
     * same code signs up.
     */
    public function askForName(): void
    {
        $this->session->put(self::KEY.'.ask_name', true);
    }

    public function asksForName(): bool
    {
        return (bool) $this->session->get(self::KEY.'.ask_name', false);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }
}
