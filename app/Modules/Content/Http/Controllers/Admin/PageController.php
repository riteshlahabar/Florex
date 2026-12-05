<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\SavePageAction;
use Florex\Content\Http\Requests\Admin\PageRequest;
use Florex\Content\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CMS pages. No delete: a page's slug may already be linked from a menu, an
 * email or a printed card, so unpublishing is the reversible version.
 */
final class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.content.pages.index');
    }

    public function create(): View
    {
        return view('admin.content.pages.form', ['page' => null]);
    }

    public function store(PageRequest $request, SavePageAction $save): RedirectResponse
    {
        $page = $save->handle(null, $request->pageAttributes());

        return redirect()->route('admin.content.pages.index')->with('status', "Page {$page->title} added.");
    }

    public function edit(Page $page): View
    {
        return view('admin.content.pages.form', ['page' => $page]);
    }

    public function update(PageRequest $request, Page $page, SavePageAction $save): RedirectResponse
    {
        $save->handle($page, $request->pageAttributes());

        return redirect()->route('admin.content.pages.index')->with('status', "Page {$page->title} saved.");
    }

    public function toggle(Page $page, SavePageAction $save): RedirectResponse
    {
        $wasPublished = (bool) $page->is_published;

        $save->handle($page, ['is_published' => ! $wasPublished]);

        return back()->with('status', $wasPublished
            ? "{$page->title} is unpublished."
            : "{$page->title} is published again.");
    }
}
