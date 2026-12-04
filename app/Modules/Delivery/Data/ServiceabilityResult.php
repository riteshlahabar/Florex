<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use App\Support\Money;

/**
 * The answer to "do you deliver to this PIN code" - plus the area name, so the
 * storefront can confirm the locality back to the customer.
 */
final readonly class ServiceabilityResult
{
    public function __construct(
        public string $pincode,
        public bool $isServiceable,
        public ?string $areaName,
        public Money $deliveryCharge,
    ) {}

    public static function serviceable(string $pincode, string $areaName, Money $deliveryCharge): self
    {
        return new self($pincode, true, $areaName, $deliveryCharge);
    }

    public static function notServiceable(string $pincode): self
    {
        return new self($pincode, false, null, Money::zero());
    }

    /**
     * @return array{pincode: string, is_serviceable: bool, area_name: string|null, delivery_charge: array{paise: int, display: string}}
     */
    public function toArray(): array
    {
        return [
            'pincode' => $this->pincode,
            'is_serviceable' => $this->isServiceable,
            'area_name' => $this->areaName,
            'delivery_charge' => $this->deliveryCharge->toArray(),
        ];
    }
}
