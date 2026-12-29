<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use App\Support\Address\AddressFormat;
use App\Support\Dates;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Refund;

/**
 * Builds the context for an order event: the merge variables a template may use
 * and the deep link a push tap follows.
 *
 * Dates are IST and `dd-mm-yyyy`, and money is formatted through the Money cast
 * - a template is admin-edited copy and must never have to do either itself.
 */
final class OrderNotificationContext
{
    /**
     * `$attempt` is the delivery attempt the message is about, for the messages
     * that may be sent once per attempt. The first adds nothing to the
     * idempotency key, so keys logged before attempts existed still match.
     *
     * @param  array<string, string>  $extra
     */
    public static function for(NotificationEvent $event, Order $order, array $extra = [], int $attempt = 1): NotificationContext
    {
        $order->loadMissing(['user', 'slot']);
        $customer = $order->user;

        return new NotificationContext(
            event: $event,
            recipient: NotificationRecipient::customer($customer),
            variables: [...self::variables($order), ...$extra],
            action: self::action($order),
            orderId: (int) $order->getKey(),
            reference: $attempt > 1 ? 'attempt:'.$attempt : null,
        );
    }

    /**
     * A message about one refund. `total` is what goes back, and the reference
     * lets a second refund of the same order have its own message.
     *
     * @param  array<string, string>  $extra
     */
    public static function forRefund(NotificationEvent $event, Refund $refund, array $extra = []): NotificationContext
    {
        $order = $refund->payment->order;
        $order->loadMissing(['user', 'slot']);

        return new NotificationContext(
            event: $event,
            recipient: NotificationRecipient::customer($order->user),
            variables: [...self::variables($order), 'total' => $refund->amount_paise->format(), ...$extra],
            action: self::action($order),
            orderId: (int) $order->getKey(),
            reference: 'refund:'.$refund->getKey(),
        );
    }

    /**
     * The same variable names every order template can rely on. An unknown name
     * renders empty rather than throwing, so adding one here can never break an
     * existing template.
     *
     * @return array<string, string>
     */
    public static function variables(Order $order): array
    {
        return [
            'order_number' => (string) $order->order_number,
            'customer_name' => (string) $order->user?->name,
            'recipient_name' => (string) $order->recipient_name,
            'delivery_date' => (string) Dates::date($order->delivery_date),
            'delivery_slot' => (string) $order->slot?->label,
            'total' => $order->total_paise->format(),
            'pincode' => (string) $order->pincode,
            'full_address' => AddressFormat::line($order),
            'status' => $order->status->value,
        ];
    }

    /**
     * What a tap opens in the app.
     *
     * @return array<string, string>
     */
    private static function action(Order $order): array
    {
        return ['type' => 'order', 'order_number' => (string) $order->order_number];
    }
}
