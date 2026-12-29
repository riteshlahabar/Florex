<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Florex\Admin\Actions\BuildDashboardAction;
use Florex\Admin\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The admin landing screen: new paid orders to start (the number that
 * matters, rule 5), sales today and over 30 days, orders to pack and deliver, the
 * next three delivery days by slot, and what is waiting in approvals, stock,
 * refunds, reviews and messages.
 */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, BuildDashboardAction $build): View
    {
        /** @var AdminUser $admin */
        $admin = $request->user('admin');

        return view('admin.dashboard', $build->handle($admin));
    }
}
