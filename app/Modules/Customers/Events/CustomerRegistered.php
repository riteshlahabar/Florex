<?php

declare(strict_types=1);

namespace Florex\Customers\Events;

use Florex\Customers\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A new account was created and waits for approval.
 */
class CustomerRegistered implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly User $customer) {}
}
