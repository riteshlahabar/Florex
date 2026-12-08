<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Catalog\Actions\DeductVariantStockAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderConfirmed;
use Florex\Orders\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rule 5. An admin accepts the order: awaiting_confirmation to confirmed.
 *
 * Only now may customer-facing copy call the order confirmed.
 */
class ConfirmOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly DeductVariantStockAction $deductStock,
    ) {}

    public function handle(Order $order, int $adminId, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $adminId, $note): Order {
            $order = $this->transition->handle(
                $order,
                OrderStatus::Confirmed,
                $note ?? 'Stock and delivery date confirmed by FLOREX.',
                $adminId,
                ['confirmed_at' => Carbon::now(), 'confirmed_by' => $adminId],
                // Tagged as staff: `changed_by` would otherwise read back as
                // the customer who happens to share this id.
                OrderActorType::Admin,
            );

            // Only now, on the one path that turns a paid request into a sale.
            // Rule 5 means placing an order spends no stock and rejecting one
            // spends none either, so this is the single place it comes down.
            // Inside the transaction: a transition that is refused must not
            // leave the catalogue short.
            $this->deductStock->handle($this->soldQuantities($order));

            event(new OrderConfirmed($order));

            return $order;
        });
    }

    /**
     * What the order actually sold, per variant. Summed rather than assigned,
     * because the same variant can appear on two lines and the second would
     * otherwise overwrite the first instead of adding to it.
     *
     * @return array<int, int>
     */
    private function soldQuantities(Order $order): array
    {
        $quantities = [];

        foreach ($order->loadMissing('items')->items as $item) {
            $variantId = (int) $item->product_variant_id;

            if ($variantId === 0) {
                continue;
            }

            $quantities[$variantId] = ($quantities[$variantId] ?? 0) + (int) $item->quantity;
        }

        return $quantities;
    }
}
