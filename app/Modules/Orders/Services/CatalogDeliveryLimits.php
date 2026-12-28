<?php

declare(strict_types=1);

namespace Florex\Orders\Services;

use Florex\Cart\Repositories\CartRepository;
use Florex\Catalog\Actions\GetDeliveryLimitsAction;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Delivery\Contracts\ResolvesDeliveryLimits;
use Florex\Delivery\Data\DeliveryLimits;

final class CatalogDeliveryLimits implements ResolvesDeliveryLimits
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CartRepository $carts,
        private readonly GetDeliveryLimitsAction $limits,
    ) {}

    public function forProduct(string $slug): ?DeliveryLimits
    {
        $product = $this->products->findBySlug($slug);

        return $product === null ? null : $this->limits->forProducts([$product]);
    }

    public function forCartOf(int $userId): DeliveryLimits
    {
        $cart = $this->carts->findForUser($userId);

        return $cart === null ? DeliveryLimits::none() : $this->limits->forVariants($cart->items->pluck('product_variant_id')->all());
    }
}
