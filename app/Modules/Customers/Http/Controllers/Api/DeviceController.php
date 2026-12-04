<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use App\Support\Api\ErrorCode;
use Florex\Customers\Actions\DeregisterDeviceTokenAction;
use Florex\Customers\Actions\RegisterDeviceTokenAction;
use Florex\Customers\Http\Requests\RegisterDeviceRequest;
use Florex\Customers\Http\Resources\DeviceTokenResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FCM device registration.
 *
 * Both endpoints act on the authenticated customer, never on an id or a user
 * from the request. The token in the URL is matched against the caller inside
 * the Action, so one customer cannot deregister another's device.
 */
final class DeviceController extends Controller
{
    /**
     * POST /devices
     *
     * Upserts on the token, so a device that changed hands is reassigned
     * rather than left delivering one customer's order updates to another's
     * phone.
     */
    public function store(RegisterDeviceRequest $request, RegisterDeviceTokenAction $registerDevice): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $device = $registerDevice->handle(
            userId: (int) $user->getAuthIdentifier(),
            token: $request->deviceToken(),
            platform: $request->platform(),
            appVersion: $request->appVersion(),
        );

        return ApiResponse::created(new DeviceTokenResource($device));
    }

    /**
     * DELETE /devices/{token}
     *
     * The 404 message is the same whether the token never existed or belonged
     * to somebody else - distinguishing them would let a caller probe for other
     * people's device tokens.
     */
    public function destroy(
        Request $request,
        string $token,
        DeregisterDeviceTokenAction $deregisterDevice,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $removed = $deregisterDevice->handle((int) $user->getAuthIdentifier(), $token);

        if (! $removed) {
            return ApiResponse::error(
                ErrorCode::NOT_FOUND,
                'That device is not registered.',
                status: Response::HTTP_NOT_FOUND,
            );
        }

        return ApiResponse::ok();
    }
}
