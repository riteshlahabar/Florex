<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\DeleteAccountAction;
use Florex\Customers\Actions\SendAccountDeletionCodeAction;
use Florex\Customers\Http\Requests\DeleteAccountRequest;
use Florex\Customers\Models\User;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer deletes their own account, in two steps. Like
 * ProfileController it takes no id, so there is no other account to point at.
 */
final class AccountDeletionController extends Controller
{
    /**
     * POST /me/deletion/code
     */
    public function sendCode(Request $request, SendAccountDeletionCodeAction $sendCode, OtpPolicy $policy): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data([
            'resend_in' => $sendCode->handle($user, $request->ip()),
            'expires_in_minutes' => $policy->ttlMinutes(),
            'code_length' => $policy->codeLength(),
        ]);
    }

    /**
     * POST /me/deletion
     *
     * Every token of the account, this one included, is dead when it answers.
     */
    public function store(DeleteAccountRequest $request, DeleteAccountAction $deleteAccount): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deleteAccount->handle($user, $request->code());

        return ApiResponse::ok();
    }
}
