<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\DeleteCategoryAction;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Http\Requests\Admin\CategoryRequest;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Categories - the shop navigation, and the one thing every product needs.
 *
 * A form page rather than an inline row edit, unlike colours: a category
 * carries a description, an image and two meta fields, and cramming eleven
 * inputs into a table row makes the list unreadable.
 *
 * Permanent delete only when nothing depends on the category (products,
 * sub-categories, offers, homepage sections); otherwise the admin is told why
 * and can switch it off instead.
 *
 * The image is uploaded on this form - there is no central library.
 */
final class CategoryController extends Controller
{
    public function __construct(private readonly CategoryRepository $categories) {}

    public function index(): View
    {
        return view('admin.catalog.categories.index');
    }

    public function create(): View
    {
        return view('admin.catalog.categories.form', [
            'category' => null,
            'parents' => $this->categories->selectableParents(),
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
            // Itself and its descendants are left out: parenting a category
            // under its own child is a cycle, and the picker should not offer
            // the option at all.
            'parents' => $this->categories->selectableParents($category),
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
