<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Models\User;
use Florex\Notifications\Actions\GetNotificationPreferencesAction;
use Florex\Notifications\Actions\UpdateNotificationPreferencesAction;
use Florex\Notifications\Http\Requests\UpdatePreferencesRequest;
use Florex\Notifications\Http\Resources\NotificationPreferenceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Promotional opt-ins.
 *
 * Only ever the caller's own: the customer id comes from the token, never from
 * the request, so there is no id to tamper with and no IDOR surface here.
 */
final class NotificationPreferenceController extends Controller
{
    /**
     * GET /notifications/preferences
     */
    public function show(Request $request, GetNotificationPreferencesAction $getPreferences): JsonResponse
    {
        return ApiResponse::data(
            new NotificationPreferenceResource($getPreferences->handle($this->callerId($request))),
        );
    }

    /**
     * PATCH /notifications/preferences
     *
     * Partial by design - only the toggles that were sent change. Transactional
     * notifications are not represented and cannot be switched off.
     */
    public function update(
        UpdatePreferencesRequest $request,
        UpdateNotificationPreferencesAction $updatePreferences,
    ): JsonResponse {
        $preferences = $updatePreferences->handle(
            $this->callerId($request),
            $request->optIns(),
        );

        return ApiResponse::data(new NotificationPreferenceResource($preferences));
    }

    private function callerId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) $user->getAuthIdentifier();
    }
}
