<?php

declare(strict_types=1);

namespace Florex\Payments\Enums;

enum RefundStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Failed = 'failed';
}
