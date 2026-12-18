<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Dates;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\DeclineCancellationAction;
use Florex\Orders\Actions\MarkCashCollectedAction;
use Florex\Orders\Actions\RecordCashRefundAction;
use Florex\Orders\Actions\RefundLatePaymentAction;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The order screen's non-fulfilment buttons: cancel (which is also how a
 * customer's cancellation request is approved), decline a request, and record
 * COD cash as collected. Payment status changes only through these Actions,
 * never through a status move.
 */
final class OrderActionController extends Controller
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function cancel(Request $request, string $orderNumber, CancelOrderAction $cancel): RedirectResponse
    {
        $validated = $request->validate(
            ['reason' => ['required', 'string', 'min:3', 'max:500']],
            ['reason.required' => 'Give the customer a reason for the cancellation.'],
        );

        try {
            $cancelled = $cancel->handle($this->order($orderNumber), $this->adminId($request), $validated['reason'], byAdmin: true);
        } catch (OrderNotCancellableException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', $cancelled->payment_status === PaymentStatus::RefundPending
            ? "Order {$orderNumber} cancelled. The refund is pending."
            : "Order {$orderNumber} cancelled.");
    }

    public function declineCancellation(Request $request, string $orderNumber, DeclineCancellationAction $decline): RedirectResponse
    {
        $validated = $request->validate(
            ['decline_reason' => ['required', 'string', 'min:3', 'max:500']],
            ['decline_reason.required' => 'Tell the customer why the order goes ahead.'],
        );

        $decline->handle($this->order($orderNumber), $this->adminId($request), $validated['decline_reason']);

        return back()->with('status', 'Cancellation request declined. The order continues.');
    }

    public function cashCollected(Request $request, string $orderNumber, MarkCashCollectedAction $collected): RedirectResponse
    {
        $collected->handle($this->order($orderNumber), $this->adminId($request));

        return back()->with('status', 'Cash recorded as collected. The order is paid.');
    }

    public function cashRefund(Request $request, string $orderNumber, RecordCashRefundAction $record): RedirectResponse
    {
        $validated = $request->validate([
            'refund_amount' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'],
            'refunded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'refund_note' => ['nullable', 'string', 'max:255'],
        ], [
            'refund_amount.required' => 'Enter the amount handed back, in rupees.',
            'refund_amount.regex' => 'Enter rupees, e.g. 845 or 845.50.',
            'refunded_on.required' => 'Enter the date the cash was returned.',
            'refunded_on.before_or_equal' => 'The refund date cannot be in the future.',
        ]);

        $record->handle(
            $this->order($orderNumber),
            $this->adminId($request),
            Money::fromRupees((string) $validated['refund_amount']),
            CarbonImmutable::createFromFormat('!Y-m-d', $validated['refunded_on'], Dates::TIMEZONE),
            $validated['refund_note'] ?? null,
        );

        return back()->with('status', 'Cash refund recorded.');
    }

    public function refundLatePayment(Request $request, string $orderNumber, RefundLatePaymentAction $refund): RedirectResponse
    {
        $validated = $request->validate(
            ['late_reason' => ['required', 'string', 'min:3', 'max:500']],
            ['late_reason.required' => 'Give a reason for the refund.'],
        );

        $refund->handle($this->order($orderNumber), $this->adminId($request), $validated['late_reason']);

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
