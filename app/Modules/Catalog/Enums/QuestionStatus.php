<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

enum QuestionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * As staff see it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Approved => 'Published',
            self::Rejected => 'Turned down',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-light-warning',
            self::Approved => 'badge-light-success',
            self::Rejected => 'badge-light-danger',
        };
    }
}
