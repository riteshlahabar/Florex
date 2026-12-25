<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Orders\Actions\AddOrderNoteAction;
use Florex\Orders\Http\Requests\Admin\StoreOrderNoteRequest;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Notes staff leave on an order, from the order page.
 */
final class OrderNoteController extends Controller
{
    /**
     * POST /admin/orders/{orderNumber}/notes
     */
    public function store(
        StoreOrderNoteRequest $request,
        string $orderNumber,
        OrderRepository $orders,
        AddOrderNoteAction $addNote,
    ): RedirectResponse {
        $order = $orders->findByNumberForAdmin($orderNumber) ?? throw new NotFoundHttpException('No such order.');

        // The author is the signed-in admin, never a field from the form.
        $addNote->handle($order, (int) $request->user('admin')?->getAuthIdentifier(), $request->body());

        return back()->with('status', 'Note added.');
    }
}
