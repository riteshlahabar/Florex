<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * Why a delivery attempt failed (scope document, 13.4). For staff only.
 */
enum DeliveryFailureReason: string
{
    case RecipientUnavailable = 'recipient_unavailable';
    case AddressIssue = 'address_issue';
    case RescheduleRequested = 'reschedule_requested';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::RecipientUnavailable => 'Recipient unavailable',
            self::AddressIssue => 'Address issue',
            self::RescheduleRequested => 'Customer asked to reschedule',
            self::Other => 'Other',
        };
    }
}
