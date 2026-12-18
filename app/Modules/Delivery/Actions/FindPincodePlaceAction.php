<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Repositories\IndiaPincodeRepository;

/**
 * Where a PIN code is, from the India Post directory, to fill in an address.
 * It says nothing about whether FLOREX delivers there.
 */
class FindPincodePlaceAction
{
    public function __construct(private readonly IndiaPincodeRepository $directory) {}

    /**
     * @return array{district: string|null, state: string|null}
     */
    public function handle(string $pincode): array
    {
        $place = $this->directory->find(trim($pincode));

        return ['district' => $place?->district, 'state' => $place?->state];
    }
}
