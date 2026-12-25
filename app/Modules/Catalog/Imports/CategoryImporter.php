<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Admin\UniqueName;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Validation\ValidationException;

/**
 * Categories from a sheet, matched on the slug when the sheet has one and on
 * the name otherwise - names are unique, categories being one flat level.
 *
 * An older export's Parent column is ignored: there are no sub-categories.
 */
class CategoryImporter implements RowImporter
{
    public function __construct(
        private readonly SaveCategoryAction $save,
        private readonly CategoryRepository $categories,
    ) {}

    public function headings(): array
    {
        return ['Category', 'Slug', 'Products', 'Order', 'In the menu', 'Status', 'Page title', 'Page description', 'SEO text'];
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'in_the_menu' => Flag::rule(),
            'status' => Flag::rule(),
            'page_title' => ['nullable', 'string', 'max:255'],
            'page_description' => ['nullable', 'string', 'max:255'],
            'seo_text' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Every row needs a category name.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens.',
            'order.integer' => 'Order is a whole number.',
        ];
    }

    public function save(array $row): void
    {
        $name = (string) $row['category'];
        $names = new UniqueName(Category::class);
        $existing = $this->existing($row, $names);

        if ($names->isTaken($name, $existing)) {
            $this->refuse("Another category is already called \"{$name}\".");
        }

        $attributes = [
            'name' => $name,
            'slug' => $row['slug'] ?? $existing->slug ?? $names->freeSlug($name),
        ];

        if (($row['order'] ?? null) !== null) {
            $attributes['sort_order'] = (int) $row['order'];
        }

        // A blank cell keeps what the category has.
        foreach (['page_title' => 'meta_title', 'page_description' => 'meta_description', 'seo_text' => 'seo_text'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = (string) $row[$cell];
            }
        }

        foreach (['in_the_menu' => 'show_in_menu', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $this->save->handle($existing, $attributes);
    }

    /**
     * The category this row is about; null when it is a new one.
     *
     * @param  array<string, mixed>  $row
     */
    private function existing(array $row, UniqueName $names): ?Category
    {
        if (($row['slug'] ?? null) !== null) {
            return $this->categories->findAnyBySlug((string) $row['slug']);
        }

        $match = $names->find((string) $row['category']);

        return $match instanceof Category ? $match : null;
    }

    /**
     * Stops the import; the transaction around it saves nothing.
     *
     * @throws ValidationException
     */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
