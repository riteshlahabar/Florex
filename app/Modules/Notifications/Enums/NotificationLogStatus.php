<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

enum NotificationLogStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
}
