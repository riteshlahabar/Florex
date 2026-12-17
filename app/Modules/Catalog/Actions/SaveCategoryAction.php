<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Http\UploadedFile;

/**
 * Adds or edits a category.
 *
 * The cache invalidation is why this is an Action. `CategoryRepository::menuTree()`
 * is read on **every single page render** of the storefront and cached under one
 * key, so a category added, renamed or hidden in admin would not change the shop
 * navigation until something else cleared it - the admin's edit would appear to
 * do nothing at all.
 *
 * Deliberately a blanket forget of that one key, never a cache flush: the same
 * store holds the colour filter, the settings and the home sections.
 */
class SaveCategoryAction
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ImageStore $images,
    ) {}

    /**
     * An uploaded image replaces the current one; `$removeImage` clears it.
     * The old file is deleted after the save, and only if nothing else uses it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        ?Category $category,
        array $attributes,
        ?UploadedFile $image = null,
        bool $removeImage = false,
    ): Category {
        $category ??= new Category;
        $oldImage = $category->image;

        if ($image !== null || $removeImage) {
            $attributes['image'] = $this->images->resolve($image, $removeImage, $oldImage, 'categories');
        }

        $category->fill($attributes)->save();

        $this->categories->forget();

        if (($attributes['image'] ?? $oldImage) !== $oldImage) {
            $this->images->deleteIfUnused($oldImage);
        }

        return $category->refresh();
    }
}
