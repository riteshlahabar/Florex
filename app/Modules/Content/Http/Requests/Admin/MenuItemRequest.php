<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Rules\SafeLink;
use Florex\Content\Enums\MenuIcon;
use Florex\Content\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A menu item. The parent must be a top-level item **of the same menu** -
 * a footer link parented under a header item would vanish from both.
 */
class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'parent_id' => $this->input('parent_id') === '' ? null : $this->input('parent_id'),
            'icon' => $this->input('icon') === '' ? null : $this->input('icon'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $menuId = $item instanceof MenuItem ? $item->menu_id : (int) $this->input('menu_id');

        return [
            'menu_id' => $item instanceof MenuItem ? ['prohibited'] : ['required', 'integer', 'exists:menus,id'],
            'label' => ['required', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255', new SafeLink],
            'icon' => ['nullable', Rule::enum(MenuIcon::class)],
            'parent_id' => ['nullable', 'integer',
                Rule::exists('menu_items', 'id')->where('menu_id', $menuId)->whereNull('parent_id'),
                Rule::notIn($item instanceof MenuItem ? [$item->id] : [])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'menu_id.required' => 'Choose which menu this goes in.',
            'label.required' => 'Please enter the link text.',
            'url.required' => 'Please enter where the link goes, e.g. /shop.',
            'icon.enum' => 'Choose an icon from the list.',
            'parent_id.exists' => 'The parent must be a top-level item in the same menu.',
            'parent_id.not_in' => 'An item cannot sit under itself.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        $attributes = [
            'label' => trim((string) $this->validated('label')),
            'url' => trim((string) $this->validated('url')),
            'icon' => $this->validated('icon'),
            'parent_id' => $this->validated('parent_id') !== null ? (int) $this->validated('parent_id') : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];

        if (! $this->route('item') instanceof MenuItem) {
            $attributes['menu_id'] = (int) $this->validated('menu_id');
        }

        return $attributes;
    }
}
