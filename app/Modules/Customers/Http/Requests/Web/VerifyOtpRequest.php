<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Support\OtpPolicy;
use Florex\Customers\Support\PendingSignIn;
use Florex\Customers\Support\SignUpFields;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The website's code screen.
 *
 * The mobile number is read from the session the previous step wrote, not from
 * a form field - a field would let anyone post somebody else's number next to a
 * code they had been sent themselves. The sign-up fields are accepted only when
 * the screen is showing them.
 */
class VerifyOtpRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // The admin can change the code's length, so the rule reads it.
        $length = app(OtpPolicy::class)->codeLength();

        return [
            'code' => ['required', 'string', 'digits:'.$length],
            ...($this->asksForDetails() ? [...SignUpFields::rules(), 'promotional_email' => ['sometimes', 'boolean']] : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the code we sent on WhatsApp.',
            'code.digits' => 'The code is :digits digits.',
            ...SignUpFields::messages(),
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }

    public function signUpDetails(): ?SignUpDetails
    {
        return $this->asksForDetails() ? SignUpDetails::fromInput($this->validated()) : null;
    }

    /**
     * The offers box: on this screen when it shows the sign-up fields, otherwise
     * as it was on the sign-up form.
     */
    public function wantsOffers(): bool
    {
        return $this->asksForDetails()
            ? $this->boolean('promotional_email')
            : (new PendingSignIn($this->session()))->wantsOffers();
    }

    private function asksForDetails(): bool
    {
        return (new PendingSignIn($this->session()))->asksForDetails();
    }
}
