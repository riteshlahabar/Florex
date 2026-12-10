<?php

declare(strict_types=1);

namespace Florex\Customers\Enums;

/**
 * What the customer chose: log in to an account they have, or create one.
 *
 * Login asks for the code only and refuses an address with no account.
 * Sign-up needs a name; an address that already has an account is simply
 * signed in (its name is not overwritten).
 */
enum SignInMode: string
{
    case Login = 'login';
    case Signup = 'signup';
}
