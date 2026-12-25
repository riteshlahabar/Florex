<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\AssignDeliveryStaffAction;
use Florex\Orders\Actions\AssignManyDeliveriesAction;
use Florex\Orders\Http\Requests\Admin\AssignDeliveryRequest;
use Florex\Orders\Http\Requests\Admin\AssignManyDeliveriesRequest;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The deliveries screen, and giving orders to delivery people from it, from the
 * order page and from the order menu.
 */
final class DeliveryAssignmentController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.deliveries');
    }

    public function assign(
        AssignDeliveryRequest $request,
        string $orderNumber,
        OrderRepository $orders,
        AssignDeliveryStaffAction $assign,
    ): RedirectResponse {
        $order = $orders->findByNumberForAdmin($orderNumber) ?? throw new NotFoundHttpException('No such order.');
        $order = $assign->handle($order, $request->staffId(), $this->adminId($request));

        return back()->with('status', "Order {$orderNumber} given to {$order->deliveryStaff?->label()}.");
    }

    public function assignMany(AssignManyDeliveriesRequest $request, AssignManyDeliveriesAction $assign): RedirectResponse
    {
        $result = $assign->handle($request->orderNumbers(), $request->staffId(), $this->adminId($request));
        $back = back();

        if ($result['assigned'] > 0) {
            $back->with('status', $result['assigned'] === 1 ? '1 order assigned.' : "{$result['assigned']} orders assigned.");
        }

        return $result['refused'] === [] ? $back : $back->withErrors([
            'orders' => 'Not assigned, because only packed orders that are not delivered yet can be: '.implode(', ', $result['refused']).'.',
        ]);
    }

    private function adminId(Request $request): int
    {
        $admin = $request->user('admin');

        return $admin instanceof AdminUser ? (int) $admin->getAuthIdentifier() : 0;
    }
}
