<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Profile edit. Phone is absent on purpose - it identifies the account and
 * changes only through a verified Firebase token, never through a form.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                // Email is optional but must stay unique where given.
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.max' => 'Your name cannot be longer than 120 characters.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'That email address is already in use.',
        ];
    }

    public function customerName(): string
    {
        return (string) $this->validated()['name'];
    }

    public function emailAddress(): ?string
    {
        $email = trim((string) ($this->validated()['email'] ?? ''));

        return $email === '' ? null : $email;
    }
}
