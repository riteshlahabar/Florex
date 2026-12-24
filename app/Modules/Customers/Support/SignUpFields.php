<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Customers\Enums\CustomerType;
use Illuminate\Validation\Rule;

/**
 * The sign-up fields' rules and messages, shared by the website's sign-up form,
 * its code screen and the API, so the three cannot ask for different things.
 *
 * Whether the email is already on another account is not checked here: saying so
 * before the code is verified would let anyone ask which addresses are
 * customers. FindOrCreateUserAction checks it afterwards.
 */
final class SignUpFields
{
    /** 2-digit state, 10-character PAN, entity digit, Z, check character. */
    private const string GSTIN = '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i';

    /**
     * @param  array<int, mixed>  $when  `required`, or the condition that makes the fields required
     * @return array<string, array<int, mixed>>
     */
    public static function rules(array $when = ['required']): array
    {
        return [
            'name' => [...$when, 'nullable', 'string', 'min:2', 'max:100'],
            'email' => [...$when, 'nullable', 'string', 'email:rfc', 'max:255'],
            'customer_type' => [...$when, 'nullable', Rule::enum(CustomerType::class)],
            'business_name' => ['nullable', 'required_if:customer_type,'.CustomerType::Business->value, 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'regex:'.self::GSTIN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $messages = [
            'name.min' => 'Please enter your full name.',
            'name.max' => 'Please keep your name under 100 characters.',
            'email.email' => 'Enter a valid email address, like you@example.com.',
            'email.max' => 'That email address is too long.',
            'customer_type.enum' => 'Choose Individual or Business.',
            'business_name.required_if' => 'Please enter your business name.',
            'business_name.max' => 'Please keep the business name under 150 characters.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN, or leave it empty.',
        ];

        foreach (['required', 'required_if'] as $rule) {
            $messages["name.{$rule}"] = 'Please enter your name.';
            $messages["email.{$rule}"] = 'Please enter your email address.';
            $messages["customer_type.{$rule}"] = 'Choose Individual or Business.';
        }

        return $messages;
    }

    private function __construct() {}
}
