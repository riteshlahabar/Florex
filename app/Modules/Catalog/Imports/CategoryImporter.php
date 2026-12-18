<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Data\CategoryNames;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Admin\CategoryPathRepository;
use Illuminate\Validation\ValidationException;

/**
 * Categories from a sheet, matched on the slug when the sheet has one and on
 * the name and parent otherwise: Roses and Lilies may each have a "Red".
 *
 * The parent is named, as the export writes it, and must already exist -
 * or appear on an earlier row of the same file. It must be a main category, and
 * a category with sub-categories cannot go under another; a row that keeps the
 * parent it already has is always accepted.
 */
class CategoryImporter implements RowImporter
{
    public function __construct(
        private readonly SaveCategoryAction $save,
        private readonly CategoryPathRepository $paths,
    ) {}

    public function headings(): array
    {
        return ['Category', 'Slug', 'Parent', 'Products', 'Order', 'In the menu', 'Status'];
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'parent' => ['nullable', 'string', 'max:120', 'different:category'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'in_the_menu' => Flag::rule(),
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Every row needs a category name.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens.',
            'parent.different' => 'A category cannot sit under itself.',
            'order.integer' => 'Order is a whole number.',
        ];
    }

    public function save(array $row): void
    {
        $name = (string) $row['category'];
        $existing = $this->existing($row);
        $parentId = $this->parentId($existing, $row);
        $names = CategoryNames::under($parentId);

        if ($names->isTaken($name, $existing)) {
            $this->refuse("Another category is already called \"{$name}\".");
        }

        $attributes = [
            'name' => $name,
            'slug' => $row['slug'] ?? $existing->slug ?? $names->freeSlug($name),
            'parent_id' => $parentId,
        ];

        if (($row['order'] ?? null) !== null) {
            $attributes['sort_order'] = (int) $row['order'];
        }

        foreach (['in_the_menu' => 'show_in_menu', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $this->save->handle($existing, $attributes);
    }

    /**
     * The category this row is about; null when it is a new one. The same name
     * under another parent is another category.
     *
     * @param  array<string, mixed>  $row
     */
    private function existing(array $row): ?Category
    {
        if (($row['slug'] ?? null) !== null) {
            return Category::query()->where('slug', $row['slug'])->first();
        }

        $matches = $this->paths->named((string) $row['category'], $row['parent'] ?? null);

        if ($matches->count() > 1) {
            $this->refuse("More than one category is called \"{$row['category']}\" there. Add the Slug column from the export.");
        }

        return Category::query()->find($matches->first()?->id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function parentId(?Category $existing, array $row): ?int
    {
        $name = $row['parent'] ?? null;

        if ($name === null) {
            // A blank cell must not turn a sub-category into a main one.
            return $existing?->parent_id === null ? null : $this->refuse(
                "\"{$existing->name}\" is a sub-category of \"{$existing->parent?->name}\". Name its parent in the Parent column."
            );
        }

        if ($existing?->parent?->name === $name) {
            return $existing->parent_id;
        }

        $parent = Category::query()->whereNull('parent_id')->where('name', $name)->first();

        if ($parent === null) {
            $this->refuse(Category::query()->where('name', $name)->exists()
                ? "\"{$name}\" is a sub-category, so nothing can be placed under it."
                : "The parent category \"{$name}\" does not exist. Add it first, or put it on an earlier row.");
        }

        if ($existing !== null && $existing->is($parent)) {
            $this->refuse("\"{$existing->name}\" cannot be its own parent.");
        }

        if ($existing?->children()->exists()) {
            $this->refuse("\"{$existing->name}\" has sub-categories, so it cannot go under \"{$name}\".");
        }

        return $parent->id;
    }

    /**
     * Stops the import; the transaction around it saves nothing.
     *
     * @throws ValidationException
     */
    protected function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
