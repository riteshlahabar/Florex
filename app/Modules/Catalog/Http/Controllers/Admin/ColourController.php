<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\DeleteColourAction;
use Florex\Catalog\Actions\SaveColourAction;
use Florex\Catalog\Http\Requests\Admin\ColourRequest;
use Florex\Catalog\Imports\ColourImporter;
use Florex\Catalog\Models\Colour;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Flower colours - the swatches behind the shop's "Flower Colour" filter.
 *
 * Reading is the Livewire table's job (search, sort, page, export); this
 * controller only writes. The split is deliberate: validation with per-field
 * messages belongs in a Form Request, and a plain form post is what makes the
 * write reachable and testable the same way every other admin write is.
 *
 * Permanent delete only for a colour no product uses (DeleteColourAction);
 * otherwise making it inactive takes it off the filter and keeps the tags.
 */
final class ColourController extends Controller
{
    public function index(ColourImporter $importer): View
    {
        return view('admin.catalog.colours', ['importHeadings' => $importer->headings()]);
    }

    public function store(ColourRequest $request, SaveColourAction $save): RedirectResponse
    {
        $colour = $save->handle(null, $request->colourAttributes());

        return back()->with('status', "Colour {$colour->name} added.");
    }

    public function edit(Colour $colour): View
    {
        return view('admin.catalog.colour-edit', ['colour' => $colour]);
    }

    public function update(ColourRequest $request, Colour $colour, SaveColourAction $save): RedirectResponse
    {
        $save->handle($colour, $request->colourAttributes());

        return redirect()->route('admin.catalog.colours.index')->with('status', "Colour {$colour->name} updated.");
    }

    public function destroy(Colour $colour, DeleteColourAction $delete): RedirectResponse
    {
        $name = $colour->name;

        $delete->handle($colour);

        return redirect()->route('admin.catalog.colours.index')->with('status', "Colour {$name} deleted.");
    }

    /**
     * One click from the list, so it must not need every other field - the
     * same reason PincodeController::toggle is separate from update().
     */
    public function toggle(Colour $colour, SaveColourAction $save): RedirectResponse
    {
        // Captured before the save: the Action refreshes the model, so reading
        // the flag afterwards reports the opposite of what happened.
        $wasActive = (bool) $colour->is_active;

        $save->handle($colour, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$colour->name} is no longer offered in the colour filter."
            : "{$colour->name} is back in the colour filter.");
    }
}
