<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Models\User;
use Florex\Notifications\Actions\CountUnreadNotificationsAction;
use Florex\Notifications\Actions\DeleteNotificationAction;
use Florex\Notifications\Actions\ListNotificationsAction;
use Florex\Notifications\Actions\MarkAllNotificationsReadAction;
use Florex\Notifications\Actions\MarkNotificationReadAction;
use Florex\Notifications\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The in-app notification centre.
 *
 * `/notifications/{id}` is an IDOR surface. Every endpoint passes the
 * authenticated customer's id to an Action that looks the row up scoped to
 * them and raises a not-found for anyone else's, so the answer is **404, not
 * 403** - a 403 would confirm the row exists.
 *
 * Nothing here decides what a notification says or when one is created. This
 * controller only reads and tidies a customer's own inbox.
 */
final class NotificationController extends Controller
{
    /**
     * GET /notifications - newest first, paginated.
     *
     * The unread count rides along in `meta` so the app can refresh its badge
     * from the same response rather than issuing a second request.
     */
    public function index(
        Request $request,
        ListNotificationsAction $listNotifications,
        CountUnreadNotificationsAction $countUnread,
    ): JsonResponse {
        $userId = $this->callerId($request);
        $perPage = $request->integer('per_page');

        return ApiResponse::paginated(
            $listNotifications->handle($userId, $perPage > 0 ? $perPage : null),
            NotificationResource::class,
            ['unread_count' => $countUnread->handle($userId)],
        );
    }

    /**
     * GET /notifications/unread-count - the badge.
     */
    public function unreadCount(Request $request, CountUnreadNotificationsAction $countUnread): JsonResponse
    {
        return ApiResponse::data(['unread_count' => $countUnread->handle($this->callerId($request))]);
    }

    /**
     * POST /notifications/{id}/read
     */
    public function read(Request $request, string $notification, MarkNotificationReadAction $markRead): JsonResponse
    {
        return ApiResponse::data(
            new NotificationResource($markRead->handle($notification, $this->callerId($request))),
        );
    }

    /**
     * POST /notifications/read-all
     *
     * Reports how many rows were still unread, so a client holding a stale
     * count can reconcile it without re-listing.
     */
    public function readAll(Request $request, MarkAllNotificationsReadAction $markAllRead): JsonResponse
    {
        return ApiResponse::data(['marked_read' => $markAllRead->handle($this->callerId($request))]);
    }

    /**
     * DELETE /notifications/{id} - dismiss.
     */
    public function destroy(Request $request, string $notification, DeleteNotificationAction $delete): JsonResponse
    {
        $delete->handle($notification, $this->callerId($request));

        return ApiResponse::ok();
    }

    private function callerId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) $user->getAuthIdentifier();
    }
}
