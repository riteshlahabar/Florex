<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * The labels staff can put on a product, shown on its card and page. Each also
 * fills a homepage carousel. "Featured" stays its own switch.
 */
enum ProductLabel: string
{
    case Seasonal = 'seasonal';
    case Popular = 'popular';
    case BestSelling = 'best_selling';

    public function label(): string
    {
        return match ($this) {
            self::Seasonal => 'Seasonal',
            self::Popular => 'Popular',
            self::BestSelling => 'Best selling',
        };
    }

    /** The products column holding it. */
    public function column(): string
    {
        return 'is_'.$this->value;
    }
}
