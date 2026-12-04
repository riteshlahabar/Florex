<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\RejectOrderAction;
use Florex\Orders\Http\Requests\Admin\ConfirmOrderRequest;
use Florex\Orders\Http\Requests\Admin\RejectOrderRequest;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Business rule 5, the screen.
 *
 * Placing and paying for an order does not make it a sale: it lands in
 * `awaiting_confirmation` and waits for a human at FLOREX to accept it or turn
 * it down. These customers have **already been charged**, which is why this is
 * the queue that matters and why the sidebar carries a live count of it.
 *
 * Confirming and rejecting are not this controller's decisions - rejection
 * refunds the payment, releases the delivery slot and frees the coupon
 * redemption, and all of that lives in `RejectOrderAction`. The controller
 * validates, names the admin, and delegates.
 */
final class ConfirmationQueueController extends Controller
{
    public function index(OrderRepository $orders): View
    {
        return view('admin.orders.confirmation-queue', [
            'orders' => $orders->paginateAwaitingConfirmation(),
        ]);
    }

    /**
     * POST /admin/orders/{order}/confirm
     */
    public function confirm(
        ConfirmOrderRequest $request,
        Order $order,
        ConfirmOrderAction $confirmOrder,
    ): RedirectResponse {
        // An illegal transition raises IllegalStatusTransitionException rather
        // than silently doing nothing, so two admins clicking Confirm on the
        // same order cannot both believe they did it.
        $confirmOrder->handle($order, $this->adminId($request->user('admin')), $request->note());

        return back()->with('status', "Order {$order->order_number} confirmed.");
    }

    /**
     * POST /admin/orders/{order}/reject
     */
    public function reject(
        RejectOrderRequest $request,
        Order $order,
        RejectOrderAction $rejectOrder,
    ): RedirectResponse {
        $rejectOrder->handle($order, $this->adminId($request->user('admin')), $request->reason());

        return back()->with('status', "Order {$order->order_number} rejected and refunded.");
    }

    private function adminId(?AdminUser $admin): int
    {
        // The route is behind auth:admin, so this is never null in practice;
        // the cast keeps the Action's int contract honest.
        return (int) $admin?->getAuthIdentifier();
    }
}
