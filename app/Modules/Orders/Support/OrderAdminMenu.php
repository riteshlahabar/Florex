<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use App\Support\Dates;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;

/**
 * The order actions an admin may take on one order right now, for the three-dots
 * menu on the All orders list and the order page. Each item opens one of the
 * shared popups (`admin.orders.modals.*`) and carries what that popup needs
 * as data attributes. Only what the Action would accept is offered, and only to
 * an admin holding the route's ability; the Actions check again anyway.
 *
 * @phpstan-type MenuItem array{label: string, modal: string, danger: bool, data: array<string, string>}
 */
final class OrderAdminMenu
{
    /**
     * Groups of items (fulfilment, cancellation, payment); empty groups are left out.
     *
     * @return array<int, array<int, MenuItem>>
     */
    public static function for(object $order, ?AdminUser $admin): array
    {
        $fulfil = $admin?->can(AdminAbility::FulfilOrders->value) ?? false;
        $decide = $admin?->can(AdminAbility::ConfirmOrders->value) ?? false;

        return array_values(array_filter([
            $decide ? self::decision($order) : [],
            $fulfil ? self::fulfilment($order) : [],
            $decide ? self::cancellation($order) : [],
            $decide ? self::payment($order) : [],
        ]));
    }

    /**
     * Processing through completed: only the legal next steps. Assigning, the
     * outcome of a delivery and trying again each have their own popup.
     *
     * @return array<int, MenuItem>
     */
    private static function fulfilment(object $order): array
    {
        $items = [];

        foreach (OrderStatus::fulfilmentStatuses() as $next) {
            if ($order->status->canAdvanceTo($next)) {
                $label = OrderStatusLabel::for($next);
                $items[] = self::item('Mark '.$label, 'order-advance-modal', ['to' => $next->value, 'status-label' => $label]);
            }
        }

        return [...$items, ...self::delivery($order)];
    }

    /**
     * Empty values clear what the popup held for the order opened before.
     *
     * @return array<int, MenuItem>
     */
    private static function delivery(object $order): array
    {
        $items = [];

        if ($order->status->isAssignable()) {
            $items[] = self::item(
                $order->delivery_staff_id === null ? 'Assign delivery person' : 'Change delivery person',
                'order-assign-modal',
                ['staff-id' => (string) $order->delivery_staff_id],
            );
        }

        if ($order->status === OrderStatus::Dispatched) {
            $items[] = self::item('Mark '.OrderStatusLabel::for(OrderStatus::Delivered), 'order-delivered-modal', ['received-by' => '', 'remarks' => '']);
            $items[] = self::item('Delivery failed', 'order-failed-modal', ['failure-reason' => '', 'remarks' => ''], danger: true);
        }

        if ($order->status === OrderStatus::DeliveryFailed) {
            // RetryDeliveryAction's rule: the delivery day must not be over.
            if ($order->delivery_date->format('Y-m-d') >= Dates::today()->format('Y-m-d')) {
                $items[] = self::item('Try delivery again', 'order-retry-modal', ['delivery-day' => (string) Dates::date($order->delivery_date)]);
            }

            $items[] = self::item('Reschedule delivery', 'order-reschedule-modal', ['delivery-date' => '', 'slot-id' => (string) $order->delivery_slot_id]);
        }

        return $items;
    }

    /**
     * Confirm: an order awaiting confirmation that is already paid (ConfirmOrderAction's
     * rule). Only one paid before the payment itself confirmed orders is in that state.
     * Saying no is "Cancel this order" (owner's choice: no separate Reject here).
     * The confirm popup is addressed by order id, so the item carries that key.
     *
     * @return array<int, MenuItem>
     */
    private static function decision(object $order): array
    {
        $decidable = $order->status === OrderStatus::AwaitingConfirmation
            && $order->payment_status === PaymentStatus::Paid;

        return $decidable
            ? [self::item('Confirm order', 'order-confirm-modal', ['order-key' => (string) $order->id])]
            : [];
    }

    /**
     * A customer's request is approved or declined; otherwise the order may be cancelled outright.
     *
     * @return array<int, MenuItem>
     */
    private static function cancellation(object $order): array
    {
        $cancellable = in_array($order->status, OrderStatus::adminCancellableStatuses(), true);

        if ($order->cancellation_requested_at !== null && $cancellable) {
            return [
                self::item('Approve cancellation', 'order-cancel-modal', [
                    'title' => 'Approve cancellation',
                    'reason' => 'Cancelled at your request.',
                    'submit-label' => 'Approve and cancel',
                ], danger: true),
                self::item('Decline cancellation', 'order-decline-modal'),
            ];
        }

        if ($cancellable) {
            return [self::item('Cancel this order', 'order-cancel-modal', [
                'title' => 'Cancel order',
                'reason' => '',
                'submit-label' => 'Cancel order',
            ], danger: true)];
        }

        return [];
    }

    /**
     * A payment that arrived after the order expired may be refunded.
     *
     * @return array<int, MenuItem>
     */
    private static function payment(object $order): array
    {
        return $order->status === OrderStatus::Expired && $order->payment_status === PaymentStatus::Paid
            ? [self::item('Refund late payment', 'order-late-refund-modal', ['amount' => $order->total_paise->format()], danger: true)]
            : [];
    }

    /**
     * @param  array<string, string>  $data
     * @return MenuItem
     */
    private static function item(string $label, string $modal, array $data = [], bool $danger = false): array
    {
        return ['label' => $label, 'modal' => $modal, 'danger' => $danger, 'data' => $data];
    }
}
