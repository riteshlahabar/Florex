<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Offers\Actions\DeleteOfferAction;
use Florex\Offers\Actions\SaveOfferAction;
use Florex\Offers\Http\Requests\Admin\OfferRequest;
use Florex\Offers\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Offer collections. Delete is guarded: an offer a menu item, banner or
 * homepage section links to is refused (see DeleteOfferAction). Switching it
 * off, or letting its end date pass, takes it off the shop and keeps its slug.
 */
final class OfferController extends Controller
{
    public function index(): View
    {
        return view('admin.offers.collections.index');
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(OfferRequest $request, SaveOfferAction $save): RedirectResponse
    {
        $offer = $save->handle(null, $request->offerAttributes(), $request->productIds(), $request->categoryIds(), $request->file('banner_file'));

        return redirect()->route('admin.offers.collections.index')->with('status', "Offer {$offer->title} added.");
    }

    public function edit(Offer $offer): View
    {
        return $this->form($offer);
    }

    public function update(OfferRequest $request, Offer $offer, SaveOfferAction $save): RedirectResponse
    {
        $save->handle($offer, $request->offerAttributes(), $request->productIds(), $request->categoryIds(), $request->file('banner_file'), $request->boolean('remove_banner'));

        return redirect()->route('admin.offers.collections.index')->with('status', "Offer {$offer->title} updated.");
    }

    public function toggle(Offer $offer, SaveOfferAction $save): RedirectResponse
    {
        $wasActive = (bool) $offer->is_active;

        $save->handle($offer, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$offer->title} is no longer on the Offers page."
            : "{$offer->title} is back on the Offers page.");
    }

    public function destroy(Offer $offer, DeleteOfferAction $delete): RedirectResponse
    {
        $title = $offer->title;

        $delete->handle($offer);

        return redirect()->route('admin.offers.collections.index')->with('status', "Offer {$title} deleted.");
    }

    /**
     * Categories and products are chosen in the `OfferProductPicker` Livewire
     * component, which reads the offer's saved selection itself.
     */
    private function form(?Offer $offer): View
    {
        return view('admin.offers.collections.form', ['offer' => $offer]);
    }
}
