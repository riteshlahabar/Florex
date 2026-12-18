<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Http\Requests\Admin\ConfirmOrderRequest;
use Florex\Orders\Models\Order;
use Illuminate\Http\RedirectResponse;

/**
 * Business rule 5, accepting a new order: from the dashboard's New orders card
 * or the All orders three-dots menu. Saying no is "Cancel this order"
 * (OrderActionController::cancel); there is no separate reject.
 *
 * Whether the order may be confirmed (COD, or online and already paid) is
 * ConfirmOrderAction's decision. The controller validates, names the admin,
 * and delegates.
 */
final class ConfirmOrderController extends Controller
{
    /**
     * POST /admin/orders/{order}/confirm
     */
    public function __invoke(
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

    private function adminId(?AdminUser $admin): int
    {
        // The route is behind auth:admin, so this is never null in practice;
        // the cast keeps the Action's int contract honest.
        return (int) $admin?->getAuthIdentifier();
    }
}
