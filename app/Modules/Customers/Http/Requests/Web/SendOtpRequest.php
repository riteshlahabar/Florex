<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The address-entry step. Validating the shape here keeps obvious typos out of
 * the mail queue - every refused address is a bounce against FLOREX's sending
 * reputation. It proves nothing about ownership of the address, which only the
 * emailed code does.
 */
class SendOtpRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * Field-specific messages, per the project form standard.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Enter a valid email address, like you@example.com.',
            'email.max' => 'That email address is too long.',
        ];
    }

    public function emailAddress(): string
    {
        return (string) $this->validated()['email'];
    }
}
