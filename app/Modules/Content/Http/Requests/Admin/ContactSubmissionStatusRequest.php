<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use Florex\Content\Enums\ContactSubmissionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ContactSubmissionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ContactSubmissionStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Choose what state this message is in.',
            'status.enum' => 'Choose New, In progress or Closed.',
        ];
    }

    public function newStatus(): ContactSubmissionStatus
    {
        return ContactSubmissionStatus::from((string) $this->validated('status'));
    }
}
