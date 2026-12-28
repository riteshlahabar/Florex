<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Http\Requests\SendPhoneOtpRequest;
use Florex\Customers\Support\SignUpFields;

/**
 * The website's sign-up form: the customer's details and the mobile number the
 * code goes to.
 */
class SignUpRequest extends SendPhoneOtpRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [...SignUpFields::rules(), 'promotional_email' => ['sometimes', 'boolean'], ...parent::rules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...SignUpFields::messages(), ...parent::messages()];
    }

    public function signUpDetails(): SignUpDetails
    {
        return SignUpDetails::fromInput($this->validated());
    }
}
