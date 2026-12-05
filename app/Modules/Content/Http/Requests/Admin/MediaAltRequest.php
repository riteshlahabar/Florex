<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The description of a library image - what a screen reader says for it.
 */
class MediaAltRequest extends FormRequest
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
        return ['alt' => ['nullable', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['alt.max' => 'Keep the description under 255 characters.'];
    }

    public function altText(): ?string
    {
        $alt = trim((string) $this->validated('alt'));

        return $alt === '' ? null : $alt;
    }
}
