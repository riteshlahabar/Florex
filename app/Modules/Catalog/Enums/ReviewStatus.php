<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
