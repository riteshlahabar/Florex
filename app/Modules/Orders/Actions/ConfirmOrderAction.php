<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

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
    public function __construct(private readonly TransitionOrderStatusAction $transition) {}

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

            event(new OrderConfirmed($order));

            return $order;
        });
    }
}
