<?php

declare(strict_types=1);

namespace Florex\Customers\Events;

use Florex\Customers\Models\CustomerApproval;
use Florex\Customers\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class CustomerApprovalChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly User $customer,
        public readonly CustomerApproval $change,
    ) {}
}
