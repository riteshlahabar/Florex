<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Models\Cart;
use Florex\Customers\Models\User;
use Florex\Orders\Actions\CustomerCancelOrderAction;
use Florex\Orders\Actions\FinalizeCheckoutAction;
use Florex\Orders\Actions\GetOrderTrackingAction;
use Florex\Orders\Actions\ListCustomerOrdersAction;
use Florex\Orders\Actions\PayOrderAction;
use Florex\Orders\Actions\QuoteOrderAction;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Http\Requests\CancelOrderRequest;
use Florex\Orders\Http\Requests\ListOrdersRequest;
use Florex\Orders\Http\Requests\PlaceOrderRequest;
use Florex\Orders\Http\Requests\QuoteOrderRequest;
use Florex\Orders\Http\Resources\OrderQuoteResource;
use Florex\Orders\Http\Resources\OrderResource;
use Florex\Orders\Http\Resources\OrderSummaryResource;
use Florex\Orders\Http\Resources\OrderTrackingResource;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\PaymentMethods;
use Florex\Payments\Actions\DescribeOrderPaymentAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orders. Authenticated throughout - a guest builds a cart but signs in to buy.
 *
 * Every business rule is enforced inside the Actions, not here. This controller
 * validates, resolves the caller's cart, and delegates. In particular it does
 * not re-check serviceability, the delivery window or slot capacity: placement
 * re-checks all three regardless of what the client sent, which is the point.
 *
 * `/orders/{orderNumber}` is an IDOR surface. The order number is never looked
 * up on its own - it goes to an Action together with the caller's id, which
 * scopes it and raises a not-found for somebody else's order. So the answer is
 * **404, not 403**: order numbers are sequential, and a 403 would confirm which
 * ones exist.
 */
final class OrderController extends Controller
{
    /**
     * POST /orders/quote
     *
     * Checkout calls this on every change, so a customer never reaches the pay
     * button with an order placement would refuse. It writes nothing.
     */
    public function quote(QuoteOrderRequest $request, QuoteOrderAction $quoteOrder, GetCartAction $getCart, PaymentMethods $paymentMethods): JsonResponse
    {
        $quote = $quoteOrder->handle(
            $this->cart($request, $getCart),
            $request->pincode(),
            $request->deliveryDate(),
            $request->deliverySlotId(),
            $request->couponCode(),
        );

        return ApiResponse::data(new OrderQuoteResource($quote, $paymentMethods->available(), $paymentMethods->isTestMode()));
    }

    /**
     * POST /orders
     *
     * Creates the order in `awaiting_confirmation` with payment `pending`. It
     * is not a sale yet: it waits for its server-verified payment (rules 3 and
     * 5). While Razorpay is not available the order is refused on
     * `payment_method` before anything is held. The cart is emptied for every
     * placed order (FinalizeCheckoutAction). `payment` is what the app opens
     * Razorpay with; a missing `razorpay_order_id` means Pay now later.
     */
    public function store(
        PlaceOrderRequest $request,
        FinalizeCheckoutAction $finalizeCheckout,
        GetCartAction $getCart,
        DescribeOrderPaymentAction $describePayment,
    ): JsonResponse {
        $cart = $this->cart($request, $getCart);

        $order = $finalizeCheckout->handle($cart, new PlaceOrderData(
            userId: $this->callerId($request),
            cartId: $cart->id,
            deliveryDate: $request->deliveryDate(),
            deliverySlotId: $request->deliverySlotId(),
            recipientName: $request->recipientName(),
            recipientPhone: $request->recipientPhone(),
            pincode: $request->pincode(),
            area: $request->area(),
            landmark: $request->landmark(),
            fullAddress: $request->fullAddress(),
            specialInstructions: $request->specialInstructions(),
            couponCode: $request->couponCode(),
            // Always sent, never null: this is what makes a moved total a
            // PRICE_CHANGED (409) instead of a silent charge.
            expectedTotalPaise: $request->expectedTotalPaise(),
            paymentMethod: $request->paymentMethod(),
            houseNumber: $request->houseNumber(),
            street: $request->street(),
            city: $request->city(),
            district: $request->district(),
            state: $request->state(),
        ));

        return ApiResponse::created($this->withPayment($order, $describePayment));
    }

