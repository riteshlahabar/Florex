<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A staff note on an order. The customer never sees it.
 */
class StoreOrderNoteRequest extends FormRequest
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
        return [
            'internal_note' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'internal_note.required' => 'Write the note first.',
            'internal_note.max' => 'Keep the note under 1000 characters.',
        ];
    }

    public function body(): string
    {
        return trim((string) $this->validated('internal_note'));
    }
}
