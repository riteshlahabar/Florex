<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case Kept = 'kept';
    case Removed = 'removed';

    /**
     * As staff see it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Waiting',
            self::Kept => 'Kept',
            self::Removed => 'Taken down',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open => 'badge-light-warning',
            self::Kept => 'badge-light-success',
            self::Removed => 'badge-light-danger',
        };
    }
}
