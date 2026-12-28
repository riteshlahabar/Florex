<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\ResolveReportAction;
use Florex\Catalog\Models\ContentReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * What customers reported. Nothing is hidden until staff take it down here.
 */
final class ContentReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reported.index');
    }

    public function keep(Request $request, ContentReport $report, ResolveReportAction $resolve): RedirectResponse
    {
        $resolve->handle($report, $this->adminId($request), takeDown: false);

        return back()->with('status', 'Kept. It stays on the shop.');
    }

    public function remove(Request $request, ContentReport $report, ResolveReportAction $resolve): RedirectResponse
    {
        $resolve->handle($report, $this->adminId($request), takeDown: true);

        return back()->with('status', 'Taken down. It is no longer on the shop.');
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
