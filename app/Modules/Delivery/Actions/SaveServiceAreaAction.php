<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\ServiceArea;

/**
 * Adds or edits a service area. Nothing is cached to clear: serviceability
 * reads service_areas live, so the change counts from the next check.
 */
class SaveServiceAreaAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?ServiceArea $area, array $attributes): ServiceArea
    {
        $area ??= new ServiceArea;

        $area->fill($attributes)->save();

        return $area->refresh();
    }
}
