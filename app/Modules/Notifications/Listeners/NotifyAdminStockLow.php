<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use App\Support\Dates;
use Florex\Catalog\Events\VariantStockLow;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * A variant has run down to its last few units - restock it, or take it off
 * sale before more orders arrive for it.
 *
 * Nothing else would say so: stock does not gate selling (rule 5 puts a human
 * on the confirmation queue instead), so an empty variant keeps taking orders
 * and only shows up when an admin has to reject one.
 *
 * The reference carries **the variant and the IST date**, so operations hears
 * at most once a day per variant. `variant:7` alone would be claimed by the
 * first alert forever: restock on Tuesday, sell down again on Wednesday, and
 * the idempotency key would skip the second alert as a duplicate of the first.
 */
class NotifyAdminStockLow
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(VariantStockLow $event): void
    {
        $variant = $event->variant->loadMissing('product');
        $product = (string) $variant->product?->name;

        $this->alertAdmin->handle(
            NotificationEvent::AdminStockLow,
            [
                'title' => trim($product.' - '.$variant->name, ' -'),
                'message' => sprintf(
                    '%s (%s, SKU %s) is down to %d in stock, at or below the low-stock level of %d. Restock it or take it off sale.',
                    $product,
                    (string) $variant->name,
                    (string) $variant->sku,
                    $event->stock,
                    $event->threshold,
                ),
                'stock' => (string) $event->stock,
            ],
            reference: 'variant:'.$variant->getKey().':'.Dates::today()->format('Y-m-d'),
        );
    }
}
