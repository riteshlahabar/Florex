<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderNumberRepository;

/**
 * FX plus a sequential number, for example FX10248. Allocated inside the
 * placement transaction so a failed attempt leaves no gap in the series.
 */
class GenerateOrderNumberAction
{
    public const PREFIX = 'FX';

    public function __construct(private readonly OrderNumberRepository $sequence) {}

    public function handle(): string
    {
        return self::PREFIX.$this->sequence->allocate();
    }
}
