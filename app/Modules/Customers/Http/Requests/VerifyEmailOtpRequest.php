<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The code step of sign-in.
 *
 * The address is accepted here as well as the code, and that is safe only
 * because the pair must match a live row: a code is issued against one address
 * and verified against the same one. Posting somebody else's address gets you
 * their row's attempt counter burned, not their session.
 *
 * `name` is accepted because a first-time customer has no row to read one
 * from. For a returning customer who already has a name it is ignored.
 */
class VerifyEmailOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        // The admin can change the code's length, so the rule reads it rather
        // than hard-coding six and refusing every code the next day.
        $length = app(OtpPolicy::class)->codeLength();

        return [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'code' => ['required', 'string', 'digits:'.$length],
            'mode' => ['required', Rule::enum(SignInMode::class)],
            // Sign-up needs a name; login never uses one.
            'name' => ['nullable', 'required_if:mode,signup', 'string', 'max:120'],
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
            'code.required' => 'Enter the code we emailed you.',
            'code.digits' => 'The code is :digits digits.',
            'mode.required' => 'Say whether this is a login or a sign-up.',
            'mode.enum' => 'Mode must be login or signup.',
            'name.required_if' => 'Please enter your name.',
            'name.max' => 'Your name cannot be longer than 120 characters.',
        ];
    }

    public function emailAddress(): string
    {
        return (string) $this->validated('email');
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }

    public function mode(): SignInMode
    {
        return SignInMode::from((string) $this->validated('mode'));
    }

    public function customerName(): ?string
    {
        $name = trim((string) ($this->validated('name') ?? ''));

        return $name === '' ? null : $name;
    }
}
