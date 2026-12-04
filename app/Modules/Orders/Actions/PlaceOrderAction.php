<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Cart\Exceptions\CartEmptyException;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Delivery\Actions\ReserveSlotAction;
use Florex\Delivery\Actions\ValidateDeliveryScheduleAction;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Offers\Actions\RedeemCouponAction;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Orders\Data\OrderQuote;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Data\PricedLine;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\PriceChangedException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates the order. Everything the client already checked is re-checked here,
 * because between the product page and the pay button a PIN can be deactivated,
 * a slot can fill, a price can change and a coupon can expire.
 *
 * The order is created in pending_payment: it becomes a sale only after payment
 * is verified server-side (rule 3) and an admin accepts it (rule 5).
 */
class PlaceOrderAction
{
    public function __construct(
        private readonly ValidateDeliveryScheduleAction $validateSchedule,
        private readonly ReserveSlotAction $reserveSlot,
        private readonly RepriceCartAction $repriceCart,
        private readonly ValidateCouponAction $validateCoupon,
        private readonly RedeemCouponAction $redeemCoupon,
        private readonly GenerateOrderNumberAction $generateOrderNumber,
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @throws PinNotServiceableException
     * @throws DateNotEligibleException
     * @throws SlotUnavailableException
     * @throws CouponInvalidException
     * @throws CartEmptyException
     * @throws VariantUnavailableException
     * @throws PriceChangedException
     */
    public function handle(Cart $cart, PlaceOrderData $data): Order
    {
        return DB::transaction(function () use ($cart, $data): Order {
            // 1-2. PIN serviceability, delivery date eligibility (rules 2 and 1).
            $schedule = $this->validateSchedule->handle(
                $data->pincode,
                $data->deliveryDate,
                $data->deliverySlotId,
            );

            // 3. Capacity, decided under a row lock (rule 4).
            $this->reserveSlot->handle($schedule->date, $schedule->slot);

            // 4-6. Re-price, re-validate the coupon, recompute the charges.
            $quote = $this->priceOrder($cart, $data, $schedule->serviceability->deliveryCharge);

            // The customer agreed to an amount; charging a different one needs
            // their consent again. Thrown inside the transaction so the slot
            // reservation above rolls back with it.
            $this->assertTotalUnchanged($data, $quote);

            // 7-9. Allocate the number, write the order and its snapshots.
            $order = $this->createOrder($data, $schedule->date, $quote);

            $this->orders->createItems(
                $order,
                array_map(fn (PricedLine $line): array => $line->toOrderItemAttributes(), $quote->lines),
            );

            if ($quote->coupon !== null) {
                $this->redeemCoupon->handle(
                    $quote->coupon->coupon->id,
                    $data->userId,
                    $order->id,
                    $quote->discount,
                );
            }

            $this->history->record($order, null, OrderStatus::PendingPayment, 'Order created, awaiting payment.');

            return $order;
        });
    }

    /**
     * @throws PriceChangedException
     */
    private function assertTotalUnchanged(PlaceOrderData $data, OrderQuote $quote): void
    {
        if ($data->expectedTotalPaise === null) {
            return;
        }

        if ($data->expectedTotalPaise !== $quote->total->paise) {
            throw PriceChangedException::between(
                Money::fromPaise($data->expectedTotalPaise),
                $quote->total,
            );
        }
    }

    /**
     * @throws CouponInvalidException
     */
    private function priceOrder(Cart $cart, PlaceOrderData $data, Money $deliveryCharge): OrderQuote
    {
        $lines = $this->repriceCart->handle($cart);

        $subtotal = array_reduce(
            $lines,
            fn (Money $carry, PricedLine $line): Money => $carry->plus($line->lineTotal()),
            Money::zero(),
        );

        $couponCode = $data->couponCode ?? $cart->coupon?->code;
        $coupon = $couponCode !== null
            ? $this->validateCoupon->handle($couponCode, $subtotal, $data->userId)
            : null;

        $discount = $coupon?->discount ?? Money::zero();

        // Tax stays zero until the client confirms whether GST applies.
        $tax = Money::zero();

        return new OrderQuote(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            deliveryCharge: $deliveryCharge,
            tax: $tax,
            total: $subtotal->minus($discount)->plus($deliveryCharge)->plus($tax),
            coupon: $coupon,
        );
    }

    private function createOrder(PlaceOrderData $data, CarbonImmutable $date, OrderQuote $quote): Order
    {
        return $this->orders->create([
            'order_number' => $this->generateOrderNumber->handle(),
            'user_id' => $data->userId,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'subtotal_paise' => $quote->subtotal->paise,
            'discount_paise' => $quote->discount->paise,
            'delivery_charge_paise' => $quote->deliveryCharge->paise,
            'tax_paise' => $quote->tax->paise,
            'total_paise' => $quote->total->paise,
            'coupon_id' => $quote->coupon?->coupon->id,
            'delivery_date' => $date->format('Y-m-d'),
            'delivery_slot_id' => $data->deliverySlotId,
            'recipient_name' => $data->recipientName,
            'recipient_phone' => $data->recipientPhone,
            'pincode' => $data->pincode,
            'area' => $data->area,
            'landmark' => $data->landmark,
            'full_address' => $data->fullAddress,
            'special_instructions' => $data->specialInstructions,
            'placed_at' => Carbon::now(),
        ]);
    }
}
