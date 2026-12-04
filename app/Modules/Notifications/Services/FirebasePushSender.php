<?php

declare(strict_types=1);

namespace Florex\Notifications\Services;

use Florex\Notifications\Contracts\PushSender;
use Florex\Notifications\Repositories\PushTokenRepository;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use RuntimeException;

/**
 * Real FCM delivery, multicast to every handset the customer has registered.
 *
 * Two behaviours matter here. Tokens FCM reports as unknown or invalid are
 * **deleted**: a handset that was wiped or reinstalled keeps its row forever
 * otherwise, and every later send to that customer reports a failure that is
 * not one. And a partial failure is still a success - if one of three phones
 * accepted the push, the customer was told.
 */
class FirebasePushSender implements PushSender
{
    public function __construct(
        private readonly Messaging $messaging,
        private readonly PushTokenRepository $tokens,
    ) {}

    /**
     * @param  array<int, string>  $tokens
     * @param  array<string, string>  $data
     */
    public function send(array $tokens, string $title, string $body, array $data = []): ?string
    {
        $message = CloudMessage::new()
            ->withNotification(Notification::create($title, $body))
            ->withData($data);

        $report = $this->messaging->sendMulticast($message, $tokens);

        foreach ([...$report->unknownTokens(), ...$report->invalidTokens()] as $dead) {
            $this->tokens->forget($dead);
        }

        if ($report->successes()->count() === 0) {
            throw new RuntimeException('FCM rejected the push for every registered device.');
        }

        return null;
    }
}
