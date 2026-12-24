<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Orders\Actions\GetOrderTrackingAction;
use Florex\Orders\Http\Resources\OrderResource;
use Florex\Payments\Actions\VerifyPaymentAction;
use Florex\Payments\Http\Requests\VerifyPaymentRequest;
use Florex\Payments\Http\Resources\PaymentStatusResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The app's side of a payment. Both endpoints are scoped to the caller: a
 * payment or order of somebody else is a 404.
 */
final class PaymentController extends Controller
{
    /**
     * POST /payments/verify
     *
     * The client can only hand over Razorpay's signature; whether the order is
     * paid is decided here.
     */
    public function verify(VerifyPaymentRequest $request, VerifyPaymentAction $verify): JsonResponse
    {
        $order = $verify->handle(
            (int) $request->user()->getAuthIdentifier(),
            $request->razorpayOrderId(),
            $request->razorpayPaymentId(),
            $request->razorpaySignature(),
        );

        return ApiResponse::data(
            new OrderResource($order->load(['items.variant.product', 'slot', 'coupon'])),
        );
    }

    /**
     * GET /payments/{orderNumber}
     */
    public function show(Request $request, string $orderNumber, GetOrderTrackingAction $getTracking): JsonResponse
    {
        $tracking = $getTracking->handle($orderNumber, (int) $request->user()->getAuthIdentifier());

        return ApiResponse::data(new PaymentStatusResource($tracking['order']));
    }
}
