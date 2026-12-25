<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Dates;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\RecordDeliveryAction;
use Florex\Orders\Actions\RecordFailedDeliveryAction;
use Florex\Orders\Actions\RescheduleDeliveryAction;
use Florex\Orders\Actions\RetryDeliveryAction;
use Florex\Orders\Http\Requests\Admin\RecordDeliveryRequest;
use Florex\Orders\Http\Requests\Admin\RecordFailedDeliveryRequest;
use Florex\Orders\Http\Requests\Admin\RescheduleDeliveryRequest;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What became of a delivery: handed over with its proof, or failed and then
 * tried again or moved to another day. A refused step returns to its popup.
 */
final class DeliveryOutcomeController extends Controller
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function delivered(RecordDeliveryRequest $request, string $orderNumber, RecordDeliveryAction $record): RedirectResponse
    {
        $record->handle($this->order($orderNumber), $request->proof(), $this->adminId($request));

        return back()->with('status', "Order {$orderNumber} marked delivered.");
    }

    public function failed(RecordFailedDeliveryRequest $request, string $orderNumber, RecordFailedDeliveryAction $record): RedirectResponse
    {
        $record->handle($this->order($orderNumber), $request->reason(), $request->remarks(), $this->adminId($request));

        return back()->with('status', "Order {$orderNumber} marked as a failed delivery. Try it again, reschedule it or cancel the order.");
    }

    public function retry(Request $request, string $orderNumber, RetryDeliveryAction $retry): RedirectResponse
    {
        $order = $retry->handle($this->order($orderNumber), $this->adminId($request));

        return back()->with('status', $order->delivery_staff_id === null
            ? "Order {$orderNumber} is back to packed. Assign a delivery person."
            : "Order {$orderNumber} is with {$order->deliveryStaff?->label()} again.");
    }

    public function reschedule(RescheduleDeliveryRequest $request, string $orderNumber, RescheduleDeliveryAction $reschedule): RedirectResponse
    {
        $order = $reschedule->handle($this->order($orderNumber), $request->newDate(), $request->slotId(), $this->adminId($request));

        return back()->with('status', sprintf(
            'Order %s moved to %s, %s. Assign a delivery person.',
            $orderNumber,
            Dates::date($order->delivery_date),
            $order->slot?->label,
        ));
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
