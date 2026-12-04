<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The PIN arrives as a route segment, so it is merged into the validation data
 * rather than read raw - a six-digit check belongs in one place, and an
 * unvalidated segment would reach the repository as a query value.
 */
class CheckPincodeRequest extends FormRequest
{
    /**
     * Serviceability is a public question - a customer must be able to ask it
     * before signing in.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['pincode' => $this->route('pincode')]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Indian PIN codes are six digits and never start with zero.
            'pincode' => ['required', 'digits:6', 'regex:/^[1-9][0-9]{5}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pincode.required' => 'Please enter a PIN code.',
            'pincode.digits' => 'A PIN code is 6 digits.',
            'pincode.regex' => 'Please enter a valid Indian PIN code.',
        ];
    }

    public function pincode(): string
    {
        return (string) $this->validated('pincode');
    }
}
