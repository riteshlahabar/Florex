<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\DeregisterDeviceTokenAction;
use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Http\Requests\FirebaseLoginRequest;
use Florex\Customers\Http\Requests\LogoutRequest;
use Florex\Customers\Http\Resources\SessionResource;
use Florex\Customers\Models\User;
use Florex\Customers\Services\AccessTokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Firebase phone OTP exchanged for a Sanctum token. No passwords anywhere.
 *
 * FLOREX never generates or sends an OTP - Firebase does that, and this
 * controller's whole job is to prove the resulting token is genuine and hand
 * back a session. See docs/03-api/authentication.md.
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly AccessTokenIssuer $tokens,
    ) {}

    /**
     * POST /auth/firebase
     *
     * The verifier is injected per-method rather than into the constructor on
     * purpose: it is bound lazily and throws while the Firebase credential is
     * absent, and resolving it here would break refresh and logout too.
     */
    public function firebase(
        FirebaseLoginRequest $request,
        VerifiesFirebaseTokens $verifier,
        FindOrCreateUserAction $findOrCreateUser,
    ): JsonResponse {
        // Signature, audience, issuer and expiry, against Google's keys.
        $verified = $verifier->verify($request->idToken());

        // Both values come from the verified claims. A disabled account and the
        // last_login_at stamp are both handled inside the Action.
        $user = $findOrCreateUser->handle(
            firebaseUid: $verified->uid,
            phone: $verified->phone,
            name: $request->customerName(),
        );

        return ApiResponse::created($this->session($user));
    }

    /**
     * POST /auth/refresh
     *
     * Rotates the token the request arrived with. The replacement is issued
     * before the old one is deleted, so a failure here cannot sign a customer
     * out of a working session.
     */
    public function refresh(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $issued = $this->tokens->rotate($user, $this->currentToken($request));

        return ApiResponse::data($this->sessionFrom($user, $issued));
    }

    /**
     * POST /auth/logout
     *
     * Revokes only the token that made the request - signing out on a phone
     * must not sign the same customer out on the web.
     *
     * When the caller sends its FCM token, that device is deregistered in the
     * same breath. Otherwise a signed-out phone would keep receiving the
     * customer's order updates.
     */
    public function logout(LogoutRequest $request, DeregisterDeviceTokenAction $deregisterDevice): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->tokens->revoke($this->currentToken($request));

        $deviceToken = $request->deviceToken();

        if ($deviceToken !== null) {
            // Scoped to this customer inside the Action; a token that is not
            // theirs simply removes nothing.
            $deregisterDevice->handle((int) $user->getAuthIdentifier(), $deviceToken);
        }

        return ApiResponse::ok();
    }

    private function session(User $user): SessionResource
    {
        return $this->sessionFrom($user, $this->tokens->issue($user));
    }

    /**
     * @param  array{token: string, expires_at: Carbon}  $issued
     */
    private function sessionFrom(User $user, array $issued): SessionResource
    {
        return new SessionResource([
            'user' => $user,
            'token' => $issued['token'],
            'expires_at' => $issued['expires_at'],
        ]);
    }

    /**
     * The access token behind this request, when it is a real stored token.
     * A session-cookie caller carries a TransientToken, which has nothing to
     * rotate or revoke.
     */
    private function currentToken(Request $request): ?PersonalAccessToken
    {
        $token = $request->user()?->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token : null;
    }
}
