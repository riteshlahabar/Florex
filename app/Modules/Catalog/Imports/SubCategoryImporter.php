<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use Florex\Catalog\Models\Category;

/**
 * Sub-categories from a sheet: the category import, where every row needs a
 * parent and a row may not reach a main category.
 */
final class SubCategoryImporter extends CategoryImporter
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'parent' => ['required', 'string', 'max:120', 'different:category'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'parent.required' => 'Every sub-category needs a parent category.',
        ];
    }

    protected function parentId(?Category $existing, array $row): ?int
    {
        if ($existing !== null && $existing->parent_id === null) {
            $this->refuse("\"{$existing->name}\" is a main category. Change it on the Categories screen.");
        }

        return parent::parentId($existing, $row);
    }
}
