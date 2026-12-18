<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\RemoveCustomerAvatarAction;
use Florex\Customers\Actions\UpdateCustomerAvatarAction;
use Florex\Customers\Http\Requests\UpdateAvatarRequest;
use Florex\Customers\Http\Resources\UserResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's profile photo.
 *
 * Both endpoints act on the authenticated user and never on an id from the
 * request, so no caller can change another customer's photo. Both answer with
 * the same user resource as GET /me.
 */
final class AvatarController extends Controller
{
    /**
     * POST /me/avatar (multipart, field `photo`)
     */
    public function store(UpdateAvatarRequest $request, UpdateCustomerAvatarAction $updateAvatar): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data(new UserResource($updateAvatar->handle($user, $request->photo())));
    }

    /**
     * DELETE /me/avatar
     */
    public function destroy(Request $request, RemoveCustomerAvatarAction $removeAvatar): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data(new UserResource($removeAvatar->handle($user)));
    }
}
