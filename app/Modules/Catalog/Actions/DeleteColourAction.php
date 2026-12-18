<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\ColourRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a colour - only when no product uses it.
 *
 * The product tags cascade in the database, so deleting a colour in use would
 * silently strip it from those products.
 */
class DeleteColourAction
{
    public function __construct(private readonly ColourRepository $colours) {}

    /**
     * @throws ValidationException
     */
    public function handle(Colour $colour): void
    {
        $products = $this->colours->productCount($colour);

        if ($products > 0) {
            throw ValidationException::withMessages([
                'colour' => "{$colour->name} cannot be deleted: {$products} ".($products === 1 ? 'product uses' : 'products use')
                    .' it. Make it inactive instead.',
            ]);
        }

        $colour->delete();
        $this->colours->forget();
    }
}
