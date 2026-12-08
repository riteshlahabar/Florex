<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Florex\Customers\Support\OtpPolicy;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The verification step.
 *
 * Only the code and an optional name are accepted. The address is read from
 * the session the previous step wrote, not from a form field - a field would
 * let anyone post somebody else's address next to a code they had been
 * emailed themselves.
 */
class VerifyOtpRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        // The admin can change the code's length, so the rule reads it.
        $length = app(OtpPolicy::class)->codeLength();

        return [
            'code' => ['required', 'string', 'digits:'.$length],
            'name' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the code we emailed you.',
            'code.digits' => 'The code is :digits digits.',
            'name.max' => 'Your name cannot be longer than 120 characters.',
        ];
    }

    public function code(): string
    {
        return (string) $this->validated()['code'];
    }

    public function customerName(): ?string
    {
        $name = trim((string) ($this->validated()['name'] ?? ''));

        return $name === '' ? null : $name;
    }
}
