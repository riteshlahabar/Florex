<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Controllers\Web;

use Florex\Payments\Actions\VerifyPaymentAction;
use Florex\Payments\Http\Requests\VerifyPaymentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The browser coming back from Razorpay Checkout. A refusal returns to the
 * order page it came from with its message.
 */
class PaymentController
{
    public function verify(VerifyPaymentRequest $request, VerifyPaymentAction $verify): RedirectResponse
    {
        $order = $verify->handle(
            (int) $request->user()->id,
            $request->razorpayOrderId(),
            $request->razorpayPaymentId(),
            $request->razorpaySignature(),
        );

        return redirect()->route('order.success', $order->order_number);
    }
}
