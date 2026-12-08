<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Profile edit. The email address is absent on purpose - it identifies the
 * account, and moving an account to a new address means proving ownership of
 * that address with a code sent to it, never a form field.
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
            'phone' => [
                'nullable',
                'string',
                'regex:/^[6-9]\d{9}$/',
                // Optional, but unique where given: two accounts on one number
                // makes a delivery contact ambiguous.
                Rule::unique('users', 'phone')->ignore($this->user()->id),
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
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'phone.unique' => 'That mobile number is already on another account.',
        ];
    }

    public function customerName(): string
    {
        return (string) $this->validated()['name'];
    }

    public function phoneNumber(): ?string
    {
        $phone = trim((string) ($this->validated()['phone'] ?? ''));

        return $phone === '' ? null : $phone;
    }
}
