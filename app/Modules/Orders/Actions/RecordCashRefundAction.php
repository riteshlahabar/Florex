<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Florex\Payments\Enums\PaymentStatus as GatewayStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Repositories\RefundRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An admin confirms that collected COD cash was handed back. Until then the
 * payment reads refund_pending; afterwards refunded, or partially refunded when
 * less than the collected amount was returned. Amount, date, method and the
 * admin are kept on the refund row; the order timeline gets a note.
 */
class RecordCashRefundAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
        private readonly RefundRepository $refunds,
        private readonly PaymentRepository $payments,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Order $order, int $adminId, Money $amount, CarbonImmutable $refundedOn, ?string $note): Order
    {
        $refund = $this->refunds->pendingForOrder((int) $order->id);

        if ($order->payment_method !== PaymentMethod::Cod
            || $order->payment_status !== PaymentStatus::RefundPending
            || $refund === null
            || $refund->method !== Payment::METHOD_CASH) {
            throw ValidationException::withMessages([
                'refund_amount' => 'There is no cash refund waiting on this order.',
            ]);
        }

        $collected = $refund->payment->amount_paise;

        if ($amount->paise <= 0 || $amount->paise > $collected->paise) {
            throw ValidationException::withMessages([
                'refund_amount' => 'The refund must be more than ₹0 and at most the '.$collected->format().' collected.',
            ]);
        }

        return DB::transaction(function () use ($order, $adminId, $amount, $refundedOn, $note, $refund, $collected): Order {
            $full = $amount->paise >= $collected->paise;

            $this->refunds->update($refund, [
                'amount_paise' => $amount->paise,
                'status' => RefundStatus::Processed,
                'processed_at' => $refundedOn,
                'processed_by' => $adminId,
                'reason' => trim($refund->reason.($note ? ' | '.$note : '')),
            ]);

            if ($full) {
                $this->payments->update($refund->payment, ['status' => GatewayStatus::Refunded]);
            }

            $this->orders->update($order, [
                'payment_status' => $full ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
            ]);

            $this->history->record(
                $order,
                $order->status,
                $order->status,
                'Cash refund of '.$amount->format().' recorded.',
                $adminId,
                OrderActorType::Admin,
            );

            return $order->refresh();
        });
    }
}
