<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\View\View;

/**
 * The admin landing screen.
 *
 * Only one number matters on it today: how many paid customers are waiting for
 * someone to accept their order (rule 5). The rest of the dashboard specified
 * in docs/05-admin/screens.md - revenue, deliveries by slot, low-capacity
 * slots, pending reviews, enquiries - arrives with the screens that own those
 * numbers, rather than being guessed at here.
 */
final class DashboardController extends Controller
{
    public function __invoke(OrderRepository $orders): View
    {
        return view('admin.dashboard', [
            'awaitingConfirmation' => $orders->paginateAwaitingConfirmation(1)->total(),
        ]);
    }
}
