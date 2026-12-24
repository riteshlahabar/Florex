<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Support\OtpPolicy;
use Florex\Customers\Support\SignUpFields;
use Illuminate\Validation\Rule;

/**
 * The code step of sign-in, for the API.
 *
 * The number is accepted here as well as the code, and that is safe only
 * because the pair must match a live row: a code is issued against one number
 * and verified against the same one. Posting somebody else's number gets you
 * their row's attempt counter burned, not their session.
 *
 * The sign-up fields are needed for `mode=signup` and ignored for a customer
 * who already has an account.
 */
class VerifyPhoneOtpRequest extends SendPhoneOtpRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // The admin can change the code's length, so the rule reads it rather
        // than hard-coding six and refusing every code the next day.
        $length = app(OtpPolicy::class)->codeLength();

        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'digits:'.$length],
            'mode' => ['required', Rule::enum(SignInMode::class)],
            ...SignUpFields::rules(['required_if:mode,'.SignInMode::Signup->value]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'code.required' => 'Enter the code we sent on WhatsApp.',
            'code.digits' => 'The code is :digits digits.',
            'mode.required' => 'Say whether this is a login or a sign-up.',
            'mode.enum' => 'Mode must be login or signup.',
            ...SignUpFields::messages(),
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }

    public function mode(): SignInMode
    {
        return SignInMode::from((string) $this->validated('mode'));
    }

    public function signUpDetails(): ?SignUpDetails
    {
        return $this->mode() === SignInMode::Signup ? SignUpDetails::fromInput($this->validated()) : null;
    }
}
