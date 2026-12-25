<?php

declare(strict_types=1);

namespace Florex\Payments\Enums;

enum RefundStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Failed = 'failed';

    /**
     * Staff-facing wording.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Refund pending',
            self::Processed => 'Refunded',
            self::Failed => 'Refund failed',
        };
    }

    /** Cuba badge colour. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-light-info',
            self::Processed => 'badge-light-secondary',
            self::Failed => 'badge-light-danger',
        };
    }
}
