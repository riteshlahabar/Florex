<?php

declare(strict_types=1);

namespace Florex\Customers\Enums;

/**
 * Whether FLOREX has let a customer see prices and buy. Only `Approved` does;
 * the others may sign in and read their status. Blocking the account
 * altogether is `users.is_active`, not a case here.
 */
enum ApprovalStatus: string
{
    case Pending = 'pending';
    case InfoRequested = 'info_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending approval',
            self::InfoRequested => 'Information requested',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-light-warning',
            self::InfoRequested => 'badge-light-info',
            self::Approved => 'badge-light-success',
            self::Rejected, self::Suspended => 'badge-light-danger',
        };
    }

    /**
     * What the customer is told while prices are closed to them.
     */
    public function customerMessage(): string
    {
        return match ($this) {
            self::Pending => 'Your account is waiting for FLOREX to approve it. You will see prices and can order once it is approved.',
            self::InfoRequested => 'FLOREX needs more information before approving your account. Please update your account details.',
            self::Approved => 'Your account is approved.',
            self::Rejected => 'FLOREX could not approve your account. Please contact us if you think this is a mistake.',
            self::Suspended => 'Your account is suspended, so prices and ordering are switched off. Please contact FLOREX.',
        };
    }

    /**
     * What staff may change it to, with the words on the button.
     *
     * @return array<string, string>
     */
    public function staffChoices(): array
    {
        return match ($this) {
            self::Pending, self::InfoRequested => [
                self::Approved->value => 'Approve',
                self::InfoRequested->value => 'Ask for information',
                self::Rejected->value => 'Reject',
            ],
            self::Approved => [self::Suspended->value => 'Suspend'],
            self::Rejected => [
                self::Approved->value => 'Approve',
                self::InfoRequested->value => 'Ask for information',
            ],
            self::Suspended => [self::Approved->value => 'Reactivate'],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $status): string => $status->label(), self::cases()),
        );
    }
}
