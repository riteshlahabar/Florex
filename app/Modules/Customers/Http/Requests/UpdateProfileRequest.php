<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Name and optional email only.
 *
 * The phone number is the identity and changing it means re-verifying through
 * Firebase, so it is deliberately not editable here - sending one is ignored
 * rather than silently applied.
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
            'email' => [
                'nullable',
                'email:rfc,dns',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->user()?->getAuthIdentifier()),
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
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'That email address is already in use.',
            'email.max' => 'Please keep your email under 150 characters.',
        ];
    }
}
