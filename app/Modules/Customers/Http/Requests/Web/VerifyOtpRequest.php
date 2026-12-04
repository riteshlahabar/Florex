<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The verification step.
 *
 * What is validated is the Firebase ID token the browser obtained after the
 * customer entered the OTP - not the OTP, and emphatically not a phone
 * number. The phone is read from the token's verified claims, so no field
 * here can be used to claim someone else's number.
 */
class VerifyOtpRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'firebase_token' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'firebase_token.required' => 'Enter the one-time password sent to your mobile number.',
            'name.max' => 'Your name cannot be longer than 120 characters.',
        ];
    }

    public function firebaseToken(): string
    {
        return (string) $this->validated()['firebase_token'];
    }

    public function customerName(): ?string
    {
        $name = trim((string) ($this->validated()['name'] ?? ''));

        return $name === '' ? null : $name;
    }
}
