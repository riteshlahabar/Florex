<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One FAQ. Answers are plain text - the FAQ page escapes them.
 */
class FaqRequest extends FormRequest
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
            'category' => ['required', 'string', 'max:120'],
            'question' => ['required', 'string', 'min:5', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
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
            'category.required' => 'Choose or type a group, e.g. Delivery.',
            'question.required' => 'Please enter the question.',
            'question.min' => 'The question looks too short.',
            'answer.required' => 'Please enter the answer.',
            'sort_order.integer' => 'Order is a whole number.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function faqAttributes(): array
    {
        return [
            'category' => trim((string) $this->validated('category')),
            'question' => trim((string) $this->validated('question')),
            'answer' => trim((string) $this->validated('answer')),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
