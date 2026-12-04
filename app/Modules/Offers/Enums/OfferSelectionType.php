<?php

declare(strict_types=1);

namespace Florex\Offers\Enums;

enum OfferSelectionType: string
{
    case Manual = 'manual';
    case Category = 'category';
    case Newest = 'newest';
    case Featured = 'featured';
}
