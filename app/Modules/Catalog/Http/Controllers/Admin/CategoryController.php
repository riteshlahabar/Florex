<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\DeleteCategoryAction;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Http\Requests\Admin\CategoryRequest;
use Florex\Catalog\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Top-level categories - the shop navigation. Sub-categories are edited by
 * SubCategoryController, and an id of one is a 404 here (the `category` route
 * binding in CatalogServiceProvider).
 *
 * The form asks only for a name, a sort order, an image and whether it is live.
 * Description and SEO text keep whatever they already hold.
 *
 * Permanent delete only when nothing depends on the category (products,
 * sub-categories, offers, homepage sections); otherwise the admin is told why
 * and can switch it off instead.
 *
 * The image is uploaded on this form - there is no central library.
 */
final class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.categories.index');
    }

    public function create(): View
    {
        return view('admin.catalog.categories.form', [
            'category' => null,
        ]);
    }

    public function store(CategoryRequest $request, SaveCategoryAction $save): RedirectResponse
    {
        $category = $save->handle(
            null,
            $request->categoryAttributes(),
            $request->file('image_file'),
        );

        return redirect()
            ->route('admin.catalog.categories.index')
            ->with('status', "Category {$category->name} added.");
    }

    public function edit(Category $category): View
    {
        return view('admin.catalog.categories.form', [
            'category' => $category,
        ]);
    }

    public function update(
        CategoryRequest $request,
        Category $category,
        SaveCategoryAction $save,
    ): RedirectResponse {
        $save->handle(
            $category,
            $request->categoryAttributes(),
            $request->file('image_file'),
            $request->boolean('remove_image'),
        );

        return redirect()
            ->route('admin.catalog.categories.index')
            ->with('status', "Category {$category->name} updated.");
    }

    public function destroy(Category $category, DeleteCategoryAction $delete): RedirectResponse
    {
        $name = $category->name;

        $delete->handle($category);

        return redirect()
            ->route('admin.catalog.categories.index')
            ->with('status', "Category {$name} deleted.");
    }

    /**
     * One click from the list, so it must not need every other field.
     */
    public function toggle(Category $category, SaveCategoryAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model, so reading the
        // flag afterwards reports the opposite of what happened.
        $wasActive = (bool) $category->is_active;

        $save->handle($category, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$category->name} is no longer shown in the shop."
            : "{$category->name} is live in the shop again.");
    }
}
