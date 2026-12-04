<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Promotes one saved address to the default, for the "use this address" control
 * in the address book.
 *
 * Ownership is checked first - the address id arrives from the client, so this
 * is the IDOR guard the security checklist requires on every /{id} route. A
 * customer must not be able to promote, or learn the existence of, someone
 * else's address.
 *
 * Exactly one address is default afterwards: the flag is cleared across the
 * customer's other addresses inside the same transaction.
 */
class SetDefaultAddressAction
{
    public function __construct(private readonly AddressRepository $addresses) {}

    public function handle(int $addressId, int $userId): Address
    {
        $address = $this->addresses->findForUser($addressId, $userId);

        if ($address === null) {
            throw (new ModelNotFoundException)->setModel(Address::class, [$addressId]);
        }

        return DB::transaction(function () use ($address, $userId): Address {
            $this->addresses->clearDefaultFlag($userId, $address->id);
            $this->addresses->update($address, ['is_default' => true]);

            return $address->refresh();
        });
    }
}
