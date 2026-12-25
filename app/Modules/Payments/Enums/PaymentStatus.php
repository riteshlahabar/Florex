<?php

declare(strict_types=1);

namespace Florex\Payments\Enums;

/**
 * The gateway state of a payment. A payment counts as paid only when
 * verified_at has been set server-side, never because a client said so.
 */
enum PaymentStatus: string
{
    case Created = 'created';
    case Authorized = 'authorized';
    case Captured = 'captured';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * Staff-facing wording for the payments screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Not paid',
            self::Authorized => 'Authorised',
            self::Captured => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    /** Cuba badge colour. */
    public function badge(): string
    {
        return match ($this) {
            self::Captured => 'badge-light-success',
            self::Failed => 'badge-light-danger',
            self::Created, self::Authorized => 'badge-light-warning',
            self::Refunded => 'badge-light-secondary',
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
