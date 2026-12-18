<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;

/**
 * The order actions an admin may take on one order right now, for the three-dots
 * menu on the All orders list and the order page. Each item opens one of the
 * shared popups (`admin.orders.modals.actions`) and carries what that popup needs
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
            self::payment($order, $fulfil, $decide),
        ]));
    }

    /**
     * Processing, packed, dispatched, delivered: only the legal next step.
     *
     * @return array<int, MenuItem>
     */
    private static function fulfilment(object $order): array
    {
        $items = [];

        foreach (OrderStatus::fulfilmentStatuses() as $next) {
            if ($order->status->canTransitionTo($next)) {
                $label = OrderStatusLabel::for($next);
                $items[] = self::item('Mark '.$label, 'order-advance-modal', ['to' => $next->value, 'status-label' => $label]);
            }
        }

        return $items;
    }

    /**
     * Confirm, the same decision as the dashboard's New orders card: an order awaiting
     * confirmation that is COD or already paid online (ConfirmOrderAction's rule).
     * Saying no is "Cancel this order" (owner's choice: no separate Reject here).
     * The confirm popup is addressed by order id, so the item carries that key.
     *
     * @return array<int, MenuItem>
     */
    private static function decision(object $order): array
    {
        $decidable = $order->status === OrderStatus::AwaitingConfirmation
            && ($order->payment_method === PaymentMethod::Cod || $order->payment_status === PaymentStatus::Paid);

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
     * Cash on delivery collected or refunded, and a late online payment refunded.
     *
     * @return array<int, MenuItem>
     */
    private static function payment(object $order, bool $fulfil, bool $decide): array
    {
        $items = [];
        $cod = $order->payment_method === PaymentMethod::Cod;
        $collectable = [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Dispatched, OrderStatus::Delivered];

        if ($fulfil && $cod && $order->payment_status === PaymentStatus::Pending && in_array($order->status, $collectable, true)) {
            $items[] = self::item('Cash collected', 'order-cash-collected-modal', ['amount' => $order->total_paise->format()]);
        }

        if ($decide && $cod && $order->payment_status === PaymentStatus::RefundPending) {
            $items[] = self::item('Record cash refund', 'order-cash-refund-modal', ['amount' => (string) $order->total_paise->rupees()]);
        }

        if ($decide && $order->status === OrderStatus::Expired && $order->payment_status === PaymentStatus::Paid) {
            $items[] = self::item('Refund late payment', 'order-late-refund-modal', ['amount' => $order->total_paise->format()], danger: true);
        }

        return $items;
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
