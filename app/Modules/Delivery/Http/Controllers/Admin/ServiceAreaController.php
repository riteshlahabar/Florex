<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\SaveServiceAreaAction;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Http\Requests\Admin\ServiceAreaRequest;
use Florex\Delivery\Models\ServiceArea;
use Florex\Delivery\Repositories\IndiaPincodeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cities, states or all of India that FLOREX delivers to, beside the single
 * PIN codes on the PIN screen. Rule 2: an area switched on here makes every
 * PIN inside it serviceable at checkout.
 */
final class ServiceAreaController extends Controller
{
    public function index(IndiaPincodeRepository $directory): View
    {
        return view('admin.delivery.areas', [
            'types' => ServiceAreaType::cases(),
            'states' => $directory->states(),
            'districtsByState' => $directory->districtsByState(),
        ]);
    }

    public function store(ServiceAreaRequest $request, SaveServiceAreaAction $save): RedirectResponse
    {
        $area = $save->handle(null, $request->areaAttributes());

        return back()->with('status', "FLOREX now delivers to {$area->displayName()}.");
    }

    public function update(ServiceAreaRequest $request, ServiceArea $area, SaveServiceAreaAction $save): RedirectResponse
    {
        $save->handle($area, $request->areaAttributes());

        return back()->with('status', "Delivery charge for {$area->displayName()} updated.");
    }

    public function toggle(ServiceArea $area, SaveServiceAreaAction $save): RedirectResponse
    {
        // Read before the save, which refreshes the model.
        $wasActive = $area->is_active;

        $save->handle($area, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "FLOREX no longer delivers to {$area->displayName()}."
            : "FLOREX now delivers to {$area->displayName()}.");
    }
}
