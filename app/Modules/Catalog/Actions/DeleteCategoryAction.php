<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a category - only when nothing depends on it.
 *
 * Products, sub-categories, offers and homepage sections that point at it
 * block the delete, and the admin is told which ones. Nothing is moved
 * automatically: reassigning products is the admin's decision. Switching the
 * category off stays available as the reversible alternative.
 */
class DeleteCategoryAction
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ImageStore $images,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Category $category): void
    {
        $blockers = $this->categories->dependencies($category);

        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'category' => "{$category->name} cannot be deleted while it has ".implode(', ', $blockers)
                    .'. Reassign or remove them first, or switch the category off instead.',
            ]);
        }

        $image = $category->image;

        $category->delete();
        $this->categories->forget();
        $this->images->deleteIfUnused($image);
    }
}
