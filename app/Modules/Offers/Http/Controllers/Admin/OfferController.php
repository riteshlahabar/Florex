<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Content\Repositories\MediaRepository;
use Florex\Offers\Actions\SaveOfferAction;
use Florex\Offers\Http\Requests\Admin\OfferRequest;
use Florex\Offers\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Offer collections. No delete - switching an offer off, or letting its
 * end date pass, takes it off the shop and keeps its slug for next season.
 */
final class OfferController extends Controller
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly MediaRepository $media,
        private readonly ProductAdminRepository $products,
    ) {}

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
        $offer = $save->handle(null, $request->offerAttributes(), $request->productIds(), $request->categoryIds());

        return redirect()->route('admin.offers.collections.index')->with('status', "Offer {$offer->title} added.");
    }

    public function edit(Offer $offer): View
    {
        return $this->form($offer);
    }

    public function update(OfferRequest $request, Offer $offer, SaveOfferAction $save): RedirectResponse
    {
        $save->handle($offer, $request->offerAttributes(), $request->productIds(), $request->categoryIds());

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

    private function form(?Offer $offer): View
    {
        $config = $offer?->selection_config ?? [];

        return view('admin.offers.collections.form', [
            'offer' => $offer,
            'categories' => $this->categories->selectableParents(),
            'libraryImages' => $this->media->pickerOptions(),
            'skus' => implode(', ', $this->products->skusFor(array_map('intval', $config['product_ids'] ?? []))),
            'selectedCategories' => CategorySelection::fromConfig($config),
        ]);
    }
}
