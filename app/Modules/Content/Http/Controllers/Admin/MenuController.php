<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Content\Actions\RemoveMenuItemAction;
use Florex\Content\Actions\RenameMenuAction;
use Florex\Content\Actions\SaveMenuItemAction;
use Florex\Content\Http\Requests\Admin\MenuItemRequest;
use Florex\Content\Http\Requests\Admin\MenuRenameRequest;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Content\Repositories\Admin\MenuAdminRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The header and footer menus. Items can be deleted: a menu item is a link,
 * nothing else references it, and removing a child takes nothing with it.
 */
final class MenuController extends Controller
{
    public function __construct(private readonly MenuAdminRepository $menus) {}

    public function index(): View
    {
        return view('admin.content.menus.index', ['menus' => $this->menus->menus()]);
    }

    public function rename(MenuRenameRequest $request, Menu $menu, RenameMenuAction $rename): RedirectResponse
    {
        $rename->handle($menu, $request->menuName());

        return back()->with('status', 'Menu renamed.');
    }

    public function create(Request $request): View
    {
        $menu = $this->menus->menus()->firstWhere('id', (int) $request->query('menu')) ?? $this->menus->menus()->first();

        return view('admin.content.menus.form', [
            'item' => null,
            'menu' => $menu,
            'menus' => $this->menus->menus(),
            'parents' => $menu ? $this->menus->parentOptions($menu->id) : [],
        ]);
    }

    public function store(MenuItemRequest $request, SaveMenuItemAction $save): RedirectResponse
    {
        $item = $save->handle(null, $request->itemAttributes());

        return redirect()->route('admin.content.menus.index')->with('status', "Link {$item->label} added.");
    }

    public function edit(MenuItem $item): View
    {
        return view('admin.content.menus.form', [
            'item' => $item,
            'menu' => $item->menu,
            'menus' => $this->menus->menus(),
            'parents' => $this->menus->parentOptions($item->menu_id, $item->id),
        ]);
    }

    public function update(MenuItemRequest $request, MenuItem $item, SaveMenuItemAction $save): RedirectResponse
    {
        $save->handle($item, $request->itemAttributes());

        return redirect()->route('admin.content.menus.index')->with('status', "Link {$item->label} saved.");
    }

    public function destroy(MenuItem $item, RemoveMenuItemAction $remove): RedirectResponse
    {
        $remove->handle($item);

        return back()->with('status', "Link {$item->label} removed.");
    }
}
