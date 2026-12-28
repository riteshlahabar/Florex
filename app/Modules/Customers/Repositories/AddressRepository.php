<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\Address;
use Illuminate\Database\Eloquent\Collection;

class AddressRepository
{
    /**
     * @return Collection<int, Address>
     */
    public function forUser(int $userId): Collection
    {
        return Address::query()
            ->where('user_id', $userId)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Always scoped to the owner - this is the IDOR guard for /{id} routes.
     */
    public function findForUser(int $addressId, int $userId): ?Address
    {
        return Address::query()
            ->whereKey($addressId)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * The customer's saved address with this PIN and Address, if there is one.
     */
    public function findMatching(int $userId, string $pincode, string $fullAddress): ?Address
    {
        return Address::query()
            ->where('user_id', $userId)
            ->where('pincode', $pincode)
            ->where('full_address', $fullAddress)
            ->latest('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Address
    {
        return Address::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Address $address, array $attributes): void
    {
        $address->update($attributes);
    }

    public function delete(Address $address): void
    {
        $address->delete();
    }

    public function clearDefaultFlag(int $userId, ?int $exceptAddressId = null): void
    {
        Address::query()
            ->where('user_id', $userId)
            ->when($exceptAddressId !== null, fn ($query) => $query->whereKeyNot($exceptAddressId))
            ->update(['is_default' => false]);
    }

    public function mostRecent(int $userId): ?Address
    {
        return Address::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->first();
    }

    public function deleteAllForUser(int $userId): void
    {
        Address::query()->where('user_id', $userId)->delete();
    }
}
