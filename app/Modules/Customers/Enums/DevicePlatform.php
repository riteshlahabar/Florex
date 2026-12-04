<?php

declare(strict_types=1);

namespace Florex\Customers\Enums;

enum DevicePlatform: string
{
    case Android = 'android';
    case Ios = 'ios';
    case Web = 'web';
}
