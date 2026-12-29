<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use App\Support\Money;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Query\Builder;

/**
 * What counts as a sale (decision D-15a). The one definition, for the dashboard and
 * every report, so their figures agree:
 *
 * - **A sale** is an order whose payment was received and kept, counted on the day
 *   the order was placed, at its full total. Cash collected on an old cash order
 *   is a sale too.
 * - **Given back** is an order that was paid but ended undelivered, or whose
 *   refund is asked for or done. It is never a sale, from the moment it is
 *   cancelled, not from the day the money goes out.
 * - **A test order** was paid by the Razorpay bypass (D23), so no money was taken.
 *   It is never mixed with the others.
 *
 * The SQL is written from the enums alone. Nothing from a request may be passed in.
 */
final class SaleRule
{
    public const string REAL = 'real';

    public const string TEST = 'test';

    /**
     * SQL that is true for a sale.
     *
     * @param  string  $orders  the orders table, or its alias, in the query
     */
    public static function isSale(string $orders = 'orders'): string
    {
        return "({$orders}.payment_status = '".PaymentStatus::Paid->value."'"
            ." and {$orders}.status not in (".self::listed(OrderStatus::undeliveredEndStatuses()).'))';
    }

    /**
     * SQL that is true for an order that was paid and given, or to be given, back.
     */
    public static function isGivenBack(string $orders = 'orders'): string
    {
        return "({$orders}.payment_status in ("
            .self::listed([PaymentStatus::RefundPending, PaymentStatus::Refunded]).')'
            ." or ({$orders}.payment_status = '".PaymentStatus::Paid->value."'"
            ." and {$orders}.status in (".self::listed(OrderStatus::undeliveredEndStatuses()).')))';
    }

    /**
     * Only the real orders, or only the test ones. Anything but TEST means real.
     */
    public static function only(Builder $builder, string $kind, string $orders = 'orders'): Builder
    {
        $testPayment = fn (Builder $payment) => $payment->selectRaw('1')
            ->from('payments')
            ->whereColumn('payments.order_id', "{$orders}.id")
            ->where('payments.method', Payment::METHOD_TEST);

        return $kind === self::TEST ? $builder->whereExists($testPayment) : $builder->whereNotExists($testPayment);
    }

    /**
     * @return array<string, string> value => label, the real ones first
     */
    public static function kinds(): array
    {
        return [self::REAL => 'Real orders', self::TEST => 'Test orders (no money taken)'];
    }

    /**
     * What one sale was worth on average, to the nearest paisa; zero without sales.
     */
    public static function average(int $totalPaise, int $sales): Money
    {
        return Money::fromPaise($sales > 0 ? intdiv(2 * $totalPaise + $sales, 2 * $sales) : 0);
    }

    /**
     * @param  array<int, OrderStatus|PaymentStatus>  $cases
     */
    public static function listed(array $cases): string
    {
        return implode(', ', array_map(fn (OrderStatus|PaymentStatus $case): string => "'{$case->value}'", $cases));
    }

    private function __construct() {}
}
