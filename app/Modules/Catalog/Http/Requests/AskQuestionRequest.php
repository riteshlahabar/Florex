<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A question about a product, from the website or the app. The field is
 * `question`, not `body`: the review form on the same page owns that name.
 */
class AskQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:4', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question.required' => 'Please write your question.',
            'question.min' => 'Please write at least a few words.',
            'question.max' => 'Please keep your question under 1,000 characters.',
        ];
    }

    public function question(): string
    {
        return trim((string) $this->validated('question'));
    }
}
