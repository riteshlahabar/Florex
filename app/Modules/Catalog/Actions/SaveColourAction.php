<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\ColourRepository;

/**
 * Adds or edits a flower colour.
 *
 * An Action rather than a write in the controller for the same reason
 * SavePincodeAction is: `ColourRepository::active()` is cached forever, so a
 * colour added in admin would be missing from the shop's colour filter until
 * something else happened to clear the key. Unlike a PIN code there is no
 * authoritative live read to fall back on - the filter *is* the cached list -
 * so forgetting this would mean an admin editing a colour and seeing no change
 * at all on the storefront.
 */
class SaveColourAction
{
    public function __construct(private readonly ColourRepository $colours) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Colour $colour, array $attributes): Colour
    {
        $colour ??= new Colour;

        $colour->fill($attributes)->save();

        $this->colours->forget();

        return $colour->refresh();
    }
}
