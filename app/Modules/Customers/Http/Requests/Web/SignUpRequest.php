<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

/**
 * The sign-up step: a name and an email address. The address is checked for
 * shape only - ownership is proved by the emailed code.
 */
class SignUpRequest extends SendOtpRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            ...parent::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.min' => 'Please enter your full name.',
            'name.max' => 'Your name cannot be longer than 120 characters.',
            ...parent::messages(),
        ];
    }

    public function customerName(): string
    {
        return trim((string) $this->validated('name'));
    }
}
