<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;

/**
 * One of the caller's saved addresses, or null when the id is not theirs.
 *
 * Scoped by user in the repository, so another customer's address id reads
 * as "no such address" rather than leaking it (IDOR).
 */
class FindCustomerAddressAction
{
    public function __construct(private readonly AddressRepository $addresses) {}

    public function handle(int $addressId, int $userId): ?Address
    {
        return $this->addresses->findForUser($addressId, $userId);
    }
}
