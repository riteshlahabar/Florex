<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Orders\Actions\ListCustomerOrdersAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The account dashboard: who the customer is, plus their most recent orders.
 *
 * The order list is scoped to the authenticated user by the Action, never by
 * an id taken from the request.
 */
class AccountController
{
    private const RECENT_ORDERS = 5;

    public function __invoke(Request $request, ListCustomerOrdersAction $listOrders): View
    {
        return view('storefront.account.dashboard', [
            'customer' => $request->user(),
            'recentOrders' => $listOrders->handle($request->user()->id, self::RECENT_ORDERS),
        ]);
    }
}
