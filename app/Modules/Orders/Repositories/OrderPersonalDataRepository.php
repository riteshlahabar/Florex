<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\DeliveryAttempt;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderNote;
use Florex\Orders\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Builder;

/**
 * What deleting a customer account asks of the orders tables. Every query is
 * scoped to one customer.
 */
class OrderPersonalDataRepository
{
    private const string REMOVED = 'Removed';

    /**
     * An order still open, a refund still owed, or money taken for an order the
     * customer never received (a payment that landed after the order closed).
     */
    public function hasUnfinished(int $userId): bool
    {
        return $this->ordersOf($userId)
            ->where(fn (Builder $query) => $query
                ->whereIn('status', OrderStatus::inProgressStatuses())
                ->orWhere('payment_status', PaymentStatus::RefundPending)
                ->orWhere(fn (Builder $late) => $late
                    ->where('payment_status', PaymentStatus::Paid)
                    ->whereNotIn('status', OrderStatus::receivedStatuses())))
            ->exists();
    }

    /**
     * Money was taken for an order at some time, given back since or not.
     */
    public function hasPaid(int $userId): bool
    {
        return $this->ordersOf($userId)
            ->whereIn('payment_status', [
                PaymentStatus::Paid, PaymentStatus::RefundPending,
                PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded,
            ])
            ->exists();
    }

    /**
     * The order, its items, money and dates stay. Area, city, district, state
     * and PIN stay too: they are the place of supply and the delivery reports,
     * and point at nobody on their own.
     */
    public function eraseContactDetails(int $userId): void
    {
        $orderIds = $this->ordersOf($userId)->select('id');

        // What staff typed about the customer: who took the flowers, remarks and
        // internal notes. That each attempt was made, when and by whom, stays.
        DeliveryAttempt::query()->whereIn('order_id', $orderIds)->toBase()->update(['received_by' => null, 'remarks' => null]);
        OrderNote::query()->whereIn('order_id', $orderIds)->delete();

        // Only what the customer wrote. The steps themselves are kept.
        OrderStatusHistory::query()
            ->whereIn('order_id', $orderIds)
            ->where('changed_by_type', OrderActorType::Customer)
            ->toBase()
            ->update(['note' => null]);

        $this->ordersOf($userId)->toBase()->update([
            'recipient_name' => self::REMOVED,
            'recipient_phone' => '',
            'house_number' => null,
            'street' => null,
            'full_address' => self::REMOVED,
            'landmark' => null,
            'special_instructions' => null,
            'cancellation_request_reason' => null,
        ]);
    }

    /**
     * @return Builder<Order>
     */
    private function ordersOf(int $userId): Builder
    {
        return Order::query()->where('user_id', $userId);
    }
}
