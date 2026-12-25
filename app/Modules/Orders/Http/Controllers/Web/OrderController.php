<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use App\Support\Api\ApiResponse;
use Florex\Catalog\Actions\GetOwnReviewStatusesAction;
use Florex\Orders\Actions\CustomerCancelOrderAction;
use Florex\Orders\Actions\GetOrderTrackingAction;
use Florex\Orders\Actions\ListCustomerOrdersAction;
use Florex\Orders\Actions\PayOrderAction;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Support\CustomerCancellationRule;
use Florex\Orders\Support\OrderAnalytics;
use Florex\Orders\Support\OrderPaymentPrompt;
use Florex\Payments\Actions\DescribeOrderPaymentAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's orders: list, detail with tracking, and cancellation.
 *
 * Orders are addressed by order_number, not id - it is what the customer
 * sees, and it keeps a guessable sequential key out of the URL. The tracking
 * Action looks an order up by number *and* user id and raises a model-missing
 * error when that pair does not match, so another customer's order is
 * indistinguishable from one that does not exist and no scoping check is
 * needed - or possible to forget - in this controller.
 */
class OrderController
{
    public function index(Request $request, ListCustomerOrdersAction $listOrders): View
    {
        return view('storefront.account.orders.index', [
            'orders' => $listOrders->handle($request->user()->id),
        ]);
    }

    public function show(
        string $orderNumber,
        Request $request,
        GetOrderTrackingAction $getTracking,
        CustomerCancellationRule $cancellation,
        GetOwnReviewStatusesAction $ownReviews,
        OrderPaymentPrompt $paymentPrompt,
        DescribeOrderPaymentAction $describePayment,
    ): View {
        $tracking = $getTracking->handle($orderNumber, $request->user()->id);
        $order = $tracking['order'];

        // Only a delivered order invites a review; null hides the links.
        $reviewed = $order->status->isReceived()
            ? $ownReviews->handle($request->user()->id, $order->items
                ->map(fn ($item): ?int => $item->variant?->product_id)
                ->filter()
                ->all())
            : null;

        return view('storefront.account.orders.show', [
            'tracking' => $tracking,
            'canCancel' => $cancellation->allows($order),
            'paymentPrompt' => $paymentPrompt->for($order),
            'hasTestPayment' => $describePayment->hasTestPayment($order),
            'reviewed' => $reviewed,
        ]);
    }

    /**
     * The order-success page, shown straight after placing an order.
     *
     * It must read as received and awaiting confirmation, never as confirmed:
     * placing an order creates an awaiting_confirmation record, not a
     * confirmed sale - business rule 5. An order that is not paid, or ended
     * unpaid, says that instead of thanking the customer (OrderPaymentPrompt).
     */
    public function success(
        string $orderNumber,
        Request $request,
        GetOrderTrackingAction $getTracking,
        OrderPaymentPrompt $paymentPrompt,
        DescribeOrderPaymentAction $describePayment,
        OrderAnalytics $analytics,
    ): View {
        $tracking = $getTracking->handle($orderNumber, $request->user()->id);
        $hasTestPayment = $describePayment->hasTestPayment($tracking['order']);

        return view('storefront.order.success', [
            'tracking' => $tracking,
            'paymentPrompt' => $paymentPrompt->for($tracking['order']),
            'hasTestPayment' => $hasTestPayment,
            'analyticsEvent' => $analytics->purchase($tracking['order'], $hasTestPayment),
        ]);
    }

    /**
     * Pay now. The page's script asks for JSON and opens Razorpay with it;
     * without the script the customer lands on the order's payment page.
     */
    public function pay(
        string $orderNumber,
        Request $request,
        PayOrderAction $payOrder,
        DescribeOrderPaymentAction $describePayment,
    ): JsonResponse|RedirectResponse {
        $order = $payOrder->handle($orderNumber, $request->user()->id);

        return $request->expectsJson()
            ? ApiResponse::data(['payment' => $describePayment->handle($order)])
            : redirect()->route('order.success', $order->order_number);
    }

    public function cancel(
        string $orderNumber,
        Request $request,
        GetOrderTrackingAction $getTracking,
        CustomerCancelOrderAction $cancelOrder,
    ): RedirectResponse {
        $tracking = $getTracking->handle($orderNumber, $request->user()->id);
        $reason = trim((string) $request->input('reason', ''));

        try {
            $order = $cancelOrder->handle($tracking['order'], $request->user()->id, $reason === '' ? null : mb_substr($reason, 0, 500));
        } catch (OrderNotCancellableException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()
            ->route('account.orders.show', $orderNumber)
            ->with('status', match (true) {
                $order->cancellation_requested_at !== null => 'Your cancellation request has been sent. FLOREX will let you know.',
                $order->payment_status === PaymentStatus::RefundPending => 'Your order has been cancelled. Your refund is pending.',
                default => 'Your order has been cancelled.',
            });
    }
}
