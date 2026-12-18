<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Illuminate\Support\Facades\DB;

/**
 * An unserviceable PIN does not block saving the address - a customer may be
 * saving one they will use later, and serviceability is enforced at order time.
 * The result is returned so the form can warn.
 */
class CreateAddressAction
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly CheckServiceabilityAction $checkServiceability,
        private readonly CompleteAddressPlaceAction $completePlace,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(int $userId, array $attributes): Address
    {
        $serviceability = $this->checkServiceability->handle((string) ($attributes['pincode'] ?? ''));
        $isDefault = (bool) ($attributes['is_default'] ?? false);

        $attributes = $this->completePlace->handle($attributes);

        return DB::transaction(function () use ($userId, $attributes, $isDefault, $serviceability): Address {
            if ($isDefault) {
                $this->addresses->clearDefaultFlag($userId);
            }

            return $this->addresses->create([
                ...$attributes,
                'user_id' => $userId,
                'area' => $attributes['area'] ?? $serviceability->areaName ?? '',
                'is_default' => $isDefault || $this->addresses->forUser($userId)->isEmpty(),
            ]);
        });
    }
}
