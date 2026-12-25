<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

enum DeliveryOutcome: string
{
    case Delivered = 'delivered';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Delivered => 'Delivered',
            self::Failed => 'Failed',
        };
    }
}
