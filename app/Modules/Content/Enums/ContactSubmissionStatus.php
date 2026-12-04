<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

enum ContactSubmissionStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Closed = 'closed';
}
