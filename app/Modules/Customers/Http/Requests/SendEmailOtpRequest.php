<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The address step of sign-in.
 *
 * Validating the shape keeps obvious typos out of the mail queue - every
 * refused address is a bounce against FLOREX's sending reputation. It proves
 * nothing about ownership, which only the emailed code does.
 */
class SendEmailOtpRequest extends FormRequest
{
    /**
     * Open to everyone: this is how a customer signs in, and how a new one
     * signs up.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // `rfc,dns` would ask a resolver on every submission; the DNS
            // check belongs to the send attempt, which fails loudly anyway.
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.max' => 'That email address is too long.',
        ];
    }

    public function emailAddress(): string
    {
        return (string) $this->validated('email');
    }
}
