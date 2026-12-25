<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Support\AdminHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * `/admin`: sends each admin to the first page their role may open.
 */
final class HomeController extends Controller
{
    public function __invoke(Request $request, AdminHome $home): RedirectResponse
    {
        /** @var AdminUser $admin */
        $admin = $request->user('admin');

        // A message sent here (bootstrap/app.php) is for the page they land on.
        $request->session()->reflash();

        return redirect()->to($home->url($admin));
    }
}
