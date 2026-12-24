<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use Florex\Notifications\Enums\NotificationEvent;

/**
 * The seeded wording about a customer's account. Variables come from
 * AccountNotificationContext.
 */
final class AccountTemplateCopy
{
    /**
     * @return array<string, array{subject: string, body: string}>
     */
    public static function all(): array
    {
        return [
            NotificationEvent::AccountRegistered->value => [
                'subject' => 'Welcome to FLOREX',
                'body' => "Thank you for registering, {{ customer_name }}.\n\nFLOREX is checking your account. You will see prices and can order as soon as it is approved, and we will tell you then.",
            ],
            NotificationEvent::AccountApproved->value => [
                'subject' => 'Your FLOREX account is approved',
                'body' => "Good news, {{ customer_name }}. Your FLOREX account is approved.\n\nYou can now see prices and place orders.",
            ],
            NotificationEvent::AccountRejected->value => [
                'subject' => 'Your FLOREX account was not approved',
                'body' => "We are sorry, {{ customer_name }}. FLOREX could not approve your account.\n\n{{ reason }}",
            ],
            NotificationEvent::AccountInfoRequested->value => [
                'subject' => 'FLOREX needs more information',
                'body' => "Hello {{ customer_name }}. Before approving your account FLOREX needs this:\n\n{{ reason }}\n\nPlease sign in and update your account details.",
            ],
            NotificationEvent::AccountSuspended->value => [
                'subject' => 'Your FLOREX account is suspended',
                'body' => "Hello {{ customer_name }}. Your FLOREX account is suspended, so prices and ordering are switched off.\n\n{{ reason }}\n\nPlease contact FLOREX for help.",
            ],
            NotificationEvent::AccountReactivated->value => [
                'subject' => 'Your FLOREX account is active again',
                'body' => 'Hello {{ customer_name }}. Your FLOREX account is active again. You can see prices and place orders.',
            ],
            NotificationEvent::AdminCustomerPending->value => [
                'subject' => 'Customer waiting for approval: {{ title }}',
                'body' => '{{ message }}',
            ],
        ];
    }
}