    /**
     * POST /orders/{orderNumber}/pay
     *
     * Pay now, or again, for an order still awaiting payment. No amount or
     * method is taken from the client.
     */
    public function pay(
        Request $request,
        string $orderNumber,
        PayOrderAction $payOrder,
        DescribeOrderPaymentAction $describePayment,
    ): JsonResponse {
        $order = $payOrder->handle($orderNumber, $this->callerId($request));

        return ApiResponse::data($this->withPayment($order, $describePayment));
    }

    /**
     * GET /orders?status=active|past&q=FX10015
     *
     * Both filters are optional and combine; the list is always the caller's.
     */
    public function index(ListOrdersRequest $request, ListCustomerOrdersAction $listOrders): JsonResponse
    {
        return ApiResponse::paginated(
            $listOrders->handle($this->callerId($request), $request->perPage(), $request->status(), $request->search()),
            OrderSummaryResource::class,
        );
    }

    /**
     * GET /orders/{orderNumber}
     */
    public function show(Request $request, string $orderNumber, GetOrderTrackingAction $getTracking): JsonResponse
    {
        $tracking = $getTracking->handle($orderNumber, $this->callerId($request));

        return ApiResponse::data(
            new OrderResource($tracking['order']->load(['items.variant.product', 'slot', 'coupon'])),
        );
    }

    /**
     * GET /orders/{orderNumber}/tracking
     *
     * The order plus its status history, which is written once per transition
     * and never edited - so it is the record of what happened rather than a
     * reconstruction from the current status.
     */
    public function tracking(Request $request, string $orderNumber, GetOrderTrackingAction $getTracking): JsonResponse
    {
        $tracking = $getTracking->handle($orderNumber, $this->callerId($request));

        $tracking['order']->load(['items.variant.product', 'slot', 'coupon']);

        return ApiResponse::data(new OrderTrackingResource($tracking));
    }

    /**
     * POST /orders/{orderNumber}/cancel
     *
     * The cutoff, the slot release, the coupon release and the refund are all
     * the Action's business. `byAdmin` is hardcoded false - a customer is bound
     * by the cutoff, and accepting that flag from the client would be a way
     * around it.
     */
    public function cancel(
        CancelOrderRequest $request,
        string $orderNumber,
        GetOrderTrackingAction $getTracking,
        CustomerCancelOrderAction $cancelOrder,
    ): JsonResponse {
        $callerId = $this->callerId($request);

        // Scoped lookup first, so somebody else's order is a 404 before any
        // cancellation rule is considered.
        $tracking = $getTracking->handle($orderNumber, $callerId);

        // Before processing this cancels; once FLOREX has started it files a
        // request for an admin (see `can_request_cancellation`).
        $cancelled = $cancelOrder->handle($tracking['order'], $callerId, $request->reason());

        return ApiResponse::data(
            new OrderResource($cancelled->load(['items.variant.product', 'slot', 'coupon'])),
        );
    }

    /**
     * The order's own fields with `payment` next to them.
     *
     * @return array<string, mixed>
     */
    private function withPayment(Order $order, DescribeOrderPaymentAction $describePayment): array
    {
        return [
            ...(new OrderResource($order->load(['items.variant.product', 'slot', 'coupon'])))->resolve(),
            'payment' => $describePayment->handle($order),
        ];
    }

    private function cart(Request $request, GetCartAction $getCart): Cart
    {
        return $getCart->handle($this->callerId($request));
    }

    private function callerId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) $user->getAuthIdentifier();
    }
}
