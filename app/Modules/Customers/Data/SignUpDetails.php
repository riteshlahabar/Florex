<?php

declare(strict_types=1);

namespace Florex\Customers\Data;

use Florex\Customers\Enums\CustomerType;

/**
 * What a new customer tells FLOREX about themselves. Never holds the mobile
 * number: that comes only from the code that was verified.
 */
final readonly class SignUpDetails
{
    public function __construct(
        public string $name,
        public string $email,
        public CustomerType $type = CustomerType::Individual,
        public ?string $businessName = null,
        public ?string $gstin = null,
    ) {}

    /**
     * From validated form or API input. Business fields are kept only for a
     * business, so a GSTIN typed before switching to "Individual" is dropped.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $type = CustomerType::tryFrom((string) ($input['customer_type'] ?? '')) ?? CustomerType::Individual;
        $isBusiness = $type === CustomerType::Business;

        return new self(
            name: trim((string) ($input['name'] ?? '')),
            email: mb_strtolower(trim((string) ($input['email'] ?? ''))),
            type: $type,
            businessName: $isBusiness ? self::text($input['business_name'] ?? null) : null,
            gstin: $isBusiness ? self::text(mb_strtoupper((string) ($input['gstin'] ?? ''))) : null,
        );
    }

    /**
     * The users columns. Also what the web keeps in the session between the
     * sign-up form and the code screen; fromInput() reads it back.
     *
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'customer_type' => $this->type->value,
            'business_name' => $this->businessName,
            'gstin' => $this->gstin,
        ];
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
