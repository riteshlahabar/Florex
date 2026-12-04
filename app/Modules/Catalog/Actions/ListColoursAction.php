<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\ColourRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The colour filter list, for the shop sidebar and the API.
 *
 * A pass-through today, deliberately. The layering is only worth anything if it
 * holds for the boring cases too: the day colours need an availability filter or
 * a per-category restriction, that rule lands here and both clients get it at
 * once, rather than being written twice in two controllers.
 */
class ListColoursAction
{
    public function __construct(private readonly ColourRepository $colours) {}

    /**
     * @return Collection<int, Colour>
     */
    public function handle(): Collection
    {
        return $this->colours->active();
    }
}
