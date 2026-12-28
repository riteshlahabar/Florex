<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Orders\Actions\RefundPaymentAction;
use Florex\Orders\Support\PaymentRefundRule;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Http\Requests\Admin\RefundPaymentRequest;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\Admin\PaymentAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Every payment, and one payment with its refunds. Nobody marks a payment as
 * paid or changes its amount here.
 */
final class PaymentController extends Controller
{
    public function index(): View
    {
        return view('admin.payments.index');
    }

    public function show(int $payment, PaymentAdminRepository $payments): View
    {
        $found = $payments->findWithRefunds($payment) ?? throw new NotFoundHttpException('No such payment.');

        return view('admin.payments.show', [
            'payment' => $found,
            'refusal' => PaymentRefundRule::refusal($found),
        ]);
    }

    /**
     * POST /admin/payments/{payment}/refund
     */
    public function refund(RefundPaymentRequest $request, Payment $payment, RefundPaymentAction $refundPayment): RedirectResponse
    {
        $refund = $refundPayment->handle($payment, (int) $request->user('admin')?->getAuthIdentifier(), $request->reason());

        // It goes out after the commit and may be over by now: a test payment's
        // is, when the queue runs at once.
        return back()->with('status', match ($refund->refresh()->status) {
            RefundStatus::Processed => 'The payment is refunded.',
            RefundStatus::Failed => 'Razorpay could not complete the refund. Check it in Razorpay before trying again.',
            RefundStatus::Pending => 'Refund requested. It shows as pending until Razorpay completes it.',
        });
    }
}
