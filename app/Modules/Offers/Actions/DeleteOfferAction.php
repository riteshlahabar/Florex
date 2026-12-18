<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Images\ImageStore;
use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\Admin\OfferAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes an offer collection - only when nothing links to it.
 *
 * A menu item, banner button or homepage section pointing at `/offers/{slug}`
 * would become a dead link, so any such link blocks the delete and the admin
 * is offered switching the offer off instead. An offer's products are chosen
 * in its own `selection_config`, so there is no product link table to clear;
 * its banner image is removed once nothing else uses it.
 */
class DeleteOfferAction
{
    public function __construct(
        private readonly OfferAdminRepository $offers,
        private readonly ImageStore $images,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Offer $offer): void
    {
        $blockers = $this->offers->deletionBlockers($offer);

        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'offer' => "{$offer->title} cannot be deleted: it is linked from ".implode(' and ', $blockers)
                    .'. Switch it off instead - it leaves the Offers page and its links stay safe to fix later.',
            ]);
        }

        $banner = $offer->banner;

        $this->offers->delete($offer);

        $this->images->deleteIfUnused($banner);
    }
}
