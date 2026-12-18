<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use App\Support\Dates;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Illuminate\Support\Carbon;

/**
 * Whether a customer may cancel an order outright. The one rule behind
 * CancelOrderAction, the API's `is_cancellable` and the website's cancel
 * button, so the three can never disagree:
 *
 * - the status is one a customer may cancel from (before processing);
 * - it is not an unpaid online order - that waits for its payment and
 *   expires instead (business rule 5);
 * - the cancellation cutoff before the delivery date has not passed.
 */
class CustomerCancellationRule
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function allows(Order $order): bool
    {
        try {
            $this->assert($order);
        } catch (OrderNotCancellableException) {
            return false;
        }

        return true;
    }

    /**
     * @throws OrderNotCancellableException
     */
    public function assert(Order $order): void
    {
        if (! in_array($order->status, OrderStatus::cancellableStatuses(), true)
            || OrderAwaitsPayment::check($order)) {
            throw OrderNotCancellableException::becauseOfStatus();
        }

        $cutoffHours = $this->settings->integer('orders.cancellation_cutoff_hours', 24);
        $deadline = Dates::ist($order->delivery_date)?->startOfDay()->subHours($cutoffHours);
        $now = Dates::ist(Carbon::now());

        if ($deadline !== null && $now !== null && $now->greaterThan($deadline)) {
            throw OrderNotCancellableException::pastCutoff($cutoffHours);
        }
    }
}
