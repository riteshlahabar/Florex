<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Models\Order;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * RAZORPAY_BYPASS (D23): stands in for the customer's payment until the real
 * keys arrive. Records a verified payment that can never be mistaken for money
 * - method `test`, reference `bypass_<order number>` - and marks the order paid,
 * so confirmation, stock and alerts run exactly as after a real one.
 *
 * Called only by placement. Does nothing when bypass is off.
 */
class RecordTestPaymentAction
{
    public const string REFERENCE_PREFIX = 'bypass_';

    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly MarkOrderPaidAction $markOrderPaid,
    ) {}

    public function handle(Order $order): Order
    {
        if (! RazorpayConfig::isBypassed()) {
            return $order;
        }

        return DB::transaction(function () use ($order): Order {
            $this->payments->create([
                'order_id' => $order->id,
                'razorpay_payment_id' => self::REFERENCE_PREFIX.$order->order_number,
                'amount_paise' => $order->total_paise->paise,
                'status' => PaymentStatus::Captured,
                'method' => Payment::METHOD_TEST,
                'verified_at' => Carbon::now(),
            ]);

            return $this->markOrderPaid->handle($order);
        });
    }
}
