<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Name and email address, for the website and the API.
 *
 * The mobile number is the identity and moving an account to a new number
 * means proving ownership of that number, so it is deliberately not editable
 * here - sending one is ignored rather than silently applied.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * A customer may only ever edit themselves - the controllers read the
     * authenticated user, never an id from the request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->getAuthIdentifier())],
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
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Enter a valid email address, like you@example.com.',
            'email.unique' => 'That email address is already on another account.',
        ];
    }
}
