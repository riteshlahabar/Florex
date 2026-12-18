<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Admin\UniqueName;
use Florex\Catalog\Data\CategoryNames;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Validation\Rule;

/**
 * A sub-category: a category with a required parent, which must be one the
 * form offers (CategoryRepository::parentOptions()). Its name is unique within
 * that parent: Roses and Lilies may each have a "Red".
 */
class SubCategoryRequest extends CategoryRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'parent_id' => [
                'required', 'integer',
                Rule::in(array_keys(app(CategoryRepository::class)->parentOptions($this->category()))),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'name.required' => 'Please name the sub-category.',
            'parent_id.required' => 'Please choose a parent category.',
            'parent_id.integer' => 'Please choose a parent category.',
            'parent_id.in' => 'Please choose one of the main categories as the parent.',
        ];
    }

    public function categoryAttributes(): array
    {
        return [
            ...parent::categoryAttributes(),
            'parent_id' => (int) $this->validated('parent_id'),
        ];
    }

    protected function names(): UniqueName
    {
        $parent = $this->input('parent_id');

        return CategoryNames::under(is_numeric($parent) ? (int) $parent : 0);
    }

    protected function nameTaken(): string
    {
        return 'Another sub-category of this parent, or a main category, already has that name.';
    }

    protected function routeParameter(): string
    {
        return 'subCategory';
    }
}
