<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Events\VariantStockLow;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Repositories\SettingsRepository;

/**
 * Decides whether a stock change is worth telling operations about.
 *
 * One class, one reason to change: the two places that move stock - an admin
 * editing a variant and an order being confirmed - both ask this, so the
 * threshold is read and the crossing judged the same way for both. The slot
 * near-capacity alert learned the same lesson in `ReserveSlotAction`.
 *
 * **Only a downward crossing fires.** `before > threshold && after <= threshold`
 * means the change that takes a variant into low stock alerts, and the next
 * sale from an already-low variant does not - otherwise every order for a
 * popular flower would mail operations again. The cost is that a variant
 * *created* already low says nothing (its `before` is 0, so there is no
 * crossing), which is correct: the admin typed that number a second ago.
 */
class FlagLowStockAction
{
    public const THRESHOLD_SETTING = 'catalog.low_stock_threshold';

    public const int DEFAULT_THRESHOLD = 5;

    public function __construct(private readonly SettingsRepository $settings) {}

    public function handle(ProductVariant $variant, int $before, int $after): void
    {
        $threshold = max(0, $this->settings->integer(self::THRESHOLD_SETTING, self::DEFAULT_THRESHOLD));

        if ($before > $threshold && $after <= $threshold) {
            event(new VariantStockLow($variant, $after, $threshold));
        }
    }
}
