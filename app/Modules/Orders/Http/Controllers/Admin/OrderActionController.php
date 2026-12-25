<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\DeclineCancellationAction;
use Florex\Orders\Actions\RefundPaymentAction;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Http\Requests\Admin\CancelOrderRequest;
use Florex\Orders\Http\Requests\Admin\DeclineCancellationRequest;
use Florex\Orders\Http\Requests\Admin\LatePaymentRefundRequest;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Support\LatePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The order screen's non-fulfilment buttons: cancel (which is also how a
 * customer's cancellation request is approved), decline a request, and refund
 * a late payment. Payment status changes only through these Actions, never
 * through a status move. Validation lives in the Form Requests.
 */
final class OrderActionController extends Controller
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function cancel(CancelOrderRequest $request, string $orderNumber, CancelOrderAction $cancel): RedirectResponse
    {
        try {
            $cancelled = $cancel->handle($this->order($orderNumber), $this->adminId($request), $request->reason(), byAdmin: true);
        } catch (OrderNotCancellableException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', match ($cancelled->payment_status) {
            PaymentStatus::RefundPending => "Order {$orderNumber} cancelled. The refund is pending.",
            PaymentStatus::Refunded => "Order {$orderNumber} cancelled. The payment is refunded.",
            default => "Order {$orderNumber} cancelled.",
        });
    }

    public function declineCancellation(DeclineCancellationRequest $request, string $orderNumber, DeclineCancellationAction $decline): RedirectResponse
    {
        $decline->handle($this->order($orderNumber), $this->adminId($request), $request->reason());

        return back()->with('status', 'Cancellation request declined. The order continues.');
    }

    public function refundLatePayment(LatePaymentRefundRequest $request, string $orderNumber, RefundPaymentAction $refund): RedirectResponse
    {
        $order = $this->order($orderNumber);
        // Only verified payments are loaded.
        $payment = LatePayment::isOn($order) ? $order->payments->sortByDesc('id')->first() : null;

        if ($payment === null) {
            throw ValidationException::withMessages(['refund' => 'This order has no late payment to refund.']);
        }

        $refund->handle($payment, $this->adminId($request), $request->reason());

        return back()->with('status', 'Refund requested. It shows as refund pending until Razorpay completes it.');
    }

    private function order(string $orderNumber): Order
    {
        return $this->orders->findByNumberForAdmin($orderNumber) ?? throw new NotFoundHttpException('No such order.');
    }

    private function adminId(Request $request): int
    {
        $admin = $request->user('admin');

        return $admin instanceof AdminUser ? (int) $admin->getAuthIdentifier() : 0;
    }
}
