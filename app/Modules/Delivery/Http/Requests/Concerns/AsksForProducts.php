<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Concerns;

use Florex\Delivery\Contracts\ResolvesDeliveryLimits;
use Florex\Delivery\Data\DeliveryLimits;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Which products a date or slot question is about: `?product=slug`, else the
 * signed-in caller's own cart, else none - the shop's rules alone, as before
 * products had rules.
 */
trait AsksForProducts
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function productRules(): array
    {
        return ['product' => ['nullable', 'string', 'max:255']];
    }

    public function limits(ResolvesDeliveryLimits $products): DeliveryLimits
    {
        $slug = (string) $this->validated('product');

        if ($slug !== '') {
            return $products->forProduct($slug) ?? throw new NotFoundHttpException;
        }

        // A public route: the guard is named, or a bearer token reads as nobody.
        $user = $this->user('sanctum');

        return $user === null ? DeliveryLimits::none() : $products->forCartOf((int) $user->id);
    }
}
