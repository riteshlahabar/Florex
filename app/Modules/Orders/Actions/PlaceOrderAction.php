<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Cart\Exceptions\CartEmptyException;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Actions\ReserveVariantStockAction;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Customers\Actions\CompleteAddressPlaceAction;
use Florex\Customers\Repositories\AddressRepository;
use Florex\Delivery\Actions\ReserveSlotAction;
use Florex\Delivery\Actions\ValidateDeliveryScheduleAction;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Offers\Actions\RedeemCouponAction;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Orders\Data\OrderQuote;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Data\PricedLine;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderAwaitingConfirmation;
use Florex\Orders\Exceptions\CodUnavailableException;
use Florex\Orders\Exceptions\MinimumOrderNotMetException;
use Florex\Orders\Exceptions\OnlinePaymentUnavailableException;
use Florex\Orders\Exceptions\PriceChangedException;
use Florex\Orders\Exceptions\TooManyOpenOrdersException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Florex\Orders\Support\OpenOrderLimit;
use Florex\Orders\Support\OrderQuantities;
use Florex\Orders\Support\PaymentMethods;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates the order. Everything the client already checked is re-checked here,
 * because between the product page and the pay button a PIN can be deactivated,
 * a slot can fill, stock can sell out, a price can change and a coupon can
 * expire.
 *
 * Every order is created awaiting_confirmation with payment pending:
 * - Razorpay: the verified payment confirms it (MarkOrderPaidAction); unpaid,
 *   it expires after the payment window.
 * - COD: an admin approves it; unapproved, it is rejected after the COD
 *   approval window.
 *
 * Both hold their slot place, coupon use and stock from this moment.
 */
class PlaceOrderAction
{
    public const COD_SETTING = 'checkout.cod_enabled';

    public function __construct(
        private readonly ValidateDeliveryScheduleAction $validateSchedule,
        private readonly ReserveSlotAction $reserveSlot,
        private readonly PriceOrderAction $price,
        private readonly RedeemCouponAction $redeemCoupon,
        private readonly ReserveVariantStockAction $reserveStock,
        private readonly PaymentMethods $paymentMethods,
        private readonly GenerateOrderNumberAction $generateOrderNumber,
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
        private readonly AddressRepository $addresses,
        private readonly CompleteAddressPlaceAction $completePlace,
        private readonly OpenOrderLimit $openOrderLimit,
    ) {}

    /**
     * @throws PinNotServiceableException
     * @throws DateNotEligibleException
     * @throws SlotUnavailableException
     * @throws CouponInvalidException
     * @throws CartEmptyException
     * @throws VariantUnavailableException
     * @throws PriceChangedException
     * @throws OutOfStockException
     * @throws MinimumOrderNotMetException
     * @throws CodUnavailableException
     * @throws OnlinePaymentUnavailableException
     * @throws TooManyOpenOrdersException
     */
    public function handle(Cart $cart, PlaceOrderData $data): Order
    {
        $this->assertPaymentMethodAvailable($data->paymentMethod);

        // Before anything is held: each unsettled order keeps stock and a slot
        // place, so one account may not pile them up.
        $this->openOrderLimit->assertCanPlace($data->userId);

        $order = DB::transaction(function () use ($cart, $data): Order {
            // 1-2. PIN serviceability, delivery date eligibility (rules 2 and 1).
            $schedule = $this->validateSchedule->handle(
                $data->pincode,
                $data->deliveryDate,
                $data->deliverySlotId,
            );

            // 3. Capacity, decided under a row lock (rule 4).
            $this->reserveSlot->handle($schedule->date, $schedule->slot);

            // 4-6. Re-price, re-validate the coupon, recompute the charges.
            $quote = $this->price->handle($cart, $schedule->serviceability->deliveryCharge, $data->couponCode, $data->userId);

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

            // Under row locks: two customers can never be sold the last bunch.
            $this->reserveStock->handle(OrderQuantities::for($order));

            if ($quote->coupon !== null) {
                $this->redeemCoupon->handle(
                    $quote->coupon->coupon->id,
                    $data->userId,
                    $order->id,
                    $quote->discount,
                );
            }

            $this->history->record(
                $order,
                null,
                $order->status,
                $data->paymentMethod === PaymentMethod::Cod
                    ? 'Cash on delivery order placed, awaiting FLOREX approval.'
                    : 'Order created, awaiting payment.',
            );

            return $order;
        });

        // Only COD needs a human now; an online order waits for its payment.
        if ($order->payment_method === PaymentMethod::Cod) {
            event(new OrderAwaitingConfirmation($order));
        }

        return $order;
    }

    /**
     * Before anything is held: an order nobody can pay for must never take
     * stock or a delivery slot.
     *
     * @throws CodUnavailableException
     * @throws OnlinePaymentUnavailableException
     */
    private function assertPaymentMethodAvailable(PaymentMethod $method): void
    {
        if ($this->paymentMethods->isAvailable($method)) {
            return;
        }

        throw match ($method) {
            PaymentMethod::Cod => CodUnavailableException::make($this->paymentMethods->isAvailable(PaymentMethod::Razorpay)),
            PaymentMethod::Razorpay => OnlinePaymentUnavailableException::make($this->paymentMethods->isAvailable(PaymentMethod::Cod)),
        };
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

    private function createOrder(PlaceOrderData $data, CarbonImmutable $date, OrderQuote $quote): Order
    {
        // An older app, or an address saved before the district, leaves parts
        // out: they come from the matching saved address, then the PIN.
        $place = $this->completePlace->handle(
            ['pincode' => $data->pincode, 'city' => $data->city, 'district' => $data->district, 'state' => $data->state],
            $this->addresses->findMatching($data->userId, $data->pincode, $data->fullAddress),
        );

        return $this->orders->create([
            'order_number' => $this->generateOrderNumber->handle(),
            'user_id' => $data->userId,
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => $data->paymentMethod,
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
            'house_number' => $data->houseNumber,
            'street' => $data->street,
            'full_address' => $data->fullAddress,
            'area' => $data->area,
            'landmark' => $data->landmark,
            'city' => $place['city'],
            'district' => $place['district'],
            'state' => $place['state'],
            'pincode' => $data->pincode,
            'special_instructions' => $data->specialInstructions,
            'placed_at' => Carbon::now(),
        ]);
    }
}
