<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use Florex\Catalog\Exceptions\QuantityNotAllowedException;
use Florex\Catalog\Models\ProductVariant;

/**
 * How many of a variant may be bought: at least the minimum, then in steps. The
 * one definition for the product page, the cart, the checkout, order placement
 * and the API.
 *
 * With a minimum of 10 and a step of 5 that is 10, 15, 20 and so on.
 */
final readonly class QuantityRule
{
    /** The most a customer can ask for at once, as every cart request validates. */
    public const int MAX = 99;

    public int $min;

    public int $step;

    public function __construct(int $min, int $step)
    {
        $this->min = max(1, min(self::MAX, $min));
        $this->step = max(1, $step);
    }

    public static function of(?ProductVariant $variant): self
    {
        return new self((int) ($variant->min_quantity ?? 1), (int) ($variant->quantity_step ?? 1));
    }

    /** The largest quantity on a step, no higher than 99. */
    public function max(): int
    {
        return $this->min + intdiv(self::MAX - $this->min, $this->step) * $this->step;
    }

    public function allows(int $quantity): bool
    {
        return $quantity >= $this->min && ($quantity - $this->min) % $this->step === 0;
    }

    /** The nearest allowed quantity that is not less than asked. */
    public function roundUp(int $quantity): int
    {
        return $quantity <= $this->min
            ? $this->min
            : $this->min + (int) ceil(($quantity - $this->min) / $this->step) * $this->step;
    }

    /** How many to add to what is already in the cart to reach the next allowed quantity. */
    public function nextAfter(int $inCart): int
    {
        return $this->roundUp($inCart + 1) - $inCart;
    }

    /**
     * @throws QuantityNotAllowedException
     */
    public function assert(int $quantity, string $product, int $alreadyInCart = 0): void
    {
        if (! $this->allows($quantity)) {
            throw QuantityNotAllowedException::for($product, $this, $alreadyInCart);
        }
    }

    /** "Minimum 10, then in steps of 5." - null when any quantity will do. */
    public function describe(): ?string
    {
        return match (true) {
            $this->min > 1 && $this->step > 1 => "Minimum {$this->min}, then in steps of {$this->step}.",
            $this->min > 1 => "Minimum {$this->min}.",
            $this->step > 1 => "Sold in steps of {$this->step}: 1, ".(1 + $this->step).', '.(1 + 2 * $this->step).'...',
            default => null,
        };
    }

    /**
     * The API shape, the same on a variant, a product card and a cart line.
     *
     * @return array{min_quantity: int, quantity_step: int, max_quantity: int}
     */
    public function toApi(): array
    {
        return ['min_quantity' => $this->min, 'quantity_step' => $this->step, 'max_quantity' => $this->max()];
    }
}
