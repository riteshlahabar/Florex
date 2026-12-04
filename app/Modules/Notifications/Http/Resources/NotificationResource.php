<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Resources;

use App\Support\Dates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * One row of the in-app notification centre.
 *
 * `action` is what lets the app deep-link from a notification into the order
 * screen, and it mirrors the FCM data payload so a tap routes identically
 * whether it came from a push or from this list.
 *
 * `created_at` is given twice on purpose: `dd-mm-yyyy HH:mm` in IST to show,
 * and an ISO value to sort on, so the client never parses or shifts a timezone.
 *
 * @mixin DatabaseNotification
 */
final class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $data */
        $data = is_array($this->data) ? $this->data : [];

        return [
            'id' => (string) $this->id,
            'event' => (string) ($data['event'] ?? $this->type),
            'title' => (string) ($data['title'] ?? ''),
            'body' => (string) ($data['body'] ?? ''),
            'action' => is_array($data['action'] ?? null) ? $data['action'] : [],
            'is_read' => $this->read_at !== null,
            'read_at' => Dates::dateTime($this->read_at),
            'created_at' => Dates::dateTime($this->created_at),
            'created_at_iso' => $this->created_at?->toIso8601String(),
        ];
    }
}
