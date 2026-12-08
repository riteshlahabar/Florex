<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Name and optional contact number only.
 *
 * The email address is the identity and moving an account to a new address
 * means proving ownership of that address, so it is deliberately not editable
 * here - sending one is ignored rather than silently applied.
 *
 * The number is unique where given: two accounts claiming one mobile number
 * makes an order's delivery contact ambiguous.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * The route is behind auth:sanctum and a customer may only ever edit
     * themselves - the controller reads the authenticated user, never an id
     * from the request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => [
                'nullable',
                'string',
                'regex:/^[6-9]\d{9}$/',
                Rule::unique('users', 'phone')->ignore($this->user()?->getAuthIdentifier()),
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
            'name.min' => 'Please enter at least 2 characters.',
            'name.max' => 'Please keep your name under 100 characters.',
            'phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'phone.unique' => 'That mobile number is already on another account.',
        ];
    }

    public function phoneNumber(): ?string
    {
        $phone = trim((string) ($this->validated('phone') ?? ''));

        return $phone === '' ? null : $phone;
    }
}
