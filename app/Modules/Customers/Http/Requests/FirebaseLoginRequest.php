<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The OTP exchange.
 *
 * Note what is NOT accepted here: a phone number. The phone is read from the
 * verified token claims, because a client-supplied phone field would let anyone
 * post somebody else's number and receive a valid session.
 *
 * `name` is accepted only because a first-time customer has no row yet to read
 * one from; for a returning customer the Action ignores it.
 */
class FirebaseLoginRequest extends FormRequest
{
    /**
     * Sign-in is open to everyone - the token itself is the authorization.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string', 'min:32', 'max:4096'],
            'name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_token.required' => 'The sign-in could not be completed. Please request a new code.',
            'id_token.min' => 'That sign-in token is not valid. Please request a new code.',
            'id_token.max' => 'That sign-in token is not valid. Please request a new code.',
            'name.max' => 'Please keep your name under 100 characters.',
        ];
    }

    public function idToken(): string
    {
        return (string) $this->validated('id_token');
    }

    public function customerName(): ?string
    {
        $name = $this->validated('name');

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }
}
