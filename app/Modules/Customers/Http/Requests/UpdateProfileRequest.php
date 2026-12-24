<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Support\SignUpFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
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
    private const array BUSINESS_FIELDS = ['customer_type', 'business_name', 'gstin'];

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
     * The business details, when FLOREX has asked this customer for more
     * information. Null otherwise: they are not editable at any other time.
     */
    public function details(): ?SignUpDetails
    {
        return $this->answersInformationRequest() ? SignUpDetails::fromInput($this->validated()) : null;
    }

    private function answersInformationRequest(): bool
    {
        return $this->user()?->approval_status === ApprovalStatus::InfoRequested;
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
            ...($this->answersInformationRequest() ? Arr::only(SignUpFields::rules(), self::BUSINESS_FIELDS) : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...SignUpFields::messages(),
            'name.required' => 'Please enter your name.',
            'name.min' => 'Please enter at least 2 characters.',
            'name.max' => 'Please keep your name under 100 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Enter a valid email address, like you@example.com.',
            'email.unique' => 'That email address is already on another account.',
        ];
    }
}
