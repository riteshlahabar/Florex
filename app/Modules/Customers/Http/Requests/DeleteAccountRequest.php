<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Support\OtpPolicy;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the code. Which account is deleted, and which number the code was sent
 * to, come from the token, never from here.
 */
class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'digits:'.app(OtpPolicy::class)->codeLength()]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the code we sent on WhatsApp.',
            'code.digits' => 'The code is :digits digits.',
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
