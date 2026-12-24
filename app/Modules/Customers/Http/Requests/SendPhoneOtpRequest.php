<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The mobile-number step of sign-in, for the website and the API. It proves
 * nothing about who owns the number, which only the code does.
 */
class SendPhoneOtpRequest extends FormRequest
{
    /**
     * Open to everyone: this is how a customer signs in, and how a new one
     * signs up.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => MobileNumber::normalise($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:'.MobileNumber::PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
        ];
    }

    public function phoneNumber(): string
    {
        return (string) $this->validated('phone');
    }
}
