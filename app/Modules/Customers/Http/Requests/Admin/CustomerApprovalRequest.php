<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Admin;

use Florex\Customers\Enums\ApprovalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A staff decision on a customer. The note goes to the customer, so asking for
 * information without saying what is refused.
 */
final class CustomerApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('customers.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'approval_status' => ['required', Rule::enum(ApprovalStatus::class)],
            'approval_note' => ['nullable', 'required_if:approval_status,'.ApprovalStatus::InfoRequested->value, 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'approval_status.required' => 'Choose what to do with this account.',
            'approval_status.enum' => 'Choose what to do with this account.',
            'approval_note.required_if' => 'Write what information you need from the customer.',
            'approval_note.max' => 'Please keep the message under 500 characters.',
        ];
    }

    public function status(): ApprovalStatus
    {
        return ApprovalStatus::from((string) $this->validated('approval_status'));
    }

    public function note(): ?string
    {
        $note = trim((string) $this->validated('approval_note'));

        return $note === '' ? null : $note;
    }
}
