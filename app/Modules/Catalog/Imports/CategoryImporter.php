<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Categories from a sheet, matched on slug.
 *
 * The parent is named, as the export writes it, and must already exist -
 * or appear on an earlier row of the same file. A parent that names the row
 * itself is refused, which is the only cycle a single row can build.
 */
final class CategoryImporter implements RowImporter
{
    public function __construct(private readonly SaveCategoryAction $save) {}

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
        $slug = $row['slug'] ?? Str::slug((string) $row['category']);
        $attributes = ['name' => $row['category'], 'slug' => $slug];

        if (($row['parent'] ?? null) !== null) {
            $parent = Category::query()->where('name', $row['parent'])->first();

            if ($parent === null) {
                throw ValidationException::withMessages([
                    'file' => "The parent category \"{$row['parent']}\" does not exist. Add it first, or put it on an earlier row.",
                ]);
            }

            $attributes['parent_id'] = $parent->id;
        } else {
            $attributes['parent_id'] = null;
        }

        if (($row['order'] ?? null) !== null) {
            $attributes['sort_order'] = (int) $row['order'];
        }

        foreach (['in_the_menu' => 'show_in_menu', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $this->save->handle(Category::query()->where('slug', $slug)->first(), $attributes);
    }
}
