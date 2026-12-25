<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use Florex\Admin\Enums\AdminAbility;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FLOREX's answer to a question. A blank answer removes the one there is;
 * `publish` is the second button of the form.
 */
class AnswerQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(AdminAbility::AnswerQuestions->value) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'answer' => ['nullable', 'string', 'max:2000'],
            'publish' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer.max' => 'Please keep the answer under 2,000 characters.',
        ];
    }

    public function answer(): ?string
    {
        $answer = $this->validated('answer');

        return is_string($answer) && trim($answer) !== '' ? trim($answer) : null;
    }

    public function wantsPublishing(): bool
    {
        return $this->boolean('publish');
    }
}
