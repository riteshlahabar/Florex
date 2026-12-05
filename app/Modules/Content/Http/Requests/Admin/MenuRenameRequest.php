<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A menu's name - shown as the footer column heading.
 */
class MenuRenameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:60']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.required' => 'A menu needs a name - it is the footer column heading.'];
    }

    public function menuName(): string
    {
        return trim((string) $this->validated('name'));
    }
}
