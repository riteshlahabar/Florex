<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Florex\Customers\Enums\DevicePlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registering a device for push.
 *
 * The customer is never taken from the request - the Action is given the
 * authenticated user's id, so a caller cannot register a device against
 * somebody else's account and receive their order updates.
 */
class RegisterDeviceRequest extends FormRequest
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
        return [
            'token' => ['required', 'string', 'min:32', 'max:4096'],
            'platform' => ['required', Rule::enum(DevicePlatform::class)],
            'app_version' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'A device token is required to receive notifications.',
            'platform.required' => 'Please say which platform this device is.',
            'platform.Illuminate\Validation\Rules\Enum' => 'That is not a supported platform.',
        ];
    }

    public function deviceToken(): string
    {
        return (string) $this->validated('token');
    }

    public function platform(): DevicePlatform
    {
        return DevicePlatform::from((string) $this->validated('platform'));
    }

    public function appVersion(): ?string
    {
        $version = $this->validated('app_version');

        return is_string($version) && $version !== '' ? $version : null;
    }
}
