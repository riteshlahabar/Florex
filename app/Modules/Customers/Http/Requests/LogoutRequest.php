<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Signing out. The FCM token is optional: a web caller has none, and an app
 * that cannot read its own token must still be able to sign out.
 *
 * When one is sent the device is deregistered too, so a signed-out phone stops
 * receiving that customer's order updates.
 */
class LogoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'device_token' => ['nullable', 'string', 'max:4096'],
        ];
    }

    public function deviceToken(): ?string
    {
        $token = $this->validated('device_token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
