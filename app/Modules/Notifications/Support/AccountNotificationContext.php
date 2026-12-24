<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Customers\Models\User;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * The merge variables of the account templates: `customer_name` and `reason`,
 * the note staff wrote (empty when they wrote none).
 */
final class AccountNotificationContext
{
    public static function for(NotificationEvent $event, User $customer, string $reference, ?string $reason = null): NotificationContext
    {
        return new NotificationContext(
            event: $event,
            recipient: NotificationRecipient::customer($customer),
            variables: [
                'customer_name' => (string) $customer->name,
                'reason' => (string) $reason,
            ],
            action: ['type' => 'account'],
            reference: $reference,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function adminVariables(User $customer): array
    {
        $business = $customer->business_name === null ? '' : ", {$customer->business_name}";

        return [
            'title' => (string) $customer->name,
            'message' => "{$customer->name}{$business} ({$customer->phone}) is waiting for approval. Open Customers > All customers in the admin panel.",
        ];
    }

    private function __construct() {}
}
