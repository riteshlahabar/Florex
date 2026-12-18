<?php

declare(strict_types=1);

namespace Florex\Orders\Data;

use Carbon\CarbonImmutable;
use Florex\Orders\Enums\PaymentMethod;

/**
 * Everything placement needs, already resolved from the request. The address is
 * passed as values rather than an id so the Action can snapshot it without
 * reaching back into Customers at write time.
 */
final readonly class PlaceOrderData
{
    public function __construct(
        public int $userId,
        public int $cartId,
        public CarbonImmutable $deliveryDate,
        public int $deliverySlotId,
        public string $recipientName,
        public string $recipientPhone,
        public string $pincode,
        public string $area,
        public ?string $landmark,
        public string $fullAddress,
        public ?string $specialInstructions = null,
        public ?string $couponCode = null,
        /**
         * The total the customer last saw on the quote, in paise. Placement
         * refuses to charge a different amount. Null skips the check, which is
         * only for callers that have no quote to compare against.
         */
        public ?int $expectedTotalPaise = null,
        public PaymentMethod $paymentMethod = PaymentMethod::Razorpay,
        public ?string $houseNumber = null,
        public ?string $street = null,
        public ?string $city = null,
        public ?string $district = null,
        public ?string $state = null,
    ) {}
}
