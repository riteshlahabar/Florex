<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The customer's saved addresses, default first.
 *
 * Scoped to the caller in the repository - an address book is not a resource
 * anyone may list for anyone else.
 */
class ListAddressesAction
{
    public function __construct(private readonly AddressRepository $addresses) {}

    /**
     * @return Collection<int, Address>
     */
    public function handle(int $userId): Collection
    {
        return $this->addresses->forUser($userId);
    }
}
