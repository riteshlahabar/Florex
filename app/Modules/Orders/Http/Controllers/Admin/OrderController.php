<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\AdvanceOrderStatusAction;
use Florex\Orders\Http\Requests\Admin\AdvanceOrderRequest;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Support\OrderStatusLabel;
use Florex\Orders\Support\OrderStepActors;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Every order, and one order in detail.
 *
 * This closes the panel's last operational hole. The (since removed) confirmation queue showed
 * only `awaiting_confirmation`, so until now an order **disappeared from the
 * panel the moment it was confirmed** - staff had no way to look up an order a
 * customer phoned about. That is rule 5's own shape read wrongly: confirmation
 * is a step, not an end state.
 *
 * The list itself is OrdersTable (Livewire); its status filter is the admin's
 * choice, never a baked-in scope.
 *
 * Unlike the customer-facing endpoints, the lookup here is **not** scoped to a
 * user: staff legitimately read any order. The authorization is the route's
 * `orders.view` ability instead, which is why that gate matters more here than
 * anywhere else in the panel.
 */
final class OrderController extends Controller
{
    public function index(): View
    {
        return view('admin.orders.index');
    }

    public function show(string $orderNumber, OrderRepository $orders, OrderStepActors $actors): View
    {
        $order = $orders->findByNumberForAdmin($orderNumber);

        if ($order === null) {
            throw new NotFoundHttpException('No such order.');
        }

        return view('admin.orders.show', ['order' => $order, 'actors' => $actors->for($order)]);
    }

    /**
     * What to pack and where it goes, as a page to print. It travels with the
     * parcel, so it carries no prices and no internal notes.
     */
    public function packingSlip(string $orderNumber, OrderRepository $orders): View
    {
        $order = $orders->findByNumberForAdmin($orderNumber);

        if ($order === null) {
            throw new NotFoundHttpException('No such order.');
        }

        return view('admin.orders.packing-slip', ['order' => $order]);
    }

    /**
     * POST /admin/orders/{orderNumber}/advance
     *
     * Processing through completed. The Action refuses anything that is not a
     * fulfilment move, and refuses an illegal transition - so two
     * admins clicking the same button cannot both believe they did it.
     */
    public function advance(
        AdvanceOrderRequest $request,
        string $orderNumber,
        OrderRepository $orders,
        AdvanceOrderStatusAction $advance,
    ): RedirectResponse {
        $order = $orders->findByNumberForAdmin($orderNumber);

        if ($order === null) {
            throw new NotFoundHttpException('No such order.');
        }

        $to = $request->targetStatus();

        $advance->handle($order, $to, $this->adminId($request->user('admin')), $request->note());

        return back()->with('status', sprintf(
            'Order %s marked %s.',
            $order->order_number,
            OrderStatusLabel::for($to),
        ));
    }

    private function adminId(?AdminUser $admin): int
    {
        return (int) $admin?->getAuthIdentifier();
    }
}
