<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Customers\Repositories\DeviceTokenRepository;
use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Contracts\PushSender;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use RuntimeException;

/**
 * FCM push.
 *
 * The data payload mirrors `action`, so a tap that cold-starts the app still
 * routes to the right screen. A customer with no registered handset is a
 * failure on this channel only - the in-app centre row and the SMS are
 * separate jobs and still go out.
 */
class FcmChannel implements NotificationChannelDriver
{
    public function __construct(
        private readonly DeviceTokenRepository $devices,
        private readonly PushSender $push,
    ) {}

    public function channel(): NotificationChannel
    {
        return NotificationChannel::Fcm;
    }

    public function send(NotificationContext $context, RenderedMessage $message): ?string
    {
        $user = $context->recipient->user;

        if ($user === null) {
            throw new RuntimeException('Push needs a customer; operations alerts have no handset.');
        }

        $tokens = $this->devices->tokensForUser((int) $user->getKey());

        if ($tokens === []) {
            throw new RuntimeException('The customer has no registered device.');
        }

        return $this->push->send(
            $tokens,
            $message->subject ?? '',
            $message->body,
            $this->dataPayload($context),
        );
    }

    /**
     * FCM data values must be strings, so the action is flattened rather than
     * nested. The app reads `action_type` and routes on it.
     *
     * @return array<string, string>
     */
    private function dataPayload(NotificationContext $context): array
    {
        $payload = ['event' => $context->event->value];

        foreach ($context->action as $key => $value) {
            if (is_scalar($value)) {
                $payload['action_'.$key] = (string) $value;
            }
        }

        return $payload;
    }
}
