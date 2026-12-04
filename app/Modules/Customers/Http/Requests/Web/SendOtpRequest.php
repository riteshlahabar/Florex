<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The phone-entry step. Validating the shape here keeps obviously wrong
 * numbers out of the OTP flow; it proves nothing about ownership of the
 * number, which only the verified Firebase token does.
 */
class SendOtpRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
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
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
        ];
    }

    public function phoneNumber(): string
    {
        return (string) $this->validated()['phone'];
    }
}
