<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * The address must belong to the authenticated customer. That ownership check is
 * the IDOR guard the security checklist requires on every /{id} route.
 */
class UpdateAddressAction
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly CompleteAddressPlaceAction $completePlace,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(int $addressId, int $userId, array $attributes): Address
    {
        $address = $this->addresses->findForUser($addressId, $userId);

        if ($address === null) {
            throw (new ModelNotFoundException)->setModel(Address::class, [$addressId]);
        }

        $attributes = $this->completePlace->handle($attributes, $address);

        return DB::transaction(function () use ($address, $userId, $attributes): Address {
            if ((bool) ($attributes['is_default'] ?? false)) {
                $this->addresses->clearDefaultFlag($userId, $address->id);
            }

            $this->addresses->update($address, $attributes);

            return $address->refresh();
        });
    }
}
