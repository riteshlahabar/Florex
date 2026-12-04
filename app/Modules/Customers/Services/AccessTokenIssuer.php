<?php

declare(strict_types=1);

namespace Florex\Customers\Services;

use Florex\Customers\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Issues, rotates and revokes the API access token.
 *
 * Sanctum tokens never expire by default, which is wrong for a mobile app - a
 * stolen token would stay valid forever. Every token issued here carries an
 * expiry and the client rotates it through POST /auth/refresh.
 */
final readonly class AccessTokenIssuer
{
    /**
     * A fresh token for a signed-in customer.
     *
     * @return array{token: string, expires_at: Carbon}
     */
    public function issue(User $user): array
    {
        $expiresAt = $this->expiry();

        $token = $user->createToken(
            name: (string) config('api.token.name', 'florex-app'),
            expiresAt: $expiresAt,
        );

        return [
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Rotate: issue the replacement, then delete the token that asked for it.
     *
     * In that order - if issuing fails the caller still holds a working token
     * rather than being signed out by a failed refresh.
     *
     * @return array{token: string, expires_at: Carbon}
     */
    public function rotate(User $user, ?PersonalAccessToken $current): array
    {
        $issued = $this->issue($user);

        $current?->delete();

        return $issued;
    }

    /**
     * Revoke just the token that made the request, never all of them - a
     * customer signing out on their phone must stay signed in on the web.
     */
    public function revoke(?PersonalAccessToken $current): void
    {
        $current?->delete();
    }

    private function expiry(): Carbon
    {
        $minutes = (int) config('api.token.expiry_minutes', 60 * 24 * 30);

        return Carbon::now()->addMinutes(max(1, $minutes));
    }
}
