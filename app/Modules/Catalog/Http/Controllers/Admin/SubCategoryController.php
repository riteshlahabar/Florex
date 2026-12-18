<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\DeleteCategoryAction;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Http\Requests\Admin\SubCategoryRequest;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Sub-categories: categories that have a parent, saved and deleted by the same
 * Actions. The id of a top-level category is a 404 here (the `subCategory`
 * route binding in CatalogServiceProvider).
 */
final class SubCategoryController extends Controller
{
    public function __construct(private readonly CategoryRepository $categories) {}

    public function index(): View
    {
        return view('admin.catalog.sub-categories.index', [
            'parentsHoldingProducts' => $this->categories->parentsHoldingProducts(),
        ]);
    }

    public function create(): View
    {
        return view('admin.catalog.sub-categories.form', [
            'category' => null,
            'parents' => $this->categories->parentOptions(),
        ]);
    }

    public function store(SubCategoryRequest $request, SaveCategoryAction $save): RedirectResponse
    {
        $subCategory = $save->handle(null, $request->categoryAttributes(), $request->file('image_file'));

        return $this->toList("Sub-category {$subCategory->name} added.");
    }

    public function edit(Category $subCategory): View
    {
        return view('admin.catalog.sub-categories.form', [
            'category' => $subCategory,
            'parents' => $this->categories->parentOptions($subCategory),
        ]);
    }

    public function update(
        SubCategoryRequest $request,
        Category $subCategory,
        SaveCategoryAction $save,
    ): RedirectResponse {
        $save->handle($subCategory, $request->categoryAttributes(), $request->file('image_file'));

        return $this->toList("Sub-category {$subCategory->name} updated.");
    }

    public function destroy(Category $subCategory, DeleteCategoryAction $delete): RedirectResponse
    {
        $delete->handle($subCategory);

        return $this->toList("Sub-category {$subCategory->name} deleted.");
    }

    public function toggle(Category $subCategory, SaveCategoryAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $subCategory->is_active;

        $save->handle($subCategory, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$subCategory->name} is no longer shown in the shop."
            : "{$subCategory->name} is live in the shop again.");
    }

    private function toList(string $status): RedirectResponse
    {
        return redirect()->route('admin.catalog.sub-categories.index')->with('status', $status);
    }
}
