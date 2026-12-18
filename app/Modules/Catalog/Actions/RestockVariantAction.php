<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Puts stock back when a confirmed order is cancelled before work on it
 * started - the flowers were deducted but never used.
 */
class RestockVariantAction
{
    public function __construct(private readonly ProductVariantRepository $variants) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     */
    public function handle(array $quantities): void
    {
        $variants = $this->variants->lockForUpdate(array_keys($quantities));

        foreach ($variants as $variant) {
            $variant->stock = (int) $variant->stock + max(0, (int) ($quantities[$variant->getKey()] ?? 0));
            $variant->save();
        }
    }
}
