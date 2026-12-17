<?php

declare(strict_types=1);

namespace Florex\Orders\Data;

use App\Support\Money;

/**
 * One cart line re-priced from the live variant, with the product details
 * captured for the order snapshot.
 */
final readonly class PricedLine
{
    public function __construct(
        public int $variantId,
        public string $productName,
        public string $variantName,
        public string $sku,
        public int $quantity,
        public Money $unitPrice,
        public int $taxRateBp = 0,
        public int $taxPaise = 0,
    ) {}

    /**
     * The same line with its tax worked out (PriceOrderAction).
     */
    public function withTax(int $taxPaise): self
    {
        return new self(
            $this->variantId, $this->productName, $this->variantName, $this->sku,
            $this->quantity, $this->unitPrice, $this->taxRateBp, $taxPaise,
        );
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->times($this->quantity);
    }

    /**
     * @return array<string, mixed>
     */
    public function toOrderItemAttributes(): array
    {
        return [
            'product_variant_id' => $this->variantId,
            'product_name' => $this->productName,
            'variant_name' => $this->variantName,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'unit_price_paise' => $this->unitPrice->paise,
            'line_total_paise' => $this->lineTotal()->paise,
            // The rate and amount actually charged, kept with the order.
            'tax_rate_bp' => $this->taxRateBp,
            'tax_paise' => $this->taxPaise,
        ];
    }
}
