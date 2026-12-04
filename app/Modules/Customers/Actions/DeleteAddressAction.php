<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Ownership checked first. If the deleted address was the default, the most
 * recent remaining one takes over, so the customer always has a default.
 */
class DeleteAddressAction
{
    public function __construct(private readonly AddressRepository $addresses) {}

    public function handle(int $addressId, int $userId): void
    {
        $address = $this->addresses->findForUser($addressId, $userId);

        if ($address === null) {
            throw (new ModelNotFoundException)->setModel(Address::class, [$addressId]);
        }

        DB::transaction(function () use ($address, $userId): void {
            $wasDefault = $address->is_default;

            $this->addresses->delete($address);

            if (! $wasDefault) {
                return;
            }

            $replacement = $this->addresses->mostRecent($userId);

            if ($replacement instanceof Address) {
                $this->addresses->update($replacement, ['is_default' => true]);
            }
        });
    }
}
