<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\UpdateProfileAction;
use Florex\Customers\Http\Requests\UpdateProfileRequest;
use Florex\Customers\Http\Resources\UserResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's own record.
 *
 * Both endpoints read the authenticated user and never an id from the request,
 * so there is no record here for a caller to point at that is not theirs.
 */
final class ProfileController extends Controller
{
    /**
     * GET /me
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data(new UserResource($user));
    }

    /**
     * PATCH /me
     */
    public function update(UpdateProfileRequest $request, UpdateProfileAction $updateProfile): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $updateProfile->handle(
            user: $user,
            name: (string) $request->validated('name'),
            email: (string) $request->validated('email'),
            details: $request->details(),
        );

        return ApiResponse::data(new UserResource($updated));
    }
}
