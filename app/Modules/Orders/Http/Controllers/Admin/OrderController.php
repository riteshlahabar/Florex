<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\AdvanceOrderStatusAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Http\Requests\Admin\AdvanceOrderRequest;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Every order, and one order in detail.
 *
 * This closes the panel's last operational hole. The confirmation queue shows
 * only `awaiting_confirmation`, so until now an order **disappeared from the
 * panel the moment it was confirmed** - staff had no way to look up an order a
 * customer phoned about. That is rule 5's own shape read wrongly: confirmation
 * is a step, not an end state.
 *
 * The list is unfiltered by default and the status filter is the admin's
 * choice, never a baked-in scope.
 *
 * Unlike the customer-facing endpoints, the lookup here is **not** scoped to a
 * user: staff legitimately read any order. The authorization is the route's
 * `orders.view` ability instead, which is why that gate matters more here than
 * anywhere else in the panel.
 */
final class OrderController extends Controller
{
    public function index(Request $request, OrderRepository $orders): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status', ''));

        return view('admin.orders.index', [
            'orders' => $orders->paginateForAdmin(
                $status,
                // Trimmed, and null rather than '' so the repository's
                // when() does not build a LIKE '%%' that matches everything
                // and reads as a filter.
                $this->searchTerm($request),
            ),
            'status' => $status,
            'search' => $this->searchTerm($request) ?? '',
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(string $orderNumber, OrderRepository $orders): View
    {
        $order = $orders->findByNumberForAdmin($orderNumber);

        if ($order === null) {
            throw new NotFoundHttpException('No such order.');
        }

        return view('admin.orders.show', [
            'order' => $order,
            // Only the moves that are legal from here, so the screen cannot
            // offer a button the domain will refuse.
            'nextStatuses' => array_values(array_filter(
                OrderStatus::fulfilmentStatuses(),
                fn (OrderStatus $to): bool => $order->status->canTransitionTo($to),
            )),
        ]);
    }

    /**
     * POST /admin/orders/{orderNumber}/advance
     *
     * Preparing, out for delivery, delivered. The Action refuses anything that
     * is not a fulfilment move, and refuses an illegal transition - so two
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
            setting('orders.status_label.'.$to->value, $to->value),
        ));
    }

    private function searchTerm(Request $request): ?string
    {
        $search = trim((string) $request->query('q', ''));

        return $search === '' ? null : $search;
    }

    private function adminId(?AdminUser $admin): int
    {
        return (int) $admin?->getAuthIdentifier();
    }
}
