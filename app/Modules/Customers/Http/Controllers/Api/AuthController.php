<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\DeregisterDeviceTokenAction;
use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Actions\SendEmailOtpAction;
use Florex\Customers\Actions\VerifyEmailOtpAction;
use Florex\Customers\Http\Requests\LogoutRequest;
use Florex\Customers\Http\Requests\SendEmailOtpRequest;
use Florex\Customers\Http\Requests\VerifyEmailOtpRequest;
use Florex\Customers\Http\Resources\SessionResource;
use Florex\Customers\Models\User;
use Florex\Customers\Services\AccessTokenIssuer;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Email one-time code exchanged for a Sanctum token. No passwords anywhere.
 *
 * Two steps: ask for a code, then verify it. The address the session is issued
 * for is the one the *verified* code was issued against - the request body's
 * address is only ever used to find that code. See
 * docs/03-api/authentication.md.
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly AccessTokenIssuer $tokens,
    ) {}

    /**
     * POST /auth/otp/send
     *
     * Answers the same way whether or not the address has an account: a
     * different answer would tell a caller which addresses are customers, and
     * a first-time customer is signed up by this same flow anyway.
     */
    public function sendOtp(
        SendEmailOtpRequest $request,
        SendEmailOtpAction $sendOtp,
        OtpPolicy $policy,
    ): JsonResponse {
        $resendIn = $sendOtp->handle($request->emailAddress(), $request->ip());

        return ApiResponse::data([
            'resend_in' => $resendIn,
            'expires_in_minutes' => $policy->ttlMinutes(),
            'code_length' => $policy->codeLength(),
        ]);
    }

    /**
     * POST /auth/otp/verify
     *
     * The Action returns the address the code proves ownership of, and that
     * return value - never the request field - is what identifies the customer.
     * A disabled account and the last_login_at stamp are both handled inside
     * FindOrCreateUserAction.
     */
    public function verifyOtp(
        VerifyEmailOtpRequest $request,
        VerifyEmailOtpAction $verifyOtp,
        FindOrCreateUserAction $findOrCreateUser,
    ): JsonResponse {
        $verifiedEmail = $verifyOtp->handle($request->emailAddress(), $request->code());

        $user = $findOrCreateUser->handle(
            email: $verifiedEmail,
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
